<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'config.php';
header('Content-Type: application/json');

try {
    $pdo = getDB();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? '';
$uploadDir = __DIR__ . '/uploads/';

/**
 * Automatically resizes and compresses any uploaded image to under 1MB (~150-300KB)
 */
function processAndSaveImage($sourcePath, $destinationPath, $maxDim = 1200, $quality = 75) {
    $info = @getimagesize($sourcePath);
    if (!$info) {
        return move_uploaded_file($sourcePath, $destinationPath);
    }

    $mime = $info['mime'];
    $srcImg = null;

    switch ($mime) {
        case 'image/jpeg':
            $srcImg = @imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $srcImg = @imagecreatefrompng($sourcePath);
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $srcImg = @imagecreatefromwebp($sourcePath);
            }
            break;
    }

    if (!$srcImg) {
        $data = @file_get_contents($sourcePath);
        if ($data) {
            $srcImg = @imagecreatefromstring($data);
        }
    }

    if (!$srcImg) {
        return move_uploaded_file($sourcePath, $destinationPath);
    }

    // Correct EXIF orientation for mobile camera snapshots
    if (function_exists('exif_read_data') && ($mime === 'image/jpeg')) {
        $exif = @exif_read_data($sourcePath);
        if (!empty($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3:
                    $srcImg = imagerotate($srcImg, 180, 0);
                    break;
                case 6:
                    $srcImg = imagerotate($srcImg, -90, 0);
                    break;
                case 8:
                    $srcImg = imagerotate($srcImg, 90, 0);
                    break;
            }
        }
    }

    $origW = imagesx($srcImg);
    $origH = imagesy($srcImg);

    if ($origW > $maxDim || $origH > $maxDim) {
        if ($origW > $origH) {
            $newW = $maxDim;
            $newH = (int)round(($origH * $maxDim) / $origW);
        } else {
            $newH = $maxDim;
            $newW = (int)round(($origW * $maxDim) / $origH);
        }
    } else {
        $newW = $origW;
        $newH = $origH;
    }

    $destImg = imagecreatetruecolor($newW, $newH);

    $white = imagecolorallocate($destImg, 255, 255, 255);
    imagefilledrectangle($destImg, 0, 0, $newW, $newH, $white);

    imagecopyresampled($destImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

    $saved = imagejpeg($destImg, $destinationPath, $quality);

    imagedestroy($srcImg);
    imagedestroy($destImg);

    return $saved;
}

function calculateAgeDisplay($birthdate, $hasYear) {
    if (!$birthdate) return null;
    $monthName = date('M j', strtotime($birthdate));

    if (!$hasYear) {
        return "Bday: $monthName";
    }

    try {
        $bday = new DateTime($birthdate);
        $diff = $bday->diff(new DateTime());
        $months = ($diff->y * 12) + $diff->m;
        $ageStr = ($months < 24) ? "{$months} mos old" : "{$diff->y} yrs old";
        return "$monthName ($ageStr)";
    } catch (Exception $e) {
        return null;
    }
}

// 1. DASHBOARD DATA
if ($action === 'get_dashboard') {
    $year = (int)($_GET['year'] ?? 2026);

    // Auto-seed default annual events
    $recurring = [
        'Christmas' => "$year-12-25",
        "Mother's Day" => "$year-05-10",
        "Father's Day" => "$year-06-21",
        "Anniversary" => null,
        "Birthdays" => null
    ];
    foreach ($recurring as $title => $date) {
        $stmt = $pdo->prepare("SELECT id FROM events WHERE title = ? AND event_year = ?");
        $stmt->execute([$title, $year]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO events (title, event_date, event_year, is_recurring) VALUES (?, ?, ?, 1)")->execute([$title, $date, $year]);
        }
    }

    // Fetch all events for selected year
    $eventsStmt = $pdo->prepare("
        SELECT e.*,
               COUNT(DISTINCT CASE WHEN p.is_abroad = 0 THEN p.id END) as total_target,
               SUM(CASE WHEN p.is_abroad = 0 AND (g.id IS NULL OR g.status = 'Idea') THEN 1 ELSE 0 END) as missing_gifts
        FROM events e
        CROSS JOIN people p
        LEFT JOIN gifts g ON g.person_id = p.id AND g.event_id = e.id
        WHERE e.event_year = ?
        GROUP BY e.id
        ORDER BY e.event_date ASC
    ");
    $eventsStmt->execute([$year]);
    $eventsRaw = $eventsStmt->fetchAll() ?: [];

    // Fetch People and Gifts
    $peopleStmt = $pdo->query("
        SELECT p.*, GROUP_CONCAT(DISTINCT g.name SEPARATOR ', ') as group_names
        FROM people p
        LEFT JOIN person_groups pg ON p.id = pg.person_id
        LEFT JOIN groups g ON pg.group_id = g.id
        GROUP BY p.id
        ORDER BY p.full_name ASC
    ");
    $peopleRaw = $peopleStmt ? $peopleStmt->fetchAll() : [];

    $people = array_map(function($p) use ($pdo, $year) {
        $p['age_display'] = calculateAgeDisplay($p['birthdate'], $p['birthdate_has_year'] ?? 1);
        $stmt = $pdo->prepare("
            SELECT g.*, e.title as event_title
            FROM gifts g
            LEFT JOIN events e ON g.event_id = e.id
            WHERE g.person_id = ? AND g.year_given = ?
            ORDER BY g.id DESC
        ");
        $stmt->execute([$p['id'], $year]);
        $p['gifts'] = $stmt->fetchAll() ?: [];
        return $p;
    }, $peopleRaw);

    // Event calculation
    $events = array_map(function($evt) use ($people, $year) {
        $title = strtolower($evt['title']);
        $targetPeople = [];

        if (strpos($title, 'christmas') !== false) {
            $targetPeople = $people;
        } elseif (strpos($title, "mother") !== false) {
            $targetPeople = array_filter($people, function($p) {
                return in_array(strtolower($p['relationship'] ?? ''), ['mother', 'mother-in-law', 'mom', 'stepmother', 'grandmother']);
            });
        } elseif (strpos($title, "father") !== false) {
            $targetPeople = array_filter($people, function($p) {
                return in_array(strtolower($p['relationship'] ?? ''), ['father', 'father-in-law', 'dad', 'stepfather', 'grandfather']);
            });
        } elseif (strpos($title, 'anniversary') !== false) {
            $targetPeople = array_filter($people, function($p) {
                return in_array(strtolower($p['relationship'] ?? ''), ['spouse', 'partner', 'husband', 'wife']);
            });
        } elseif (strpos($title, 'birthday') !== false) {
            $targetPeople = array_filter($people, function($p) {
                return !empty($p['birthdate']);
            });
        } else {
            $targetPeople = array_filter($people, function($p) use ($evt) {
                foreach ($p['gifts'] as $g) {
                    if ($g['event_id'] == $evt['id']) return true;
                }
                return false;
            });
        }

        $missingGifts = 0;
        foreach ($targetPeople as $p) {
            $hasValidGift = false;
            foreach ($p['gifts'] as $g) {
                if (($g['event_id'] == $evt['id'] || (strpos($title, 'birthday') !== false && empty($g['event_id']))) && $g['status'] !== 'Idea') {
                    $hasValidGift = true;
                    break;
                }
            }
            if (!$hasValidGift) $missingGifts++;
        }

        $evt['total_target'] = count($targetPeople);
        $evt['missing_gifts'] = $missingGifts;
        return $evt;
    }, $eventsRaw);

    $stash = $pdo->query("SELECT * FROM gifts WHERE person_id IS NULL ORDER BY id DESC")->fetchAll() ?: [];
    $groups = $pdo->query("SELECT id, name FROM groups ORDER BY name ASC")->fetchAll() ?: [];

    echo json_encode(['year' => $year, 'events' => $events, 'people' => $people, 'stash' => $stash, 'groups' => $groups]);
    exit;
}

// 2. SAVE PERSON
if ($action === 'save_person') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $name = trim($_POST['full_name'] ?? '');
    $relationship = trim($_POST['relationship'] ?? 'Friend');
    $dob = !empty($_POST['birthdate']) ? $_POST['birthdate'] : null;
    $hasYear = isset($_POST['birthdate_has_year']) ? (int)$_POST['birthdate_has_year'] : 1;
    $isAbroad = isset($_POST['is_abroad']) ? (int)$_POST['is_abroad'] : 0;
    $notes = !empty($_POST['notes']) ? $_POST['notes'] : null;
    $groupList = json_decode($_POST['groups'] ?? '[]', true) ?: ['General'];

    if (empty($name)) {
        echo json_encode(['error' => 'Name is required']);
        exit;
    }

    if ($id) {
        $stmt = $pdo->prepare("UPDATE people SET full_name = ?, relationship = ?, birthdate = ?, birthdate_has_year = ?, is_abroad = ?, notes = ? WHERE id = ?");
        $stmt->execute([$name, $relationship, $dob, $hasYear, $isAbroad, $notes, $id]);
        $personId = $id;
        $pdo->prepare("DELETE FROM person_groups WHERE person_id = ?")->execute([$personId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO people (full_name, relationship, birthdate, birthdate_has_year, is_abroad, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $relationship, $dob, $hasYear, $isAbroad, $notes]);
        $personId = $pdo->lastInsertId();
    }

    foreach ($groupList as $gName) {
        $gName = trim($gName);
        if (empty($gName)) continue;
        $pdo->prepare("INSERT IGNORE INTO groups (name) VALUES (?)")->execute([$gName]);
        $getG = $pdo->prepare("SELECT id FROM groups WHERE name = ?");
        $getG->execute([$gName]);
        $groupId = $getG->fetchColumn();
        if ($groupId) {
            $pdo->prepare("INSERT IGNORE INTO person_groups (person_id, group_id) VALUES (?, ?)")->execute([$personId, $groupId]);
        }
    }

    echo json_encode(['success' => true]);
    exit;
}

// 3. MERGE PEOPLE ENDPOINT
if ($action === 'merge_people') {
    $sourceId = (int)($_POST['source_person_id'] ?? 0);
    $targetId = (int)($_POST['target_person_id'] ?? 0);

    if (!$sourceId || !$targetId || $sourceId === $targetId) {
        echo json_encode(['error' => 'Please select two different people to merge.']);
        exit;
    }

    // Move all gifts from source to target
    $pdo->prepare("UPDATE gifts SET person_id = ? WHERE person_id = ?")->execute([$targetId, $sourceId]);

    // Copy groups from source to target without duplicates
    $srcGroups = $pdo->prepare("SELECT group_id FROM person_groups WHERE person_id = ?");
    $srcGroups->execute([$sourceId]);
    $groupIds = $srcGroups->fetchAll(PDO::FETCH_COLUMN) ?: [];

    foreach ($groupIds as $gid) {
        $pdo->prepare("INSERT IGNORE INTO person_groups (person_id, group_id) VALUES (?, ?)")->execute([$targetId, $gid]);
    }

    // Merge notes and birthdate if target is missing them
    $tStmt = $pdo->prepare("SELECT birthdate, notes FROM people WHERE id = ?");
    $tStmt->execute([$targetId]);
    $tData = $tStmt->fetch();

    $sStmt = $pdo->prepare("SELECT birthdate, birthdate_has_year, notes FROM people WHERE id = ?");
    $sStmt->execute([$sourceId]);
    $sData = $sStmt->fetch();

    if ($sData) {
        $updates = [];
        $params = [];
        if (empty($tData['birthdate']) && !empty($sData['birthdate'])) {
            $updates[] = "birthdate = ?";
            $updates[] = "birthdate_has_year = ?";
            $params[] = $sData['birthdate'];
            $params[] = $sData['birthdate_has_year'];
        }
        if (empty($tData['notes']) && !empty($sData['notes'])) {
            $updates[] = "notes = ?";
            $params[] = $sData['notes'];
        }
        if (!empty($updates)) {
            $params[] = $targetId;
            $pdo->prepare("UPDATE people SET " . implode(', ', $updates) . " WHERE id = ?")->execute($params);
        }
    }

    // Delete source person and their junction records
    $pdo->prepare("DELETE FROM person_groups WHERE person_id = ?")->execute([$sourceId]);
    $pdo->prepare("DELETE FROM people WHERE id = ?")->execute([$sourceId]);

    echo json_encode(['success' => true]);
    exit;
}

// 4. MERGE GROUPS ENDPOINT
if ($action === 'merge_groups') {
    $sourceId = (int)($_POST['source_group_id'] ?? 0);
    $targetId = (int)($_POST['target_group_id'] ?? 0);

    if (!$sourceId || !$targetId || $sourceId === $targetId) {
        echo json_encode(['error' => 'Please select two different groups to merge.']);
        exit;
    }

    // Reassign all people in source group to target group
    $stmt = $pdo->prepare("SELECT person_id FROM person_groups WHERE group_id = ?");
    $stmt->execute([$sourceId]);
    $members = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    foreach ($members as $pid) {
        $pdo->prepare("INSERT IGNORE INTO person_groups (person_id, group_id) VALUES (?, ?)")->execute([$pid, $targetId]);
    }

    // Remove source group junctions and group row
    $pdo->prepare("DELETE FROM person_groups WHERE group_id = ?")->execute([$sourceId]);
    $pdo->prepare("DELETE FROM groups WHERE id = ?")->execute([$sourceId]);

    echo json_encode(['success' => true]);
    exit;
}

// 5. EVENT ENDPOINTS
if ($action === 'add_event') {
    $title = trim($_POST['title'] ?? '');
    $date = !empty($_POST['event_date']) ? $_POST['event_date'] : null;
    $year = (int)($_POST['event_year'] ?? 2026);
    if (!empty($title)) {
        $pdo->prepare("INSERT INTO events (title, event_date, event_year, is_recurring) VALUES (?, ?, ?, 0)")->execute([$title, $date, $year]);
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete_event') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// 6. DELETE PERSON
if ($action === 'delete_person') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("UPDATE gifts SET person_id = NULL WHERE person_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM person_groups WHERE person_id = ?")->execute([$id]);
        $stmt = $pdo->prepare("DELETE FROM people WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Invalid person ID']);
    }
    exit;
}

// 7. SAVE / UPDATE GIFT
if ($action === 'save_gift' || $action === 'add_gift') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $person_id = !empty($_POST['person_id']) ? (int)$_POST['person_id'] : null;
    $event_id = !empty($_POST['event_id']) ? (int)$_POST['event_id'] : null;
    $item_name = trim($_POST['item_name'] ?? '');
    $category = !empty($_POST['category']) ? trim($_POST['category']) : 'General';
    $status = !empty($_POST['status']) ? trim($_POST['status']) : 'Idea';
    $location = !empty($_POST['storage_location']) ? trim($_POST['storage_location']) : '';
    $price = (isset($_POST['price']) && $_POST['price'] !== '') ? (float)$_POST['price'] : 0.00;
    $year = !empty($_POST['year_given']) ? (int)$_POST['year_given'] : (int)date('Y');
    $remove_image = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

    if (empty($item_name)) {
        http_response_code(400);
        echo json_encode(['error' => 'Gift name is required']);
        exit;
    }

    $imagePath = null;
    if (isset($_FILES['gift_image']) && $_FILES['gift_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['gift_image']['tmp_name'];
        $fileSize = $_FILES['gift_image']['size'];

        if ($fileSize > 12 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['error' => 'Photo exceeds 12MB limit.']);
            exit;
        }

        $newFileName = 'gift_' . uniqid('', true) . '.jpg';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fullPath = $uploadDir . $newFileName;
        if (processAndSaveImage($fileTmp, $fullPath, 1200, 75)) {
            $imagePath = 'uploads/' . $newFileName;
        } elseif (move_uploaded_file($fileTmp, $fullPath)) {
            $imagePath = 'uploads/' . $newFileName;
        }
    }

    try {
        if ($id) {
            $curStmt = $pdo->prepare("SELECT image_path FROM gifts WHERE id = ?");
            $curStmt->execute([$id]);
            $existing = $curStmt->fetch();

            if (($imagePath || $remove_image) && !empty($existing['image_path'])) {
                $oldFile = __DIR__ . '/' . $existing['image_path'];
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }

            if ($imagePath) {
                $stmt = $pdo->prepare("
                    UPDATE gifts 
                    SET person_id = ?, event_id = ?, item_name = ?, category = ?, status = ?, storage_location = ?, price = ?, year_given = ?, image_path = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$person_id, $event_id, $item_name, $category, $status, $location, $price, $year, $imagePath, $id]);
            } elseif ($remove_image) {
                $stmt = $pdo->prepare("
                    UPDATE gifts 
                    SET person_id = ?, event_id = ?, item_name = ?, category = ?, status = ?, storage_location = ?, price = ?, year_given = ?, image_path = NULL 
                    WHERE id = ?
                ");
                $stmt->execute([$person_id, $event_id, $item_name, $category, $status, $location, $price, $year, $id]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE gifts 
                    SET person_id = ?, event_id = ?, item_name = ?, category = ?, status = ?, storage_location = ?, price = ?, year_given = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$person_id, $event_id, $item_name, $category, $status, $location, $price, $year, $id]);
            }
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO gifts (person_id, event_id, item_name, category, status, storage_location, price, year_given, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$person_id, $event_id, $item_name, $category, $status, $location, $price, $year, $imagePath]);
        }

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// 8. DELETE GIFT
if ($action === 'delete_gift') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $curStmt = $pdo->prepare("SELECT image_path FROM gifts WHERE id = ?");
        $curStmt->execute([$id]);
        $existing = $curStmt->fetch();

        if (!empty($existing['image_path'])) {
            $file = __DIR__ . '/' . $existing['image_path'];
            if (file_exists($file)) {
                @unlink($file);
            }
        }

        $pdo->prepare("DELETE FROM gifts WHERE id = ?")->execute([$id]);
    }
    echo json_encode(['success' => true]);
    exit;
}

// 9. IMPORT CSV
if ($action === 'import_csv') {
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['error' => 'No file uploaded or upload error.']);
        exit;
    }

    $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
    if (!$file) {
        echo json_encode(['error' => 'Unable to read CSV file.']);
        exit;
    }

    $headers = fgetcsv($file);
    if (!$headers) {
        fclose($file);
        echo json_encode(['error' => 'CSV file is empty.']);
        exit;
    }

    $map = [];
    foreach ($headers as $idx => $header) {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9_]/', '', str_replace(' ', '_', $clean));
        $map[$clean] = $idx;
    }

    $importedCount = 0;
    $validStatuses = ['Idea', 'Purchased', 'Wrapped', 'Given'];

    while (($row = fgetcsv($file)) !== false) {
        if (array_filter($row) === []) continue;

        $yearVal = trim($row[$map['year'] ?? -1] ?? '');
        $year = (!empty($yearVal) && is_numeric($yearVal)) ? (int)$yearVal : 2026;

        $name = trim($row[$map['full_name'] ?? ($map['name'] ?? -1)] ?? '');
        $relationship = trim($row[$map['relationship'] ?? -1] ?? 'Friend');
        if (empty($relationship)) $relationship = 'Friend';

        $rawBday = trim($row[$map['birthday'] ?? ($map['birthdate'] ?? -1)] ?? '');
        $dob = null;
        $hasYear = 0;

        if (!empty($rawBday)) {
            if (preg_match('/\b(19\d\d|20\d\d)\b/', $rawBday)) {
                $hasYear = 1;
                $dob = date('Y-m-d', strtotime($rawBday));
            } else {
                $hasYear = 0;
                $time = strtotime($rawBday . " 1900");
                if ($time !== false) {
                    $dob = date('1900-m-d', $time);
                }
            }
        }

        $rawAbroad = strtolower(trim($row[$map['abroad'] ?? ($map['is_abroad'] ?? -1)] ?? '0'));
        $isAbroad = in_array($rawAbroad, ['1', 'true', 'yes', 'y'], true) ? 1 : 0;

        $personId = null;
        if (!empty($name)) {
            $stmt = $pdo->prepare("SELECT id, relationship, birthdate, is_abroad FROM people WHERE LOWER(full_name) = LOWER(?)");
            $stmt->execute([$name]);
            $existingPerson = $stmt->fetch();

            if ($existingPerson) {
                $personId = $existingPerson['id'];
                $updates = [];
                $params = [];

                if (empty($existingPerson['relationship']) || $existingPerson['relationship'] === 'Friend') {
                    $updates[] = "relationship = ?";
                    $params[] = $relationship;
                }
                if (empty($existingPerson['birthdate']) && $dob) {
                    $updates[] = "birthdate = ?";
                    $updates[] = "birthdate_has_year = ?";
                    $params[] = $dob;
                    $params[] = $hasYear;
                }
                if (isset($map['abroad']) || isset($map['is_abroad'])) {
                    $updates[] = "is_abroad = ?";
                    $params[] = $isAbroad;
                }

                if (!empty($updates)) {
                    $params[] = $personId;
                    $pdo->prepare("UPDATE people SET " . implode(', ', $updates) . " WHERE id = ?")->execute($params);
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO people (full_name, relationship, birthdate, birthdate_has_year, is_abroad) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $relationship, $dob, $hasYear, $isAbroad]);
                $personId = $pdo->lastInsertId();
            }

            $groupStr = trim($row[$map['group'] ?? ($map['groups'] ?? -1)] ?? 'General');
            $groups = array_filter(array_map('trim', explode(',', $groupStr)));
            if (empty($groups)) $groups = ['General'];

            foreach ($groups as $gName) {
                $pdo->prepare("INSERT IGNORE INTO groups (name) VALUES (?)")->execute([$gName]);
                $getG = $pdo->prepare("SELECT id FROM groups WHERE name = ?");
                $getG->execute([$gName]);
                $groupId = $getG->fetchColumn();

                if ($groupId) {
                    $pdo->prepare("INSERT IGNORE INTO person_groups (person_id, group_id) VALUES (?, ?)")->execute([$personId, $groupId]);
                }
            }
        }

        $eventTitle = trim($row[$map['event'] ?? -1] ?? '');
        $eventId = null;

        if (!empty($eventTitle)) {
            $stmt = $pdo->prepare("SELECT id FROM events WHERE LOWER(title) = LOWER(?) AND event_year = ?");
            $stmt->execute([$eventTitle, $year]);
            $eventId = $stmt->fetchColumn();

            if (!$eventId) {
                $insEvt = $pdo->prepare("INSERT INTO events (title, event_year, is_recurring) VALUES (?, ?, 1)");
                $insEvt->execute([$eventTitle, $year]);
                $eventId = $pdo->lastInsertId();
            }
        }

        $giftItem = trim($row[$map['gift_item'] ?? ($map['gift'] ?? ($map['item'] ?? -1))] ?? '');
        $statusRaw = ucfirst(strtolower(trim($row[$map['status'] ?? -1] ?? 'Idea')));
        $status = in_array($statusRaw, $validStatuses, true) ? $statusRaw : 'Idea';

        if (!empty($giftItem)) {
            $stmt = $pdo->prepare("INSERT INTO gifts (person_id, event_id, item_name, status, year_given) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$personId, $eventId, $giftItem, $status, $year]);
        }

        $importedCount++;
    }

    fclose($file);
    echo json_encode(['success' => true, 'imported' => $importedCount]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Action not found']);