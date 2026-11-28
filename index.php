<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title>Anj's Gift Manager</title>

    <!-- App Favicon & Apple Touch Icons -->
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png?v=1">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="styles.css?v=11">
    <style>
        html, body {
            touch-action: manipulation;
            -webkit-text-size-adjust: 100%;
            -webkit-tap-highlight-color: transparent;
            overscroll-behavior-x: none;
        }
        @media screen and (max-width: 768px) {
            html body input,
            html body select,
            html body textarea {
                font-size: 16px !important;
            }
        }
    </style>
    <script>
        // Prevent pinch-to-zoom on iOS Safari / Web App
        document.addEventListener('gesturestart', function(e) {
            e.preventDefault();
        }, { passive: false });
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen antialiased text-[#1C1917]" x-data="giftApp()" x-init="fetchData()">

    <!-- Sticky Header -->
    <header class="sticky top-0 z-40 bg-[#FAF6EF]/90 backdrop-blur-md border-b border-[#ECE5D8] px-6 py-4 shadow-2xs">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <!-- Logo & Year Selector -->
            <div class="flex items-center gap-3">
                <img src="apple-touch-icon.png" alt="App Logo" class="w-9 h-9 rounded-xl shadow-xs object-cover" onerror="this.style.display='none'">
                <h1 class="text-xl sm:text-2xl font-bold font-serif tracking-tight text-[#1C1917]">Anj's Gift List</h1>

                <div class="flex items-center bg-[#EDE7DC] rounded-full px-2 py-0.5 border border-[#DFD8CC] ml-2">
                    <button @click="changeYear(selectedYear - 1)" class="px-2 py-0.5 text-xs text-stone-600 hover:text-black transition cursor-pointer">◀</button>
                    <span class="px-1 text-xs font-semibold text-stone-800" x-text="selectedYear"></span>
                    <button @click="changeYear(selectedYear + 1)" class="px-2 py-0.5 text-xs text-stone-600 hover:text-black transition cursor-pointer">▶</button>
                </div>
            </div>

            <!-- Desktop Search, Clean Up & Unified Add Button (Hidden on Mobile) -->
            <div class="hidden sm:flex items-center gap-3">
                <!-- Search Bar with Suggestions -->
                <div class="relative w-64" @click.away="searchFocused = false">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-stone-400 text-sm">🔍</span>
                    <input type="text" x-model="search" placeholder="Search..." 
                           @focus="searchFocused = true"
                           @input="onSearchInput()"
                           @keydown.enter="scrollToCards(); searchFocused = false; $event.target.blur();"
                           class="pl-9 pr-8 py-2 text-sm bg-white border border-[#E3DCDB] rounded-full w-full focus:outline-none focus:ring-2 focus:ring-[#EAA23B]/60 shadow-2xs">
                    <button x-show="search.length > 0" 
                            @click="clearSearch()" 
                            type="button"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-stone-400 hover:text-stone-600 cursor-pointer text-xs"
                            title="Clear search">
                        ✕
                    </button>
                    
                    <div x-show="searchFocused && search.trim().length > 0 && searchSuggestions.length > 0" 
                         class="absolute left-0 right-0 mt-1 bg-white border border-[#ECE5D8] rounded-2xl shadow-xl max-h-60 overflow-y-auto z-50 py-1"
                         style="display: none;">
                        <template x-for="item in searchSuggestions" :key="item.id + '-' + item.type">
                            <div @click="selectSuggestion(item)" 
                                 class="px-4 py-2.5 text-xs hover:bg-[#FAF7F2] cursor-pointer flex items-center justify-between transition border-b border-stone-100 last:border-none">
                                <div class="truncate mr-2">
                                    <span class="font-semibold text-stone-900" x-text="item.title"></span>
                                    <span class="text-stone-400 text-[10px] ml-1.5 uppercase font-medium" x-text="`(${item.type})`"></span>
                                </div>
                                <span class="text-[11px] text-stone-500 shrink-0" x-text="item.subtitle"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Clean Up / Merge Button -->
                <button @click="showMergeModal = true" class="bg-white hover:bg-stone-50 text-stone-700 border border-[#E3DCDB] px-3.5 py-2 rounded-full text-xs font-semibold transition shadow-2xs cursor-pointer flex items-center gap-1.5">
                    <span>🔀</span> Clean Up
                </button>

                <!-- Import CSV -->
                <button @click="showImportModal = true" class="bg-white hover:bg-stone-50 text-stone-700 border border-[#E3DCDB] px-3.5 py-2 rounded-full text-xs font-semibold transition shadow-2xs cursor-pointer">
                    📥 Import
                </button>

                <!-- Unified Circular Add (+) Button with Dropdown -->
                <div class="relative" x-data="{ openAddMenu: false }" @click.away="openAddMenu = false">
                    <button @click="openAddMenu = !openAddMenu" 
                            class="w-10 h-10 rounded-full bg-[#1C1917] hover:bg-stone-800 text-white flex items-center justify-center shadow-md transition-transform duration-200 cursor-pointer"
                            :class="openAddMenu ? 'rotate-45' : ''"
                            title="Add item">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 stroke-current stroke-2" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-show="openAddMenu" 
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                         class="absolute right-0 mt-2 w-44 bg-white border border-[#ECE5D8] rounded-2xl shadow-xl py-1.5 z-50 overflow-hidden divide-y divide-stone-100"
                         style="display: none;">
                        <button @click="openPersonModal(); openAddMenu = false" class="w-full text-left px-4 py-2.5 text-xs font-semibold text-stone-800 hover:bg-[#FAF7F2] flex items-center gap-2.5 transition cursor-pointer">
                            <span class="w-6 h-6 rounded-full bg-[#E66A55]/15 text-[#E66A55] flex items-center justify-center text-xs">👤</span>
                            <span>Person</span>
                        </button>
                        <button @click="openGiftModal(); openAddMenu = false" class="w-full text-left px-4 py-2.5 text-xs font-semibold text-stone-800 hover:bg-[#FAF7F2] flex items-center gap-2.5 transition cursor-pointer">
                            <span class="w-6 h-6 rounded-full bg-[#EAA23B]/15 text-[#EAA23B] flex items-center justify-center text-xs">🎁</span>
                            <span>Gift</span>
                        </button>
                        <button @click="openEventModal(); openAddMenu = false" class="w-full text-left px-4 py-2.5 text-xs font-semibold text-stone-800 hover:bg-[#FAF7F2] flex items-center gap-2.5 transition cursor-pointer">
                            <span class="w-6 h-6 rounded-full bg-[#5FA593]/15 text-[#5FA593] flex items-center justify-center text-xs">📅</span>
                            <span>Event</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-6 py-6 pb-28 sm:pb-12 space-y-6">

        <!-- Top Dashboard: Seasonal Card + Upcoming Birthdays -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">
            
            <!-- Hero Spotlight: Seasonal Christmas Dashboard Card -->
            <div :class="[showBirthdays ? 'lg:col-span-2' : 'lg:col-span-3', currentSeasonBackground]"
                 class="text-white rounded-app p-6 relative overflow-hidden flex flex-col justify-between shadow-xs transition-all duration-700">
                
                <div class="relative z-10 grid grid-cols-1 lg:grid-cols-4 gap-6 items-center">
                    <div class="lg:col-span-3 space-y-4">
                        <div class="flex justify-between items-start gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-[10px] tracking-widest uppercase font-semibold text-amber-200 bg-black/20 px-2.5 py-0.5 rounded-full" 
                                          x-text="currentSeasonName"></span>
                                </div>
                                <h2 class="text-xl sm:text-3xl font-bold font-serif tracking-tight text-white whitespace-nowrap" x-text="`Christmas ${selectedYear}`"></h2>
                            </div>
                            <div class="text-right flex items-center gap-2 sm:gap-3 shrink-0">
                                <div>
                                    <div class="text-2xl sm:text-4xl font-serif text-[#F2A93B] leading-none" x-text="daysUntilChristmas"></div>
                                    <span class="text-[11px] text-stone-200 font-medium whitespace-nowrap">days away</span>
                                </div>
                                <button @click="showBirthdays = !showBirthdays" 
                                        class="bg-black/30 hover:bg-black/50 text-stone-200 p-2 sm:p-2.5 rounded-xl text-xs border border-white/10 transition cursor-pointer whitespace-nowrap"
                                        :title="showBirthdays ? 'Hide Birthdays Panel' : 'Show Birthdays Panel'">
                                    <span x-text="showBirthdays ? '🎂 ✕' : '🎂 👁️'"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Summary Metrics -->
                        <div class="grid grid-cols-2 gap-4 border-t border-white/15 pt-4">
                            <div class="flex items-center gap-2.5">
                                <span class="text-lg">👥</span>
                                <div>
                                    <div class="text-lg font-bold font-serif text-white leading-tight" x-text="people.length"></div>
                                    <div class="text-[11px] text-stone-300">People Tracked</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="text-lg">🎀</span>
                                <div>
                                    <div class="text-lg font-bold font-serif text-white leading-tight" x-text="christmasStats.assigned"></div>
                                    <div class="text-[11px] text-stone-300">Christmas Gifts</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="hidden lg:flex flex-col items-center justify-center h-full text-center">
                        <div class="text-8xl xl:text-8xl animate-pulse drop-shadow-md select-none" x-text="treeGrowthEmoji"></div>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="relative z-10 mt-6 space-y-2">
                    <div class="w-full bg-black/30 h-2 rounded-full overflow-hidden border border-white/10">
                        <div class="bg-[#5FA593] h-full rounded-full transition-all duration-500" :style="`width: ${christmasStats.percent}%`"></div>
                    </div>
                    <div class="flex justify-between items-center text-xs text-stone-200">
                        <span x-text="`${christmasStats.percent}% sorted (Purchased, Wrapped, or Given)`"></span>
                        <span class="font-medium text-white" x-text="`${christmasStats.sorted}/${christmasStats.assigned || people.length}`"></span>
                    </div>
                </div>
            </div>

            <!-- Right Spotlight: Upcoming Birthdays (Full Person Card Presentation) -->
            <div x-show="showBirthdays" class="bg-white rounded-app border border-[#ECE5D8] p-5 flex flex-col justify-between shadow-2xs">
                <div class="min-w-0">
                    <!-- Spotlight Header with View Switcher -->
                    <div class="flex justify-between items-center gap-2 mb-3">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="font-serif font-bold text-stone-900 text-[13px] sm:text-sm flex items-center gap-1 whitespace-nowrap truncate">
                                <span>🎂</span> Upcoming Birthdays
                            </h3>
                            <span class="text-[10px] font-bold tracking-wide text-amber-800 bg-[#FFF6E7] border border-[#F8E0B7] px-2 py-0.5 rounded-full whitespace-nowrap shrink-0"
                                  x-text="`${upcomingBirthdays.length} · Next 3m`"></span>
                        </div>

                        <!-- Toggle Deck vs List view -->
                        <div class="flex items-center bg-stone-100 p-0.5 rounded-lg text-[11px] shrink-0" x-show="upcomingBirthdays.length > 1">
                            <button type="button" 
                                    @click="birthdayViewMode = 'deck'; $nextTick(() => scrollToBirthday(birthdayIndex, false))" 
                                    :class="birthdayViewMode === 'deck' ? 'bg-white shadow-2xs text-stone-900 font-bold' : 'text-stone-400 hover:text-stone-700'"
                                    class="px-2 py-0.5 rounded-md transition cursor-pointer"
                                    title="Single Card View">Card</button>
                            <button type="button" 
                                    @click="birthdayViewMode = 'list'" 
                                    :class="birthdayViewMode === 'list' ? 'bg-white shadow-2xs text-stone-900 font-bold' : 'text-stone-400 hover:text-stone-700'"
                                    class="px-2 py-0.5 rounded-md transition cursor-pointer"
                                    title="List All Cards">All</button>
                        </div>
                    </div>

                    <!-- EMPTY STATE -->
                    <div x-show="upcomingBirthdays.length === 0" class="text-xs text-stone-400 italic text-center py-10 space-y-2">
                        <div class="text-3xl">🎂</div>
                        <div>No birthdays in the next 3 months.</div>
                    </div>

                    <!-- DECK / CAROUSEL MODE (Horizontal CSS Scroll-Snap Track) -->
                    <div x-show="upcomingBirthdays.length > 0 && birthdayViewMode === 'deck'">
                        <div x-ref="birthdayTrack"
                             @scroll.passive="onBirthdayScroll($event)"
                             @mousedown="startBirthdayDrag($event)"
                             @mousemove.window="onBirthdayDrag($event)"
                             @mouseup.window="endBirthdayDrag()"
                             @click.capture="if (birthdayDragMoved) { $event.stopPropagation(); $event.preventDefault(); birthdayDragMoved = false; }"
                             class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-3 select-none"
                             :class="isDraggingBirthday ? 'cursor-grabbing' : 'cursor-grab'">
                            <template x-for="(item, idx) in upcomingBirthdays" :key="item.person.id">
                                <div class="w-full shrink-0 snap-center snap-always bg-[#FAF7F2] rounded-2xl border border-[#F2ECE3] p-4 flex flex-col justify-between">
                                    <div>
                                        <!-- Top Metadata Strip (Single Line) -->
                                        <div class="mb-3 flex items-center justify-between gap-1.5 pb-2.5 border-b border-[#ECE5D8] flex-nowrap">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0"
                                                      :class="item.daysUntil === 0 
                                                        ? 'bg-rose-100 text-rose-800 border border-rose-300 animate-pulse font-bold' 
                                                        : (item.daysUntil <= 7 
                                                            ? 'bg-amber-100 text-amber-900 border border-amber-300 font-semibold' 
                                                            : 'bg-stone-100 text-stone-700 border border-stone-200')">
                                                    <span x-text="item.daysUntil === 0 ? '🎉 Today!' : (item.daysUntil === 1 ? '🎂 Tomorrow' : `In ${item.daysUntil}d`)"></span>
                                                </span>
                                                <span class="text-[11px] text-stone-500 font-medium whitespace-nowrap truncate" 
                                                      x-text="item.formattedDate + (item.turningAge ? ` · Age ${item.turningAge}` : '')"></span>
                                            </div>
                                            <span x-show="item.hasGift" class="text-[10px] font-semibold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">
                                                🎁 Gift Set
                                            </span>
                                            <span x-show="!item.hasGift" class="text-[10px] font-semibold text-amber-700 bg-amber-100/80 px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">
                                                ⚠️ Needs Gift
                                            </span>
                                        </div>

                                        <!-- Main Card Presentation Header -->
                                        <div class="flex justify-between items-start gap-2">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-xs cursor-pointer hover:opacity-90 transition shrink-0"
                                                     @click="openPersonModal(item.person)"
                                                     :class="getAvatarColorClass(item.person.id)">
                                                    <span x-text="item.person.full_name ? item.person.full_name.charAt(0).toUpperCase() : '?'"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 min-w-0">
                                                        <h4 class="font-serif font-bold text-base sm:text-lg text-stone-900 leading-snug cursor-pointer hover:underline truncate" 
                                                            @click="openPersonModal(item.person)" 
                                                            x-text="item.person.full_name"></h4>
                                                        <span x-show="item.person.is_abroad == 1" class="text-xs shrink-0" title="Abroad">✈️</span>
                                                    </div>
                                                    <span class="text-xs text-stone-500 font-medium" x-text="item.person.relationship || 'Friend'"></span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button @click="openGiftModal({ person_id: item.person.id, forBirthday: true })" 
                                                        title="Add Birthday Gift"
                                                        class="w-8 h-8 rounded-full bg-white hover:bg-amber-50 border border-[#ECE5D8] flex items-center justify-center shadow-2xs transition p-1 cursor-pointer">
                                                    <img src="add_gift.svg" alt="Add Gift" class="w-full h-full object-contain" onerror="this.outerHTML='🎁'">
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Birthdate and Groups -->
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            <template x-for="gName in (item.person.group_names ? item.person.group_names.split(',') : ['General'])" :key="gName">
                                                <span class="bg-[#ECE5D8] text-stone-700 text-[10px] font-medium px-2 py-0.5 rounded-full" x-text="gName.trim()"></span>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Gifts Section (Same as Main Cards) -->
                                    <div class="mt-4 pt-3 border-t border-[#ECE5D8]">
                                        <div class="flex justify-between items-center text-xs text-stone-500 mb-2">
                                            <span class="font-medium" x-text="`${item.person.gifts ? item.person.gifts.length : 0} gift${(item.person.gifts ? item.person.gifts.length : 0) === 1 ? '' : 's'} assigned · $${calculateTotalSpent(item.person)}`"></span>
                                            <button @click="openGiftModal({ person_id: item.person.id, forBirthday: true })"
                                                    class="text-[11px] font-semibold text-amber-700 hover:text-amber-800 hover:underline cursor-pointer">
                                                + Add Gift
                                            </button>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto pr-1" x-show="item.person.gifts && item.person.gifts.length > 0">
                                            <template x-for="gift in item.person.gifts" :key="gift.id">
                                                <button @click="openGiftModal(gift)"
                                                        class="px-2.5 py-1 rounded-full text-xs font-medium inline-flex items-center gap-1.5 transition cursor-pointer border shadow-2xs"
                                                        :class="getGiftEventStyle(gift)">
                                                    <span x-text="getGiftEventIcon(gift)"></span>
                                                    <span class="font-semibold" x-text="gift.item_name"></span>
                                                    <span class="text-[10px] opacity-75" x-text="'(' + gift.status + ')'"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <div x-show="!item.person.gifts || item.person.gifts.length === 0" class="text-xs text-stone-400 italic py-1">
                                            No gifts added yet.
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- LIST / ALL MODE (All Full Cards Stacked) -->
                    <template x-if="upcomingBirthdays.length > 0 && birthdayViewMode === 'list'">
                        <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                            <template x-for="(item, bIdx) in upcomingBirthdays" :key="item.person.id">
                                <div class="bg-[#FAF7F2] rounded-2xl border border-[#F2ECE3] p-3.5 flex flex-col justify-between">
                                    <!-- Top Metadata Strip (Single Line) -->
                                    <div class="mb-2.5 flex items-center justify-between gap-1.5 pb-2 border-b border-[#ECE5D8] flex-nowrap">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0"
                                                  :class="item.daysUntil === 0 
                                                    ? 'bg-rose-100 text-rose-800 border border-rose-300 font-bold' 
                                                    : (item.daysUntil <= 7 
                                                        ? 'bg-amber-100 text-amber-900 border border-amber-300 font-semibold' 
                                                        : 'bg-stone-100 text-stone-700 border border-stone-200')">
                                                <span x-text="item.daysUntil === 0 ? '🎉 Today!' : (item.daysUntil === 1 ? '🎂 Tomorrow' : `In ${item.daysUntil}d`)"></span>
                                            </span>
                                            <span class="text-[11px] text-stone-500 font-medium whitespace-nowrap truncate" 
                                                  x-text="item.formattedDate + (item.turningAge ? ` · Age ${item.turningAge}` : '')"></span>
                                        </div>
                                        <span x-show="item.hasGift" class="text-[10px] font-semibold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">
                                            🎁 Gift Set
                                        </span>
                                        <span x-show="!item.hasGift" class="text-[10px] font-semibold text-amber-700 bg-amber-100/80 px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">
                                            ⚠️ Needs Gift
                                        </span>
                                    </div>

                                    <!-- Main Card Header -->
                                    <div class="flex justify-between items-start gap-2">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-xs shadow-xs cursor-pointer hover:opacity-90 transition shrink-0"
                                                 @click="openPersonModal(item.person)"
                                                 :class="getAvatarColorClass(item.person.id)">
                                                <span x-text="item.person.full_name ? item.person.full_name.charAt(0).toUpperCase() : '?'"></span>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <h4 class="font-serif font-bold text-sm text-stone-900 leading-snug cursor-pointer hover:underline truncate" 
                                                        @click="openPersonModal(item.person)" 
                                                        x-text="item.person.full_name"></h4>
                                                    <span x-show="item.person.is_abroad == 1" class="text-xs shrink-0" title="Abroad">✈️</span>
                                                </div>
                                                <span class="text-[11px] text-stone-500 font-medium" x-text="item.person.relationship || 'Friend'"></span>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button @click="openGiftModal({ person_id: item.person.id, forBirthday: true })" 
                                                    title="Add Birthday Gift"
                                                    class="w-7 h-7 rounded-full bg-white hover:bg-amber-50 border border-[#ECE5D8] flex items-center justify-center shadow-2xs transition p-1 cursor-pointer">
                                                <img src="add_gift.svg" alt="Add Gift" class="w-full h-full object-contain" onerror="this.outerHTML='🎁'">
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Assigned Gifts -->
                                    <div class="mt-3 pt-2 border-t border-[#ECE5D8]">
                                        <div class="flex justify-between items-center text-[11px] text-stone-500 mb-1.5">
                                            <span x-text="`${item.person.gifts ? item.person.gifts.length : 0} gift${(item.person.gifts ? item.person.gifts.length : 0) === 1 ? '' : 's'} · $${calculateTotalSpent(item.person)}`"></span>
                                        </div>
                                        <div class="flex flex-wrap gap-1" x-show="item.person.gifts && item.person.gifts.length > 0">
                                            <template x-for="gift in item.person.gifts" :key="gift.id">
                                                <button @click="openGiftModal(gift)"
                                                        class="px-2 py-0.5 rounded-full text-[11px] font-medium inline-flex items-center gap-1 transition cursor-pointer border shadow-2xs"
                                                        :class="getGiftEventStyle(gift)">
                                                    <span x-text="getGiftEventIcon(gift)"></span>
                                                    <span class="font-semibold" x-text="gift.item_name"></span>
                                                    <span class="opacity-75" x-text="'(' + gift.status + ')'"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <div x-show="!item.person.gifts || item.person.gifts.length === 0" class="text-[11px] text-stone-400 italic">
                                            No gifts added yet.
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Footer with interactive pill indicator dots & quick add -->
                <div class="pt-3 mt-2 border-t border-[#F5EFE6] text-[11px] text-stone-400 flex justify-between items-center gap-2">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <template x-if="birthdayViewMode === 'deck' && upcomingBirthdays.length > 1">
                            <div class="flex items-center gap-1.5">
                                <template x-for="(item, idx) in upcomingBirthdays" :key="item.person.id">
                                    <button type="button"
                                            @click="scrollToBirthday(idx)"
                                            :class="idx === birthdayIndex ? 'w-5 bg-amber-500' : 'w-1.5 bg-stone-300 hover:bg-stone-400'"
                                            class="h-1.5 rounded-full transition-all duration-200 cursor-pointer"
                                            :aria-label="`Show ${item.person.full_name}`"
                                            :title="item.person.full_name"></button>
                                </template>
                            </div>
                        </template>
                        <template x-if="birthdayViewMode !== 'deck' || upcomingBirthdays.length <= 1">
                            <span x-text="`${upcomingBirthdays.length} upcoming birthday${upcomingBirthdays.length === 1 ? '' : 's'}`"></span>
                        </template>
                    </div>

                    <button @click="openPersonModal()" 
                            title="Add Person / Birthday"
                            class="px-2.5 py-1 rounded-full bg-[#EAA23B] hover:bg-[#D9922C] text-white flex items-center gap-1 font-semibold text-xs shadow-2xs transition cursor-pointer shrink-0">
                        <span>🎂+</span>
                        <span>Add Person</span>
                    </button>
                </div>
            </div>

        </div>

        <!-- Filter Row & View Switcher -->
        <div class="flex flex-wrap justify-between items-center gap-4 pt-2">
            <div class="flex overflow-x-auto sm:flex-wrap sm:overflow-visible items-center gap-2 text-xs w-full sm:w-auto pb-1 sm:pb-0">
                <span class="text-[11px] font-bold text-stone-400 tracking-wider mr-1 uppercase shrink-0">FILTER:</span>
                
                <select x-model="filters.relationships" @change="onFilterChange()" class="bg-white border border-[#E3DCDB] rounded-lg px-3 py-1.5 text-stone-700 focus:outline-none shadow-2xs cursor-pointer shrink-0">
                    <option value="">All relationships</option>
                    <template x-for="rel in availableRelationships" :key="rel">
                        <option :value="rel" x-text="rel"></option>
                    </template>
                </select>

                <select x-model="filters.groups" @change="onFilterChange()" class="bg-white border border-[#E3DCDB] rounded-lg px-3 py-1.5 text-stone-700 focus:outline-none shadow-2xs cursor-pointer shrink-0">
                    <option value="">All groups</option>
                    <template x-for="g in existingGroups" :key="g.id">
                        <option :value="g.name" x-text="g.name"></option>
                    </template>
                </select>

                <select x-model="filters.status" @change="onFilterChange()" class="bg-white border border-[#E3DCDB] rounded-lg px-3 py-1.5 text-stone-700 focus:outline-none shadow-2xs cursor-pointer shrink-0">
                    <option value="">All gift statuses</option>
                    <option value="Idea">Idea</option>
                    <option value="Purchased">Purchased</option>
                    <option value="Wrapped">Wrapped</option>
                    <option value="Given">Given</option>
                    <option value="no_gifts">Missing Gift</option>
                    <option value="unassigned">📦 Unassigned Stash</option>
                </select>

                <button type="button" 
                        @click="resetFilters()" 
                        x-show="hasActiveFilters"
                        class="px-3 py-1 rounded-full text-xs font-semibold text-white bg-[#E57373] hover:bg-[#D32F2F] shadow-xs transition-colors duration-150 whitespace-nowrap ml-auto inline-flex items-center gap-1 cursor-pointer shrink-0">
                    <span>✕</span>
                    <span>Clear All</span>
                </button>
            </div>

            <!-- Segmented View Switcher -->
            <div class="flex items-center bg-[#EDE7DC] rounded-xl p-1 border border-[#DFD8CC] text-xs font-semibold">
                <button @click="activeView = 'standard'" class="px-3 py-1 rounded-lg transition cursor-pointer"
                        :class="activeView === 'standard' ? 'bg-[#1C1917] text-white shadow-xs' : 'text-stone-600 hover:text-stone-900'">
                    ▦ Cards
                </button>
                <button @click="activeView = 'compact'" class="px-3 py-1 rounded-lg transition cursor-pointer"
                        :class="activeView === 'compact' ? 'bg-[#1C1917] text-white shadow-xs' : 'text-stone-600 hover:text-stone-900'">
                    ≡ List
                </button>
                <button @click="activeView = 'status_board'" class="px-3 py-1 rounded-lg transition cursor-pointer"
                        :class="activeView === 'status_board' ? 'bg-[#1C1917] text-white shadow-xs' : 'text-stone-600 hover:text-stone-900'">
                    ▥ Status
                </button>
            </div>
        </div>

        <!-- Main Content Area -->
        <main id="main-content" class="space-y-6 scroll-mt-24 min-h-[85vh] pb-32">

            <!-- VIEW 1: Standard Cards -->
            <div x-show="activeView === 'standard'" class="space-y-8">
                <!-- Unassigned Stash View -->
                <div x-show="filters.status === 'unassigned' || (search.trim().length > 0 && filteredStash.length > 0)" class="space-y-4">
                    <div class="bg-white rounded-app border border-[#ECE5D8] p-6 shadow-2xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#F5EFE6] pb-4 mb-5">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-amber-100/70 text-amber-800 flex items-center justify-center text-2xl shadow-xs">
                                    📦
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-serif font-bold text-xl text-stone-900" x-text="search.trim().length > 0 ? 'Matching Stash Gifts' : 'Unassigned Gift Stash'"></h3>
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-700" x-text="`${filteredStash.length} item${filteredStash.length === 1 ? '' : 's'}`"></span>
                                    </div>
                                    <p class="text-xs text-stone-500 mt-0.5" x-text="search.trim().length > 0 ? 'Gifts in your unassigned stash matching your search.' : 'Advance gifts purchased ahead of time without an assigned recipient yet.'"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-stone-500 font-medium" x-text="`Total value: $${calculateStashTotal()}`"></span>
                                <button @click="openGiftModal({ person_id: '' })" 
                                        class="px-4 py-2 bg-[#EAA23B] hover:bg-[#D9922C] text-white rounded-full text-xs font-semibold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                                    <span>＋</span>
                                    <span>Add to Stash</span>
                                </button>
                            </div>
                        </div>

                        <!-- Stash items grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" x-show="filteredStash.length > 0">
                            <template x-for="item in filteredStash" :key="item.id">
                                <div class="border border-[#ECE5D8] bg-[#FAF7F2] rounded-2xl p-4 shadow-2xs flex gap-3.5 items-start hover:border-[#D8CFBF] transition group">
                                    <template x-if="item.image_path">
                                        <img :src="getImageUrl(item.image_path)" 
                                             @click.stop="openLightbox(getImageUrl(item.image_path))"
                                             class="w-16 h-16 rounded-xl object-cover border border-[#DFD8CC] shrink-0 cursor-pointer hover:scale-105 transition shadow-2xs">
                                    </template>
                                    <template x-if="!item.image_path">
                                        <div class="w-16 h-16 rounded-xl bg-white border border-dashed border-[#DFD8CC] flex flex-col items-center justify-center text-stone-400 shrink-0">
                                            <span class="text-base">📦</span>
                                            <span class="text-[9px] mt-0.5 font-medium">No photo</span>
                                        </div>
                                    </template>

                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-start gap-1">
                                            <h4 class="font-bold text-sm text-stone-900 truncate" x-text="item.item_name"></h4>
                                            <span class="text-xs font-serif font-bold text-[#EAA23B]" x-text="'$' + (item.price || 0)"></span>
                                        </div>
                                        <div class="flex items-center gap-2 mt-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                                  :class="getStatusPillClass(item.status)" x-text="item.status"></span>
                                            <span class="text-[11px] text-stone-400 truncate" x-show="item.storage_location" x-text="'📍 ' + item.storage_location"></span>
                                        </div>
                                        <div class="mt-3 pt-2 border-t border-stone-200/60 flex justify-between items-center text-xs">
                                            <button @click="openGiftModal(item)" class="text-stone-700 hover:text-stone-900 font-semibold underline text-xs cursor-pointer">
                                                ✏️ Edit / Assign
                                            </button>
                                            <button @click="deleteGift(item.id)" class="text-stone-400 hover:text-red-600 text-xs cursor-pointer">
                                                🗑️
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Unfiltered Standard View -->
                <template x-if="!hasActiveFilters && (!search || !search.trim())">
                    <div class="space-y-8">
                        <template x-for="grp in displayGroups" :key="grp.title">
                            <div class="space-y-4">
                                <h3 class="font-serif font-bold text-xl text-stone-800 flex items-center gap-2">
                                    <span x-text="grp.title"></span>
                                    <span class="text-xs font-sans font-normal text-stone-400" x-text="`(${grp.members.length})`"></span>
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <template x-for="(person, idx) in grp.members" :key="person.id">
                                        <div class="bg-white rounded-app border border-[#ECE5D8] p-5 shadow-2xs hover:border-[#D8CFBF] transition flex flex-col justify-between">
                                            <div>
                                                <div class="flex justify-between items-start">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-xs cursor-pointer"
                                                             @click="openPersonModal(person)"
                                                             :class="getAvatarColorClass(person.id || idx)">
                                                            <span x-text="person.full_name ? person.full_name.charAt(0).toUpperCase() : '?'"></span>
                                                        </div>
                                                        <div>
                                                            <div class="flex items-center gap-1.5">
                                                                <h4 class="font-serif font-bold text-lg text-stone-900 leading-snug cursor-pointer hover:underline" 
                                                                    @click="openPersonModal(person)" 
                                                                    x-text="person.full_name"></h4>
                                                                <span x-show="person.is_abroad == 1" class="text-xs" title="Abroad">✈️</span>
                                                            </div>
                                                            <span class="text-xs text-stone-500 font-medium" x-text="person.relationship || 'Friend'"></span>
                                                        </div>
                                                    </div>
                                                    <div class="flex items-center gap-1.5">
                                                        <button @click.stop="deletePerson(person.id, person.full_name)"
                                                                title="Delete Person"
                                                                class="w-7 h-7 rounded-full flex items-center justify-center text-stone-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                            <svg class="w-4 h-4 stroke-current" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                                <path d="M3 6h18"/>
                                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                                <line x1="10" y1="11" x2="10" y2="17"/>
                                                                <line x1="14" y1="11" x2="14" y2="17"/>
                                                            </svg>
                                                        </button>
                                                        <button @click="openGiftModal({ person_id: person.id })" 
                                                                title="Add Gift"
                                                                class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 border border-[#ECE5D8] flex items-center justify-center shadow-2xs transition p-1 cursor-pointer">
                                                            <img src="add_gift.svg" alt="Add Gift" class="w-full h-full object-contain" onerror="this.outerHTML='🎁'">
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="mt-3 flex items-center gap-1.5 text-xs text-stone-400 font-medium" x-show="person.birthdate">
                                                    <span>🎂</span>
                                                    <span x-text="formatDate(person.birthdate)"></span>
                                                </div>
                                                <div class="mt-3 flex flex-wrap gap-1.5">
                                                    <template x-for="gName in (person.group_names ? person.group_names.split(',') : ['General'])" :key="gName">
                                                        <span class="bg-[#F0EBE1] text-stone-600 text-[11px] font-medium px-2.5 py-0.5 rounded-full" x-text="gName.trim()"></span>
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="mt-6 pt-3 border-t border-[#F5EFE6]">
                                                <div class="flex justify-between items-center text-xs text-stone-500 mb-2">
                                                    <span x-text="`${person.gifts ? person.gifts.length : 0} gift${(person.gifts ? person.gifts.length : 0) === 1 ? '' : 's'} · $${calculateTotalSpent(person)}`"></span>
                                                    <span class="text-stone-300 text-[10px]">▼</span>
                                                </div>
                                                <!-- Categorized Gifts -->
                                                <div class="flex flex-wrap gap-1.5" x-show="person.gifts && person.gifts.length > 0">
                                                    <template x-for="gift in person.gifts" :key="gift.id">
                                                        <button @click="openGiftModal(gift)"
                                                                class="px-2.5 py-1 rounded-full text-xs font-medium inline-flex items-center gap-1.5 transition cursor-pointer border shadow-2xs"
                                                                :class="getGiftEventStyle(gift)">
                                                            <span x-text="getGiftEventIcon(gift)"></span>
                                                            <span class="font-semibold" x-text="gift.item_name"></span>
                                                            <span class="text-[10px] opacity-75" x-text="'(' + gift.status + ')'"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                                <div x-show="!person.gifts || person.gifts.length === 0" class="text-xs text-stone-400 italic">
                                                    No gifts added yet.
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Filtered or Search Flat View -->
                <template x-if="(hasActiveFilters && filters.status !== 'unassigned') || (search && search.trim().length > 0)">
                    <div class="space-y-4">
                        <!-- Search header if searching -->
                        <div x-show="search.trim().length > 0" class="flex items-center justify-between">
                            <span class="text-xs text-stone-500 font-medium" x-text="`Search results for &ldquo;${search}&rdquo; (${filteredPeople.length} ${filteredPeople.length === 1 ? 'person' : 'people'})`"></span>
                        </div>

                        <div x-show="filteredPeople.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <template x-for="(person, idx) in filteredPeople" :key="person.id">
                                <div class="bg-white rounded-app border border-[#ECE5D8] p-5 shadow-2xs hover:border-[#D8CFBF] transition flex flex-col justify-between">
                                    <div>
                                        <div class="flex justify-between items-start">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-xs cursor-pointer"
                                                     @click="openPersonModal(person)"
                                                     :class="getAvatarColorClass(person.id || idx)">
                                                    <span x-text="person.full_name ? person.full_name.charAt(0).toUpperCase() : '?'"></span>
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-1.5">
                                                        <h4 class="font-serif font-bold text-lg text-stone-900 leading-snug cursor-pointer hover:underline" 
                                                            @click="openPersonModal(person)" 
                                                            x-text="person.full_name"></h4>
                                                        <span x-show="person.is_abroad == 1" class="text-xs" title="Abroad">✈️</span>
                                                    </div>
                                                    <span class="text-xs text-stone-500 font-medium" x-text="person.relationship || 'Friend'"></span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <button @click.stop="deletePerson(person.id, person.full_name)"
                                                        title="Delete Person"
                                                        class="w-7 h-7 rounded-full flex items-center justify-center text-stone-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                    <svg class="w-4 h-4 stroke-current" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M3 6h18"/>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                        <line x1="10" y1="11" x2="10" y2="17"/>
                                                        <line x1="14" y1="11" x2="14" y2="17"/>
                                                    </svg>
                                                </button>
                                                <button @click="openGiftModal({ person_id: person.id })" 
                                                        title="Add Gift"
                                                        class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 border border-[#ECE5D8] flex items-center justify-center shadow-2xs transition p-1 cursor-pointer">
                                                    <img src="add_gift.svg" alt="Add Gift" class="w-full h-full object-contain" onerror="this.outerHTML='🎁'">
                                                </button>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex items-center gap-1.5 text-xs text-stone-400 font-medium" x-show="person.birthdate">
                                            <span>🎂</span>
                                            <span x-text="formatDate(person.birthdate)"></span>
                                        </div>
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            <template x-for="grp in (person.group_names ? person.group_names.split(',') : ['General'])" :key="grp">
                                                <span class="bg-[#F0EBE1] text-stone-600 text-[11px] font-medium px-2.5 py-0.5 rounded-full" x-text="grp.trim()"></span>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="mt-6 pt-3 border-t border-[#F5EFE6]">
                                        <div class="flex justify-between items-center text-xs text-stone-500 mb-2">
                                            <span x-text="`${person.gifts ? person.gifts.length : 0} gift${(person.gifts ? person.gifts.length : 0) === 1 ? '' : 's'} · $${calculateTotalSpent(person)}`"></span>
                                            <span class="text-stone-300 text-[10px]">▼</span>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5" x-show="person.gifts && person.gifts.length > 0">
                                            <template x-for="gift in person.gifts" :key="gift.id">
                                                <button @click="openGiftModal(gift)"
                                                        class="px-2.5 py-1 rounded-full text-xs font-medium inline-flex items-center gap-1.5 transition cursor-pointer border shadow-2xs"
                                                        :class="getGiftEventStyle(gift)">
                                                    <span x-text="getGiftEventIcon(gift)"></span>
                                                    <span class="font-semibold" x-text="gift.item_name"></span>
                                                    <span class="text-[10px] opacity-75" x-text="'(' + gift.status + ')'"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <div x-show="!person.gifts || person.gifts.length === 0" class="text-xs text-stone-400 italic">
                                            No gifts added yet.
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Empty state when no people match -->
                        <div x-show="filteredPeople.length === 0 && (search.trim().length === 0 || filteredStash.length === 0)" 
                             class="bg-white rounded-app border border-[#ECE5D8] p-8 text-center shadow-2xs">
                            <div class="text-3xl mb-2">🔍</div>
                            <h4 class="font-serif font-bold text-base text-stone-900 mb-1" x-text="search.trim().length > 0 ? 'No matching people or gifts' : 'No matching people'"></h4>
                            <p class="text-xs text-stone-500 max-w-sm mx-auto mb-4" x-text="search.trim().length > 0 ? `We couldn't find anyone or any gifts matching &ldquo;${search}&rdquo;.` : 'No people match the selected filters.'"></p>
                            <button @click="search.trim().length > 0 ? clearSearch() : resetFilters()" class="px-4 py-1.5 bg-[#FAF7F2] hover:bg-[#F2EDE4] border border-[#ECE5D8] rounded-full text-xs font-semibold text-stone-700 transition cursor-pointer">
                                Clear <span x-text="search.trim().length > 0 ? 'Search' : 'Filters'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- VIEW 2: Compact List Table View -->
            <div x-show="activeView === 'compact'" class="space-y-6">
                <!-- Unfiltered Grouped View -->
                <template x-if="!hasActiveFilters && (!search || !search.trim())">
                    <div class="space-y-8">
                        <template x-for="grp in displayGroups" :key="grp.title">
                            <div class="space-y-3">
                                <h3 class="font-serif font-bold text-lg text-stone-800 flex items-center gap-2">
                                    <span x-text="grp.title"></span>
                                    <span class="text-xs font-sans font-normal text-stone-400" x-text="`(${grp.members.length})`"></span>
                                </h3>

                                <div class="bg-white rounded-app border border-[#ECE5D8] overflow-hidden shadow-2xs">
                                    <div class="bg-[#231C18] text-white px-6 py-3.5 flex justify-between items-center text-[11px] font-bold tracking-wider uppercase">
                                        <div class="w-1/3">NAME</div>
                                        <div class="w-1/2">GIFT</div>
                                        <div class="w-1/6 text-right"></div>
                                    </div>

                                    <div class="divide-y divide-[#F2EDE4]">
                                        <template x-for="(person, idx) in grp.members" :key="person.id">
                                            <div class="px-6 py-4 flex items-center justify-between hover:bg-[#FAF7F2]/60 transition">
                                                <div class="w-1/3 flex items-center gap-3">
                                                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-xs shrink-0 cursor-pointer"
                                                         @click="openPersonModal(person)"
                                                         :class="getAvatarColorClass(person.id || idx)">
                                                        <span x-text="person.full_name ? person.full_name.charAt(0).toUpperCase() : '?'"></span>
                                                    </div>
                                                    <div class="flex items-center gap-1.5 truncate">
                                                        <span class="font-serif font-bold text-base text-stone-900 cursor-pointer hover:underline truncate"
                                                              @click="openPersonModal(person)"
                                                              x-text="person.full_name"></span>
                                                        <span x-show="person.is_abroad == 1" class="text-xs">✈️</span>
                                                    </div>
                                                </div>

                                                <div class="w-1/2 flex flex-wrap gap-2 items-center">
                                                    <template x-for="gift in person.gifts" :key="gift.id">
                                                        <button @click="openGiftModal(gift)"
                                                                class="px-3 py-1 rounded-full text-xs font-medium inline-flex items-center gap-1.5 transition cursor-pointer border shadow-2xs"
                                                                :class="getGiftEventStyle(gift)">
                                                            <span x-text="getGiftEventIcon(gift)"></span>
                                                            <span x-text="gift.item_name"></span>
                                                        </button>
                                                    </template>
                                                    <span x-show="!person.gifts || person.gifts.length === 0" class="text-xs text-stone-400 font-medium">
                                                        No gifts yet
                                                    </span>
                                                </div>

                                                <div class="w-1/6 text-right flex items-center justify-end gap-2">
                                                    <button @click.stop="deletePerson(person.id, person.full_name)"
                                                            title="Delete Person"
                                                            class="w-7 h-7 rounded-full flex items-center justify-center text-stone-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                        <svg class="w-4 h-4 stroke-current" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M3 6h18"/>
                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                            <line x1="10" y1="11" x2="10" y2="17"/>
                                                            <line x1="14" y1="11" x2="14" y2="17"/>
                                                        </svg>
                                                    </button>
                                                    <button @click="openGiftModal({ person_id: person.id })" 
                                                            title="Add Gift"
                                                            class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg hover:bg-stone-100 text-xs font-bold text-stone-900 transition cursor-pointer">
                                                        <img src="add_gift.svg" alt="" class="w-6 h-6 object-contain" onerror="this.outerHTML='🎁'">
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Filtered or Search View -->
                <template x-if="(hasActiveFilters && filters.status !== 'unassigned') || (search && search.trim().length > 0)">
                    <div class="space-y-4">
                        <!-- Search header if searching -->
                        <div x-show="search.trim().length > 0" class="flex items-center justify-between">
                            <span class="text-xs text-stone-500 font-medium" x-text="`Search results for &ldquo;${search}&rdquo; (${filteredPeople.length} ${filteredPeople.length === 1 ? 'person' : 'people'})`"></span>
                        </div>

                        <div x-show="filteredPeople.length > 0" class="bg-white rounded-app border border-[#ECE5D8] overflow-hidden shadow-2xs">
                            <div class="bg-[#231C18] text-white px-6 py-3.5 flex justify-between items-center text-[11px] font-bold tracking-wider uppercase">
                                <div class="w-1/3">NAME</div>
                                <div class="w-1/2">GIFT</div>
                                <div class="w-1/6 text-right"></div>
                            </div>

                            <div class="divide-y divide-[#F2EDE4]">
                                <template x-for="(person, idx) in filteredPeople" :key="person.id">
                                    <div class="px-6 py-4 flex items-center justify-between hover:bg-[#FAF7F2]/60 transition">
                                        <div class="w-1/3 flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-xs shrink-0 cursor-pointer"
                                                 @click="openPersonModal(person)"
                                                 :class="getAvatarColorClass(person.id || idx)">
                                                <span x-text="person.full_name ? person.full_name.charAt(0).toUpperCase() : '?'"></span>
                                            </div>
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="font-serif font-bold text-base text-stone-900 cursor-pointer hover:underline truncate"
                                                      @click="openPersonModal(person)"
                                                      x-text="person.full_name"></span>
                                                <span x-show="person.is_abroad == 1" class="text-xs">✈️</span>
                                            </div>
                                        </div>

                                        <div class="w-1/2 flex flex-wrap gap-2 items-center">
                                            <template x-for="gift in person.gifts" :key="gift.id">
                                                <button @click="openGiftModal(gift)"
                                                        class="px-3 py-1 rounded-full text-xs font-medium inline-flex items-center gap-1.5 transition cursor-pointer border shadow-2xs"
                                                        :class="getGiftEventStyle(gift)">
                                                    <span x-text="getGiftEventIcon(gift)"></span>
                                                    <span x-text="gift.item_name"></span>
                                                </button>
                                            </template>
                                            <span x-show="!person.gifts || person.gifts.length === 0" class="text-xs text-stone-400 font-medium">
                                                No gifts yet
                                            </span>
                                        </div>

                                        <div class="w-1/6 text-right flex items-center justify-end gap-2">
                                            <button @click.stop="deletePerson(person.id, person.full_name)"
                                                    title="Delete Person"
                                                    class="w-7 h-7 rounded-full flex items-center justify-center text-stone-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                <svg class="w-4 h-4 stroke-current" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 6h18"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    <line x1="10" y1="11" x2="10" y2="17"/>
                                                    <line x1="14" y1="11" x2="14" y2="17"/>
                                                </svg>
                                            </button>
                                            <button @click="openGiftModal({ person_id: person.id })" 
                                                    title="Add Gift"
                                                    class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg hover:bg-stone-100 text-xs font-bold text-stone-900 transition cursor-pointer">
                                                <img src="add_gift.svg" alt="" class="w-6 h-6 object-contain" onerror="this.outerHTML='🎁'">
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Empty state -->
                        <div x-show="filteredPeople.length === 0" 
                             class="bg-white rounded-app border border-[#ECE5D8] p-8 text-center shadow-2xs">
                            <div class="text-3xl mb-2">🔍</div>
                            <h4 class="font-serif font-bold text-base text-stone-900 mb-1" x-text="search.trim().length > 0 ? 'No matching people or gifts' : 'No matching people'"></h4>
                            <p class="text-xs text-stone-500 max-w-sm mx-auto mb-4" x-text="search.trim().length > 0 ? `We couldn't find anyone or any gifts matching &ldquo;${search}&rdquo;.` : 'No people match the selected filters.'"></p>
                            <button @click="search.trim().length > 0 ? clearSearch() : resetFilters()" class="px-4 py-1.5 bg-[#FAF7F2] hover:bg-[#F2EDE4] border border-[#ECE5D8] rounded-full text-xs font-semibold text-stone-700 transition cursor-pointer">
                                Clear <span x-text="search.trim().length > 0 ? 'Search' : 'Filters'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- VIEW 3: Status Kanban Board -->
            <div x-show="activeView === 'status_board'" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <template x-for="col in ['Idea', 'Purchased', 'Wrapped', 'Given']" :key="col">
                    <div class="bg-white rounded-app border border-[#ECE5D8] p-4 shadow-2xs">
                        <h4 class="font-serif font-bold text-sm text-stone-900 mb-3 flex justify-between items-center">
                            <span x-text="col"></span>
                            <span class="text-xs font-sans px-2 py-0.5 bg-stone-100 rounded-full text-stone-600" x-text="getGiftsByStatus(col).length"></span>
                        </h4>
                        <div class="space-y-2.5">
                            <template x-for="item in getGiftsByStatus(col)" :key="item.id">
                                <div class="border border-[#ECE5D8] bg-[#FAF7F2] rounded-xl p-3 text-xs shadow-2xs flex gap-3 items-start">
                                    <template x-if="item.image_path">
                                        <img :src="getImageUrl(item.image_path)" 
                                             @click.stop="openLightbox(getImageUrl(item.image_path))"
                                             class="w-12 h-12 rounded-lg object-cover border border-[#DFD8CC] shrink-0 cursor-pointer hover:scale-105 transition shadow-2xs">
                                    </template>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5 font-semibold text-stone-900 truncate">
                                            <span x-text="getGiftEventIcon(item)"></span>
                                            <span x-text="item.item_name"></span>
                                        </div>
                                        <div class="text-stone-500 text-[11px] mt-0.5 truncate">👤 <span x-text="item.recipient_name"></span></div>
                                        <div class="mt-2 flex justify-between items-center text-[10px]">
                                            <span class="font-serif text-[#EAA23B] font-bold" x-text="'$' + (item.price || 0)"></span>
                                            <button @click="openGiftModal(item)" class="text-stone-500 hover:text-stone-900 underline cursor-pointer">Edit</button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </main>
    </div>

    <!-- Mobile Floating Bottom Interface (Search + Unified Add Button) -->
    <div class="fixed bottom-4 left-4 right-4 sm:hidden z-50 transition-[bottom] duration-150"
         :class="keyboardOffset > 0 ? 'pb-0' : 'pb-[env(safe-area-inset-bottom)]'"
         :style="keyboardOffset > 0 ? `bottom: ${keyboardOffset + 12}px` : ''"
         x-data="{ openMobileAdd: false }" @click.away="openMobileAdd = false">
        <!-- Popover Menu Opening Upwards -->
        <div x-show="openMobileAdd" 
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-2 scale-95"
             class="absolute right-0 bottom-full mb-3 w-44 bg-white border border-[#ECE5D8] rounded-2xl shadow-2xl py-1.5 divide-y divide-stone-100 overflow-hidden z-50"
             style="display: none;">
            <button @click="openPersonModal(); openMobileAdd = false" class="w-full text-left px-4 py-2.5 text-xs font-semibold text-stone-800 hover:bg-[#FAF7F2] flex items-center gap-2.5 transition cursor-pointer">
                <span class="w-6 h-6 rounded-full bg-[#E66A55]/15 text-[#E66A55] flex items-center justify-center text-xs">👤</span>
                <span>Person</span>
            </button>
            <button @click="openGiftModal(); openMobileAdd = false" class="w-full text-left px-4 py-2.5 text-xs font-semibold text-stone-800 hover:bg-[#FAF7F2] flex items-center gap-2.5 transition cursor-pointer">
                <span class="w-6 h-6 rounded-full bg-[#EAA23B]/15 text-[#EAA23B] flex items-center justify-center text-xs">🎁</span>
                <span>Gift</span>
            </button>
            <button @click="openEventModal(); openMobileAdd = false" class="w-full text-left px-4 py-2.5 text-xs font-semibold text-stone-800 hover:bg-[#FAF7F2] flex items-center gap-2.5 transition cursor-pointer">
                <span class="w-6 h-6 rounded-full bg-[#5FA593]/15 text-[#5FA593] flex items-center justify-center text-xs">📅</span>
                <span>Event</span>
            </button>
        </div>

        <!-- Capsule Container -->
        <div class="bg-white/95 backdrop-blur-xl border border-stone-200/90 rounded-full px-2.5 py-1.5 flex items-center gap-2 shadow-2xl">
            <!-- Integrated Mobile Search -->
            <div class="relative flex-1" @click.away="searchFocused = false">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-stone-400 text-sm">🔍</span>
                <input type="text" x-model="search" placeholder="Search..."
                       @focus="searchFocused = true"
                       @input="onSearchInput()"
                       @keydown.enter="scrollToCards(); searchFocused = false; $event.target.blur();"
                       class="pl-9 pr-8 py-1.5 text-base bg-stone-100/90 rounded-full w-full focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#EAA23B]/60 transition">
                <button x-show="search.length > 0" 
                        @click="clearSearch()" 
                        type="button"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-stone-400 hover:text-stone-600 cursor-pointer text-xs"
                        title="Clear search">
                    ✕
                </button>

                <!-- Mobile Autocomplete Suggestions (Expands Upward) -->
                <div x-show="searchFocused && search.trim().length > 0 && searchSuggestions.length > 0" 
                     class="absolute left-0 right-0 bottom-full mb-3 bg-white border border-[#ECE5D8] rounded-2xl shadow-xl max-h-52 overflow-y-auto py-1 z-50"
                     style="display: none;">
                    <template x-for="item in searchSuggestions" :key="item.id + '-' + item.type">
                        <div @click="selectSuggestion(item); searchFocused = false;" 
                             class="px-4 py-2.5 text-xs hover:bg-[#FAF7F2] cursor-pointer flex items-center justify-between border-b border-stone-100 last:border-none">
                            <div class="truncate mr-2">
                                <span class="font-semibold text-stone-900" x-text="item.title"></span>
                                <span class="text-stone-400 text-[10px] ml-1 uppercase" x-text="`(${item.type})`"></span>
                            </div>
                            <span class="text-[11px] text-stone-500 shrink-0" x-text="item.subtitle"></span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Mobile Unified (+) Button -->
            <button @click="openMobileAdd = !openMobileAdd" 
                    class="w-9 h-9 shrink-0 rounded-full bg-[#1C1917] text-white flex items-center justify-center shadow-sm transition-transform duration-200 active:scale-95 cursor-pointer"
                    :class="openMobileAdd ? 'rotate-45' : ''"
                    aria-label="Add item">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 stroke-current stroke-2" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Modal: Clean Up / Merge Duplicates -->
    <div x-show="showMergeModal" 
         @keydown.escape.window="showMergeModal = false"
         class="fixed inset-0 bg-[#231C18]/50 backdrop-blur-xs flex items-center justify-center p-4 z-50" 
         style="display: none;">
        <div class="bg-white rounded-app max-w-lg w-full p-6 space-y-5 shadow-xl border border-[#ECE5D8]" @click.away="showMergeModal = false">
            <div class="flex justify-between items-center border-b border-[#F0EBE1] pb-3">
                <h3 class="font-serif font-bold text-xl text-stone-900 flex items-center gap-2">
                    <span>🔀</span> Clean Up & Merge Duplicates
                </h3>
                <button @click="showMergeModal = false" class="text-stone-400 hover:text-stone-700">✕</button>
            </div>

            <!-- Tab Switcher -->
            <div class="flex border-b border-stone-200 text-xs font-semibold">
                <button @click="mergeMode = 'groups'" 
                        class="pb-2 px-3 border-b-2 transition cursor-pointer"
                        :class="mergeMode === 'groups' ? 'border-[#1C1917] text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-800'">
                    Merge Groups
                </button>
                <button @click="mergeMode = 'people'" 
                        class="pb-2 px-3 border-b-2 transition cursor-pointer"
                        :class="mergeMode === 'people' ? 'border-[#1C1917] text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-800'">
                    Merge People
                </button>
            </div>

            <!-- Mode 1: Merge Groups -->
            <div x-show="mergeMode === 'groups'" class="space-y-4">
                <p class="text-xs text-stone-600">
                    Combine people in duplicate or closely named groups into one unified group. The duplicate group will be removed.
                </p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Duplicate Group to Remove (Source):</label>
                        <select x-model="mergeSourceGroup" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white">
                            <option value="">Select group to merge away...</option>
                            <template x-for="g in existingGroups" :key="g.id">
                                <option :value="g.id" x-text="g.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Target Group to Keep:</label>
                        <select x-model="mergeTargetGroup" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white">
                            <option value="">Select target group to keep...</option>
                            <template x-for="g in existingGroups" :key="g.id">
                                <option :value="g.id" x-text="g.name" :disabled="g.id == mergeSourceGroup"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button @click="showMergeModal = false" class="px-4 py-2 text-sm font-semibold text-stone-600 hover:text-stone-800">Cancel</button>
                    <button @click="executeGroupMerge()" class="px-5 py-2 bg-[#1C1917] text-white rounded-full text-sm font-semibold shadow-xs">
                        Merge Groups
                    </button>
                </div>
            </div>

            <!-- Mode 2: Merge People -->
            <div x-show="mergeMode === 'people'" class="space-y-4">
                <p class="text-xs text-stone-600">
                    Merge two duplicate contact entries. All gifts and groups from the duplicate will be moved to the primary person.
                </p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Duplicate Person to Remove (Source):</label>
                        <select x-model="mergeSourcePerson" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white">
                            <option value="">Select duplicate person...</option>
                            <template x-for="p in people" :key="p.id">
                                <option :value="p.id" x-text="`${p.full_name} (${p.relationship || 'Friend'})`"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Primary Person to Keep (Target):</label>
                        <select x-model="mergeTargetPerson" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white">
                            <option value="">Select primary person to keep...</option>
                            <template x-for="p in people" :key="p.id">
                                <option :value="p.id" x-text="`${p.full_name} (${p.relationship || 'Friend'})`" :disabled="p.id == mergeSourcePerson"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button @click="showMergeModal = false" class="px-4 py-2 text-sm font-semibold text-stone-600 hover:text-stone-800">Cancel</button>
                    <button @click="executePeopleMerge()" class="px-5 py-2 bg-[#E66A55] text-white rounded-full text-sm font-semibold shadow-xs">
                        Merge Contacts
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Add / Edit Person -->
    <div x-show="showPersonModal" 
         @keydown.escape.window="showPersonModal = false"
         class="fixed inset-0 bg-[#231C18]/50 backdrop-blur-xs flex items-center justify-center p-4 z-50" 
         style="display: none;">
        <div class="bg-white rounded-app max-w-md w-full p-6 space-y-4 shadow-xl border border-[#ECE5D8]" @click.away="showPersonModal = false">
            <h3 class="font-serif font-bold text-xl text-stone-900" x-text="currentPerson.id ? 'Edit Person' : 'Add Person'"></h3>
            <div class="space-y-3">
                <input type="text" x-model="currentPerson.full_name" placeholder="Full Name *" 
                       class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-[#EAA23B] focus:outline-none">
                
                <div>
                    <label class="block text-xs font-semibold text-stone-500 mb-1">Relationship</label>
                    <select x-model="currentPerson.relationship" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white text-stone-800">
                        <template x-for="rel in availableRelationships" :key="rel">
                            <option :value="rel" x-text="rel"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-500 mb-1">Groups</label>
                    <div class="flex flex-wrap gap-1.5 mb-2 max-h-24 overflow-y-auto border border-[#ECE5D8] p-2 rounded-xl bg-stone-50/50">
                        <template x-for="grp in existingGroups" :key="grp.id">
                            <button type="button" @click="toggleGroup(grp.name)" 
                                    class="px-2.5 py-1 text-xs rounded-full border transition cursor-pointer"
                                    :class="selectedGroups.includes(grp.name) ? 'bg-[#1C1917] text-white border-transparent' : 'bg-white text-stone-600 border-[#DFD8CC]'"
                                    x-text="grp.name">
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-500 mb-1">Birthday</label>
                    <input type="date" x-model="currentPerson.birthdate" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white text-stone-800">
                </div>

                <div class="p-2.5 bg-stone-50 border border-stone-200 rounded-xl flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-stone-800">Abroad</span>
                        <p class="text-[11px] text-stone-500">Lives overseas (shows airplane icon)</p>
                    </div>
                    <input type="checkbox" x-model="currentPerson.is_abroad" class="rounded text-[#EAA23B] w-4 h-4">
                </div>

                <textarea x-model="currentPerson.notes" placeholder="Notes (interests, clothing sizes...)" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm"></textarea>
            </div>
            
            <!-- Bottom Actions with Direct "Add Gift" Button -->
            <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-2 pt-3 border-t border-[#F0EBE1]">
                <div>
                    <!-- Delete Button -->
                    <button type="button" 
                            x-show="currentPerson.id" 
                            @click="deletePerson(currentPerson.id, currentPerson.full_name)" 
                            title="Delete Person"
                            class="p-2 text-stone-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition inline-flex items-center gap-1.5 text-xs font-medium cursor-pointer">
                        <svg class="w-4 h-4 stroke-current" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            <line x1="10" y1="11" x2="10" y2="17"/>
                            <line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                        <span>Delete</span>
                    </button>
                </div>
                
                <div class="flex items-center gap-2 justify-end">
                    <button type="button" 
                            @click="savePersonAndAddGift()" 
                            class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 border border-[#DFD8CC] rounded-full text-xs font-semibold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <span>🎁</span>
                        <span>+ Add Gift</span>
                    </button>

                    <button type="button" @click="showPersonModal = false" class="px-3 py-2 text-xs font-semibold text-stone-600 hover:text-stone-800 cursor-pointer">Cancel</button>
                    <button type="button" @click="savePerson()" class="px-4 py-2 bg-[#E66A55] hover:bg-[#D75944] text-white rounded-full text-xs font-semibold shadow-xs cursor-pointer">Save</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Add / Edit Gift (With Searchable Autocomplete Recipient) -->
    <div x-show="showGiftModal" 
         @keydown.escape.window="showGiftModal = false"
         class="fixed inset-0 bg-[#231C18]/50 backdrop-blur-xs flex items-center justify-center p-4 z-50" 
         style="display: none;">
        <div class="bg-white rounded-app max-w-md w-full p-6 space-y-4 shadow-xl border border-[#ECE5D8] max-h-[92vh] overflow-y-auto" @click.away="showGiftModal = false">
            <h3 class="font-serif font-bold text-xl text-stone-900" x-text="currentGift.id ? 'Edit Gift' : 'Add Gift'"></h3>
            <div class="space-y-3">
                <input type="text" x-model="currentGift.item_name" placeholder="Gift Name *" 
                       class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-[#EAA23B] focus:outline-none">
                
                <!-- Searchable Recipient Field -->
                <div class="relative" @click.away="recipientDropdownOpen = false">
                    <label class="block text-[11px] font-semibold text-stone-500 mb-0.5">Recipient (Search by Name)</label>
                    <div class="relative">
                        <input type="text" 
                               x-model="recipientSearchQuery" 
                               @focus="recipientDropdownOpen = true"
                               placeholder="Type name or select Stash..." 
                               class="w-full border border-[#DFD8CC] rounded-xl pl-3 pr-8 py-2 text-sm bg-white text-stone-800 focus:outline-none focus:ring-2 focus:ring-[#EAA23B]">
                        <button type="button" 
                                x-show="currentGift.person_id" 
                                @click="selectRecipient(null, '')"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700 text-xs">✕</button>
                    </div>

                    <!-- Filtered Dropdown Popover -->
                    <div x-show="recipientDropdownOpen" 
                         class="absolute left-0 right-0 mt-1 bg-white border border-[#DFD8CC] rounded-xl shadow-xl max-h-48 overflow-y-auto z-50 divide-y divide-stone-100 text-xs"
                         style="display: none;">
                        <div @click="selectRecipient(null, '📦 -- Unassigned Stash --')" 
                             class="p-2.5 hover:bg-[#FAF7F2] cursor-pointer text-stone-700 font-semibold flex items-center gap-1.5">
                            <span>📦</span> Unassigned Stash
                        </div>
                        <template x-for="p in filteredRecipientOptions" :key="p.id">
                            <div @click="selectRecipient(p.id, p.full_name)" 
                                 class="p-2.5 hover:bg-[#FAF7F2] cursor-pointer flex justify-between items-center">
                                <span class="font-semibold text-stone-900" x-text="p.full_name"></span>
                                <span class="text-stone-400 text-[11px]" x-text="p.relationship || 'Friend'"></span>
                            </div>
                        </template>
                        <div x-show="filteredRecipientOptions.length === 0" class="p-3 text-stone-400 italic text-center text-xs">
                            No matching people found.
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-stone-500 mb-0.5">Event</label>
                        <select x-model="currentGift.event_id" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white text-stone-800">
                            <option value="">General</option>
                            <template x-for="e in events" :key="e.id">
                                <option :value="e.id" x-text="e.title"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-stone-500 mb-0.5">Status</label>
                        <select x-model="currentGift.status" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm bg-white text-stone-800">
                            <option value="Idea">Idea</option>
                            <option value="Purchased">Purchased</option>
                            <option value="Wrapped">Wrapped</option>
                            <option value="Given">Given</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-stone-500 mb-0.5">Price ($)</label>
                        <input type="number" step="0.01" x-model="currentGift.price" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-stone-500 mb-0.5">Storage Bin</label>
                        <input type="text" x-model="currentGift.storage_location" placeholder="e.g. Closet 2" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm">
                    </div>
                </div>

                <!-- Snapshot Image -->
                <div class="pt-2 border-t border-stone-100">
                    <label class="block text-[11px] font-semibold text-stone-500 mb-1.5">Gift Snapshot</label>
                    <input type="file" id="cameraInput" accept="image/*" capture="environment" @change="handleImageSelection($event)" class="hidden">
                    <input type="file" id="galleryInput" accept="image/*" @change="handleImageSelection($event)" class="hidden">

                    <template x-if="!currentGift.image_preview && !currentGift.image_path">
                        <div class="border-2 border-dashed border-[#DFD8CC] rounded-2xl p-4 bg-[#FAF7F2]/60 text-center space-y-2">
                            <div class="text-xl">📸</div>
                            <div class="text-xs text-stone-600 font-medium">Attach a snapshot so you recognize it while shopping.</div>
                            <div class="flex justify-center gap-2 pt-1">
                                <button type="button" @click="document.getElementById('cameraInput').click()" 
                                        class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#1C1917] hover:bg-stone-800 text-white inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer">
                                    <span>📷</span> Take Photo
                                </button>
                                <button type="button" @click="document.getElementById('galleryInput').click()" 
                                        class="px-3 py-1.5 rounded-full text-xs font-semibold bg-white hover:bg-stone-100 text-stone-700 border border-[#DFD8CC] inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer">
                                    <span>🖼️</span> Browse
                                </button>
                            </div>
                        </div>
                    </template>

                    <template x-if="currentGift.image_preview || currentGift.image_path">
                        <div class="rounded-2xl border border-[#DFD8CC] bg-[#FAF7F2] p-2.5 flex items-center gap-3">
                            <img :src="currentGift.image_preview ? currentGift.image_preview : getImageUrl(currentGift.image_path)" 
                                 class="w-16 h-16 rounded-xl object-cover border border-[#DFD8CC] shadow-2xs">
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-stone-900 block truncate" x-text="currentGift.image_name || currentGift.image_path"></span>
                                <span class="text-[11px] text-emerald-700 font-medium block mt-0.5">✓ Ready</span>
                                <div class="flex items-center gap-3 mt-1.5">
                                    <button type="button" @click="document.getElementById('cameraInput').click()" class="text-xs text-stone-600 hover:text-stone-900 font-semibold underline cursor-pointer">Retake</button>
                                    <button type="button" @click="removeAttachedImage()" class="text-xs text-red-600 hover:text-red-800 font-semibold underline cursor-pointer">Remove</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            
            <div class="flex justify-between items-center pt-2">
                <div>
                    <button type="button" 
                            x-show="currentGift.id" 
                            @click="deleteGift(currentGift.id); showGiftModal = false;" 
                            title="Delete Gift"
                            class="p-2 text-stone-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition inline-flex items-center gap-1.5 text-xs font-medium cursor-pointer">
                        <svg class="w-4 h-4 stroke-current" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            <line x1="10" y1="11" x2="10" y2="17"/>
                            <line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                        <span>Delete</span>
                    </button>
                </div>
                
                <div class="flex gap-2">
                    <button type="button" @click="showGiftModal = false" class="px-4 py-2 text-sm font-semibold text-stone-600 hover:text-stone-800 cursor-pointer">Cancel</button>
                    <button type="button" @click="saveGift()" class="px-5 py-2 bg-[#EAA23B] hover:bg-[#D9922C] text-white rounded-app text-sm font-semibold shadow-xs cursor-pointer">Save Gift</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Add Event -->
    <div x-show="showEventModal" 
         @keydown.escape.window="showEventModal = false"
         class="fixed inset-0 bg-[#231C18]/50 backdrop-blur-xs flex items-center justify-center p-4 z-50" 
         style="display: none;">
        <div class="bg-white rounded-app max-w-md w-full p-6 space-y-4 shadow-xl border border-[#ECE5D8]" @click.away="showEventModal = false">
            <h3 class="font-serif font-bold text-xl text-stone-900">Add Target Event</h3>
            <div class="space-y-3">
                <input type="text" x-model="newEvent.title" placeholder="Event Title (e.g. Christmas 2026)" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm">
                <input type="date" x-model="newEvent.event_date" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button @click="showEventModal = false" class="px-4 py-2 text-sm font-semibold text-stone-600 hover:text-stone-800 cursor-pointer">Cancel</button>
                <button @click="saveEvent()" class="px-5 py-2 bg-[#1C1917] text-white rounded-full text-sm font-semibold shadow-xs cursor-pointer">Save Event</button>
            </div>
        </div>
    </div>

    <!-- Modal: CSV Import -->
    <div x-show="showImportModal" 
         @keydown.escape.window="showImportModal = false"
         class="fixed inset-0 bg-[#231C18]/50 backdrop-blur-xs flex items-center justify-center p-4 z-50" 
         style="display: none;">
        <div class="bg-white rounded-app max-w-md w-full p-6 space-y-4 shadow-xl border border-[#ECE5D8]" @click.away="showImportModal = false">
            <h3 class="font-serif font-bold text-xl text-stone-900">Import CSV</h3>
            <input type="file" id="csvFileInput" accept=".csv" class="w-full border border-[#DFD8CC] rounded-xl px-3 py-2 text-sm">
            <div class="flex justify-end gap-2 pt-2">
                <button @click="showImportModal = false" class="px-4 py-2 text-sm font-semibold text-stone-600 hover:text-stone-800 cursor-pointer">Cancel</button>
                <button @click="uploadCSV()" class="px-5 py-2 bg-[#E66A55] text-white rounded-full text-sm font-semibold shadow-xs cursor-pointer">Upload</button>
            </div>
        </div>
    </div>

    <!-- Fullscreen Lightbox Zoom Modal -->
    <div x-show="lightboxImage" 
         @keydown.escape.window="lightboxImage = null"
         @click="lightboxImage = null"
         class="fixed inset-0 bg-black/80 backdrop-blur-xs flex items-center justify-center p-4 z-50 cursor-pointer" 
         style="display: none;">
        <div class="relative max-w-xl max-h-[85vh] p-2 bg-white rounded-2xl shadow-2xl" @click.stop>
            <button @click="lightboxImage = null" class="absolute top-4 right-4 bg-black/60 hover:bg-black/80 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm font-bold shadow-md cursor-pointer">✕</button>
            <img :src="lightboxImage" class="rounded-xl max-h-[75vh] w-auto mx-auto object-contain">
        </div>
    </div>

    <!-- Floating Scroll to Top Button (Positioned comfortably above mobile capsule) -->
    <div x-data="{ showTopBtn: false }" 
         @scroll.window="showTopBtn = (window.pageYOffset > 300)" 
         class="fixed bottom-24 right-4 sm:bottom-6 sm:right-6 z-40">
        <button type="button"
                x-show="showTopBtn"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-3"
                @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="w-11 h-11 rounded-full bg-[#1C1917] hover:bg-[#2E2824] text-white flex items-center justify-center shadow-lg border border-[#3E342F] cursor-pointer transition focus:outline-none"
                title="Scroll to top"
                style="display: none;">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
            </svg>
        </button>
    </div>

    <script>
        function giftApp() {
            return {
                selectedYear: 2026,
                activeView: 'standard', 
                showBirthdays: window.innerWidth >= 1024,
                lightboxImage: null,
                people: [],
                events: [],
                stash: [],
                existingGroups: [],
                selectedGroups: ['General'],
                search: '',
                searchFocused: false,
                keyboardOffset: 0,

                init() {
                    if (window.visualViewport) {
                        const updateKeyboardOffset = () => {
                            const vv = window.visualViewport;
                            const offset = Math.max(0, window.innerHeight - vv.height - vv.offsetTop);
                            this.keyboardOffset = offset > 50 ? Math.round(offset) : 0;
                        };
                        window.visualViewport.addEventListener('resize', updateKeyboardOffset);
                        window.visualViewport.addEventListener('scroll', updateKeyboardOffset);
                    }
                },
                filters: {
                    groups: '',
                    relationships: '',
                    status: ''
                },
                showEventModal: false,
                showPersonModal: false,
                showGiftModal: false,
                showImportModal: false,
                showMergeModal: false,

                // Merge tool states
                mergeMode: 'groups',
                mergeSourceGroup: '',
                mergeTargetGroup: '',
                mergeSourcePerson: '',
                mergeTargetPerson: '',

                // Searchable Recipient states
                recipientSearchQuery: '',
                recipientDropdownOpen: false,

                newEvent: { title: '', event_date: '', event_year: 2026 },
                currentPerson: { id: null, full_name: '', relationship: 'Friend', birthdate: '', is_abroad: false, notes: '' },
                currentGift: { 
                    id: null, 
                    item_name: '', 
                    person_id: '', 
                    event_id: '', 
                    status: 'Idea', 
                    price: '', 
                    storage_location: '', 
                    year_given: 2026,
                    image_path: null,
                    image_file: null,
                    image_preview: null,
                    image_name: '',
                    remove_image: false
                },

                getImageUrl(path) {
                    if (!path) return '';
                    if (path.startsWith('uploads/')) return path;
                    return 'uploads/' + path;
                },

                scrollToCards() {
                    const el = document.getElementById('main-content');
                    if (el) el.scrollIntoView({ behavior: 'smooth' });
                },

                getPersonMatchScore(person, query) {
                    if (!person || !person.full_name) return 0;
                    const name = person.full_name.toLowerCase().trim();
                    const q = (query || '').toLowerCase().trim();
                    if (!q) return 0;

                    // 1. Exact full name match
                    if (name === q) return 1000;

                    // 2. Full name starts with query
                    if (name.startsWith(q)) return 850;

                    // 3. Word-level matches (e.g. "Mr. Ric", "Aunt Lu")
                    const words = name.split(/[\s,.\-_/]+/).filter(Boolean);
                    if (words.some(w => w === q)) return 800; // Exact word match
                    if (words.some(w => w.startsWith(q))) return 700; // Word starts with query

                    // 4. Substring anywhere in full name
                    if (name.includes(q)) return 400;

                    return 0;
                },

                getGiftMatchScore(gift, query) {
                    if (!gift || !gift.item_name) return 0;
                    const item = gift.item_name.toLowerCase().trim();
                    const q = (query || '').toLowerCase().trim();
                    if (!q) return 0;

                    if (item === q) return 250;
                    if (item.startsWith(q)) return 200;
                    const words = item.split(/[\s,.\-_/]+/).filter(Boolean);
                    if (words.some(w => w === q)) return 180;
                    if (words.some(w => w.startsWith(q))) return 150;
                    if (item.includes(q)) return 120;
                    if (gift.storage_location && gift.storage_location.toLowerCase().trim().includes(q)) return 90;

                    return 0;
                },

                getPersonTotalScore(person, query) {
                    const q = (query || '').toLowerCase().trim();
                    if (!q) return 0;

                    // Name matches always prioritized over any gifts/notes
                    const nameScore = this.getPersonMatchScore(person, q);
                    if (nameScore > 0) return nameScore;

                    // Check gifts
                    let bestGiftScore = 0;
                    if (person.gifts && person.gifts.length > 0) {
                        for (const g of person.gifts) {
                            const gs = this.getGiftMatchScore(g, q);
                            if (gs > bestGiftScore) bestGiftScore = gs;
                        }
                    }
                    if (bestGiftScore > 0) return bestGiftScore;

                    // Notes / relationship / group
                    if (person.notes && person.notes.toLowerCase().includes(q)) return 80;
                    if (person.relationship && person.relationship.toLowerCase().includes(q)) return 60;
                    if (person.group_names && person.group_names.toLowerCase().includes(q)) return 50;

                    return 0;
                },

                clearSearch() {
                    this.search = '';
                    this.searchFocused = false;
                },

                onSearchInput() {
                    this.searchFocused = true;
                    if (this.search.trim().length > 0) {
                        this.filters = { groups: '', relationships: '', status: '' };
                    }
                },

                onFilterChange() {
                    if (this.search.trim().length > 0) {
                        this.search = '';
                        this.searchFocused = false;
                    }
                },

                get searchSuggestions() {
                    if (!this.search || this.search.trim().length === 0) return [];
                    const q = this.search.toLowerCase().trim();
                    const peopleSuggestions = [];
                    const giftSuggestions = [];

                    this.people.forEach(p => {
                        const nameScore = this.getPersonMatchScore(p, q);
                        if (nameScore > 0) {
                            peopleSuggestions.push({
                                id: p.id,
                                type: 'Person',
                                title: p.full_name,
                                subtitle: p.relationship || 'Friend',
                                person: p,
                                score: nameScore
                            });
                        }

                        if (p.gifts) {
                            p.gifts.forEach(g => {
                                const giftScore = this.getGiftMatchScore(g, q);
                                if (giftScore > 0) {
                                    giftSuggestions.push({
                                        id: g.id,
                                        type: 'Gift',
                                        title: g.item_name,
                                        subtitle: `For ${p.full_name} (${g.status})`,
                                        person: p,
                                        gift: g,
                                        score: giftScore
                                    });
                                }
                            });
                        }
                    });

                    if (this.stash) {
                        this.stash.forEach(g => {
                            const stashScore = this.getGiftMatchScore(g, q);
                            if (stashScore > 0) {
                                giftSuggestions.push({
                                    id: g.id,
                                    type: 'Stash Gift',
                                    title: g.item_name,
                                    subtitle: `Unassigned Stash (${g.status})`,
                                    gift: g,
                                    score: stashScore
                                });
                            }
                        });
                    }

                    // Sort people by score desc, shorter title first, then alphabetical
                    peopleSuggestions.sort((a, b) => {
                        if (b.score !== a.score) return b.score - a.score;
                        if (a.title.length !== b.title.length) return a.title.length - b.title.length;
                        return a.title.localeCompare(b.title);
                    });

                    // Sort gifts by score desc, shorter title first, then alphabetical
                    giftSuggestions.sort((a, b) => {
                        if (b.score !== a.score) return b.score - a.score;
                        if (a.title.length !== b.title.length) return a.title.length - b.title.length;
                        return a.title.localeCompare(b.title);
                    });

                    // Names prioritized: all matching people first, then gifts
                    const results = [...peopleSuggestions, ...giftSuggestions];
                    return results.slice(0, 10);
                },

                selectSuggestion(item) {
                    this.resetFilters();
                    this.search = item.title;
                    this.searchFocused = false;
                    this.scrollToCards();
                },

                get filteredRecipientOptions() {
                    const q = (this.recipientSearchQuery || '').toLowerCase().trim();
                    if (!q) return this.people;
                    return this.people.filter(p => p.full_name && p.full_name.toLowerCase().includes(q));
                },

                selectRecipient(id, name) {
                    this.currentGift.person_id = id || '';
                    this.recipientSearchQuery = name || '';
                    this.recipientDropdownOpen = false;
                },

                get currentSeasonBackground() {
                    const month = new Date().getMonth();
                    if (month >= 2 && month <= 4) return 'bg-season-spring';
                    if (month >= 5 && month <= 7) return 'bg-season-summer';
                    if (month >= 8 && month <= 10) return 'bg-season-autumn';
                    return 'bg-season-winter';
                },

                get currentSeasonName() {
                    const month = new Date().getMonth();
                    if (month >= 2 && month <= 4) return 'Spring';
                    if (month >= 5 && month <= 7) return 'Summer';
                    if (month >= 8 && month <= 10) return 'Autumn';
                    return 'Winter';
                },

                get treeGrowthEmoji() {
                    const days = this.daysUntilChristmas;
                    if (days > 330) return '🌱';
                    if (days > 240) return '🌿';
                    if (days > 150) return '🌲';
                    if (days > 60) return '🎄';
                    if (days > 25) return '🎁🎄';
                    return '⭐🎄🎁';
                },

                getAvatarColorClass(key) {
                    const colors = ['bg-[#E66A55]', 'bg-[#6B5187]', 'bg-[#5FA593]', 'bg-[#7C5991]', 'bg-[#3D7489]', 'bg-[#D97706]'];
                    const num = typeof key === 'number' ? key : (key && key.charCodeAt ? key.charCodeAt(0) : 0);
                    return colors[num % colors.length];
                },

                getStatusPillClass(status) {
                    if (status === 'Idea') return 'status-pill-idea';
                    if (status === 'Purchased') return 'status-pill-purchased';
                    if (status === 'Wrapped') return 'status-pill-wrapped';
                    if (status === 'Given') return 'status-pill-given';
                    return 'bg-stone-100 text-stone-700';
                },

                getGiftEventStyle(gift) {
                    const title = (gift.event_title || '').toLowerCase();
                    if (title.includes('birthday')) {
                        return 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100';
                    }
                    if (title.includes('christmas')) {
                        return 'bg-emerald-50 text-emerald-950 border-emerald-300 hover:bg-emerald-100';
                    }
                    if (title.includes('mother') || title.includes('father') || title.includes('anniversary')) {
                        return 'bg-rose-50 text-rose-950 border-rose-300 hover:bg-rose-100';
                    }
                    return 'bg-stone-100 text-stone-800 border-stone-200 hover:bg-stone-200';
                },

                getGiftEventIcon(gift) {
                    const title = (gift.event_title || '').toLowerCase();
                    if (title.includes('birthday')) return '🎂';
                    if (title.includes('christmas')) return '🎄';
                    if (title.includes('mother') || title.includes('father') || title.includes('anniversary')) return '💖';
                    return '🎁';
                },

                get daysUntilChristmas() {
                    const today = new Date();
                    const targetYear = this.selectedYear || today.getFullYear();
                    const xDate = new Date(targetYear, 11, 25);
                    const diffTime = xDate - today;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    return diffDays > 0 ? diffDays : 0;
                },

                get christmasStats() {
                    let assigned = 0;
                    let sorted = 0;
                    const christmasEventIds = this.events
                        .filter(e => e.title && e.title.toLowerCase().includes('christmas'))
                        .map(e => e.id);

                    this.people.forEach(p => {
                        if (p.gifts) {
                            p.gifts.forEach(g => {
                                const isChristmasGift = (!g.event_id && christmasEventIds.length === 0) || 
                                                        (g.event_id && christmasEventIds.includes(Number(g.event_id))) ||
                                                        (g.event_title && g.event_title.toLowerCase().includes('christmas'));

                                if (isChristmasGift) {
                                    assigned++;
                                    if (g.status === 'Purchased' || g.status === 'Wrapped' || g.status === 'Given') {
                                        sorted++;
                                    }
                                }
                            });
                        }
                    });

                    const totalTarget = assigned > 0 ? assigned : this.people.length;
                    const percent = totalTarget > 0 ? Math.round((sorted / totalTarget) * 100) : 0;
                    return { assigned, sorted, percent, totalTarget };
                },

                get upcomingBirthdays() {
                    const today = new Date();
                    today.setHours(0, 0, 0, 0);
                    const results = [];

                    this.people.forEach(p => {
                        if (!p.birthdate) return;
                        const bParts = p.birthdate.split('-');
                        if (bParts.length < 3) return;

                        const bMonth = parseInt(bParts[1], 10) - 1;
                        const bDay = parseInt(bParts[2], 10);
                        const bYear = parseInt(bParts[0], 10);

                        let nextBday = new Date(today.getFullYear(), bMonth, bDay);
                        if (nextBday < today) {
                            nextBday = new Date(today.getFullYear() + 1, bMonth, bDay);
                        }

                        const diffDays = Math.ceil((nextBday - today) / (1000 * 60 * 60 * 24));

                        if (diffDays >= 0 && diffDays <= 92) {
                            const turningAge = bYear > 1900 ? nextBday.getFullYear() - bYear : null;
                            const formattedDate = nextBday.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });

                            const hasGift = p.gifts && p.gifts.some(g => {
                                const evt = (g.event_title || '').toLowerCase();
                                return evt.includes('birthday') || (!g.event_id && g.category === 'Birthday');
                            });

                            results.push({
                                person: p,
                                daysUntil: diffDays,
                                formattedDate,
                                turningAge,
                                hasGift
                            });
                        }
                    });

                    return results.sort((a, b) => a.daysUntil - b.daysUntil);
                },

                birthdayIndex: 0,
                birthdayViewMode: 'deck',
                isDraggingBirthday: false,
                birthdayDragStartX: 0,
                birthdayDragScrollLeft: 0,
                birthdayDragMoved: false,

                onBirthdayScroll(e) {
                    const el = e.target;
                    if (!el || !el.clientWidth || this.upcomingBirthdays.length === 0) return;
                    const gap = 12; // matches gap-3
                    const step = el.clientWidth + gap;
                    const idx = Math.round(el.scrollLeft / step);
                    const clamped = Math.max(0, Math.min(this.upcomingBirthdays.length - 1, idx));
                    if (this.birthdayIndex !== clamped) {
                        this.birthdayIndex = clamped;
                    }
                },

                scrollToBirthday(idx, smooth = true) {
                    if (!this.upcomingBirthdays || this.upcomingBirthdays.length === 0) return;
                    const clamped = Math.max(0, Math.min(this.upcomingBirthdays.length - 1, idx));
                    this.birthdayIndex = clamped;
                    const el = this.$refs.birthdayTrack;
                    if (!el) return;
                    const gap = 12; // matches gap-3
                    el.scrollTo({
                        left: clamped * (el.clientWidth + gap),
                        behavior: smooth ? 'smooth' : 'auto'
                    });
                },

                startBirthdayDrag(e) {
                    if (e.button !== 0) return; // primary mouse button only
                    const el = this.$refs.birthdayTrack;
                    if (!el) return;
                    this.isDraggingBirthday = true;
                    this.birthdayDragMoved = false;
                    this.birthdayDragStartX = e.pageX;
                    this.birthdayDragScrollLeft = el.scrollLeft;
                    el.style.scrollSnapType = 'none';
                    el.style.scrollBehavior = 'auto';
                },

                onBirthdayDrag(e) {
                    if (!this.isDraggingBirthday) return;
                    const el = this.$refs.birthdayTrack;
                    if (!el) return;
                    const dx = e.pageX - this.birthdayDragStartX;
                    if (Math.abs(dx) > 5) {
                        this.birthdayDragMoved = true;
                    }
                    el.scrollLeft = this.birthdayDragScrollLeft - dx;
                },

                endBirthdayDrag() {
                    if (!this.isDraggingBirthday) return;
                    const el = this.$refs.birthdayTrack;
                    this.isDraggingBirthday = false;
                    if (el) {
                        el.style.scrollSnapType = '';
                        el.style.scrollBehavior = '';
                        if (this.birthdayDragMoved) {
                            const gap = 12;
                            const step = el.clientWidth + gap;
                            const nearest = Math.round(el.scrollLeft / step);
                            this.scrollToBirthday(nearest, true);
                        }
                    }
                },

                get availableRelationships() {
                    return ['Partner', 'Spouse', 'Family', 'Mother', 'Father', 'Child', 'Sibling', 'Friend', 'Coworker'];
                },

                get hasActiveFilters() {
                    return !!(this.filters.groups || this.filters.relationships || this.filters.status);
                },

                resetFilters() {
                    this.filters = { groups: '', relationships: '', status: '' };
                },

                calculateTotalSpent(person) {
                    if (!person.gifts) return 0;
                    return person.gifts.reduce((sum, g) => sum + (parseFloat(g.price) || 0), 0).toFixed(0);
                },

                formatDate(dateStr) {
                    if (!dateStr) return '';
                    const d = new Date(dateStr);
                    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                },

                get filteredPeople() {
                    const hasSearch = !!(this.search && this.search.trim().length > 0);
                    const hasFilters = !!(this.filters.groups || this.filters.relationships || this.filters.status);

                    if (hasSearch) {
                        // Searching with search bar ignores filters
                        const q = this.search.toLowerCase().trim();
                        const scored = [];

                        this.people.forEach(p => {
                            const score = this.getPersonTotalScore(p, q);
                            if (score > 0) {
                                scored.push({ person: p, score: score });
                            }
                        });

                        // Prioritize names first, exact matches, then shorter names, then alphabetical
                        scored.sort((a, b) => {
                            if (b.score !== a.score) return b.score - a.score;
                            const aName = (a.person.full_name || '');
                            const bName = (b.person.full_name || '');
                            if (aName.length !== bName.length) return aName.length - bName.length;
                            return aName.localeCompare(bName);
                        });

                        return scored.map(item => item.person);
                    }

                    if (hasFilters) {
                        // Filtering with filters ignores search
                        return this.people.filter(p => {
                            if (this.filters.groups) {
                                const pGroups = p.group_names ? p.group_names.split(',').map(s => s.trim()) : ['General'];
                                if (!pGroups.includes(this.filters.groups)) return false;
                            }

                            if (this.filters.relationships) {
                                if ((p.relationship || 'Friend') !== this.filters.relationships) return false;
                            }

                            if (this.filters.status) {
                                if (this.filters.status === 'unassigned') return false;
                                if (this.filters.status === 'no_gifts') {
                                    if (p.gifts && p.gifts.length > 0) return false;
                                } else {
                                    if (!p.gifts || !p.gifts.some(g => g.status === this.filters.status)) return false;
                                }
                            }

                            return true;
                        });
                    }

                    return this.people;
                },

                get filteredStash() {
                    if (!this.search || !this.search.trim()) return this.stash || [];
                    const q = this.search.toLowerCase().trim();
                    const scored = [];
                    (this.stash || []).forEach(g => {
                        const score = this.getGiftMatchScore(g, q);
                        if (score > 0) {
                            scored.push({ gift: g, score: score });
                        }
                    });
                    scored.sort((a, b) => {
                        if (b.score !== a.score) return b.score - a.score;
                        const aName = a.gift.item_name || '';
                        const bName = b.gift.item_name || '';
                        return aName.localeCompare(bName);
                    });
                    return scored.map(item => item.gift);
                },

                calculateStashTotal() {
                    if (!this.stash) return 0;
                    return this.stash.reduce((sum, g) => sum + (parseFloat(g.price) || 0), 0).toFixed(0);
                },

                get displayGroups() {
                    const groupMap = {};
                    this.filteredPeople.forEach(person => {
                        const groups = person.group_names && person.group_names.trim() !== ''
                            ? person.group_names.split(',').map(s => s.trim())
                            : ['General'];

                        groups.forEach(grp => {
                            if (!groupMap[grp]) groupMap[grp] = [];
                            groupMap[grp].push(person);
                        });
                    });

                    return Object.keys(groupMap).sort().map(name => ({
                        title: name,
                        members: groupMap[name]
                    }));
                },

                getGiftsByStatus(status) {
                    const list = [];
                    const hasSearch = !!(this.search && this.search.trim().length > 0);
                    const q = (this.search || '').toLowerCase().trim();

                    const matchesSearch = (item, recipientName) => {
                        if (!hasSearch) return true;
                        return (item.item_name && item.item_name.toLowerCase().includes(q)) ||
                               (recipientName && recipientName.toLowerCase().includes(q)) ||
                               (item.storage_location && item.storage_location.toLowerCase().includes(q));
                    };

                    if (hasSearch) {
                        // Search ignores filters
                        this.people.forEach(p => {
                            if (p.gifts) {
                                p.gifts.filter(g => g.status === status).forEach(g => {
                                    if (matchesSearch(g, p.full_name)) {
                                        list.push({ ...g, recipient_name: p.full_name });
                                    }
                                });
                            }
                        });

                        if (this.stash) {
                            this.stash.filter(g => g.status === status).forEach(g => {
                                if (matchesSearch(g, 'Unassigned Stash')) {
                                    list.push({ ...g, recipient_name: '📦 Unassigned Stash' });
                                }
                            });
                        }
                        return list;
                    }

                    // Filter mode
                    if (this.filters.status === 'unassigned') {
                        (this.stash || []).filter(g => g.status === status).forEach(g => {
                            list.push({ ...g, recipient_name: '📦 Unassigned Stash' });
                        });
                        return list;
                    }

                    this.people.forEach(p => {
                        if (this.filters.relationships && (p.relationship || 'Friend') !== this.filters.relationships) {
                            return;
                        }
                        if (this.filters.groups) {
                            const pGroups = p.group_names ? p.group_names.split(',').map(s => s.trim()) : ['General'];
                            if (!pGroups.includes(this.filters.groups)) return;
                        }
                        if (p.gifts) {
                            p.gifts.filter(g => g.status === status).forEach(g => {
                                list.push({ ...g, recipient_name: p.full_name });
                            });
                        }
                    });

                    if (!this.filters.status && !this.filters.relationships && !this.filters.groups && this.stash) {
                        this.stash.filter(g => g.status === status).forEach(g => {
                            list.push({ ...g, recipient_name: '📦 Unassigned Stash' });
                        });
                    }

                    return list;
                },

                changeYear(year) {
                    this.selectedYear = year;
                    this.fetchData();
                },

                fetchData() {
                    return fetch(`api.php?action=get_dashboard&year=${this.selectedYear}`)
                        .then(res => res.json())
                        .then(data => {
                            this.people = data.people || [];
                            this.events = data.events || [];
                            this.existingGroups = data.groups || [];
                            this.stash = data.stash || [];
                            return data;
                        });
                },

                openPersonModal(person = null) {
                    if (person) {
                        this.currentPerson = { 
                            id: person.id,
                            full_name: person.full_name,
                            relationship: person.relationship || 'Friend',
                            birthdate: person.birthdate || '',
                            is_abroad: person.is_abroad == 1,
                            notes: person.notes || ''
                        };
                        this.selectedGroups = person.group_names ? person.group_names.split(',').map(s => s.trim()) : ['General'];
                    } else {
                        this.currentPerson = { id: null, full_name: '', relationship: 'Friend', birthdate: '', is_abroad: false, notes: '' };
                        this.selectedGroups = ['General'];
                    }
                    this.showPersonModal = true;
                },

                toggleGroup(name) {
                    if (this.selectedGroups.includes(name)) {
                        this.selectedGroups = this.selectedGroups.filter(g => g !== name);
                    } else {
                        this.selectedGroups.push(name);
                    }
                },

                savePersonAndAddGift() {
                    const personName = (this.currentPerson.full_name || '').trim();
                    if (!personName) {
                        alert('Please enter a name for the person first.');
                        return;
                    }

                    const fd = new FormData();
                    if (this.currentPerson.id) fd.append('id', this.currentPerson.id);
                    fd.append('full_name', personName);
                    fd.append('relationship', this.currentPerson.relationship || 'Friend');
                    fd.append('birthdate', this.currentPerson.birthdate || '');
                    fd.append('is_abroad', this.currentPerson.is_abroad ? '1' : '0');
                    fd.append('notes', this.currentPerson.notes || '');
                    fd.append('groups', JSON.stringify(this.selectedGroups));

                    fetch('api.php?action=save_person', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(() => {
                            this.showPersonModal = false;
                            return this.fetchData();
                        })
                        .then(() => {
                            const target = this.people.find(p => p.full_name.toLowerCase() === personName.toLowerCase());
                            if (target) {
                                this.openGiftModal({ person_id: target.id });
                            } else {
                                this.openGiftModal({ person_id: this.currentPerson.id });
                            }
                        })
                        .catch(err => {
                            console.error('Error saving person: ', err);
                        });
                },

                savePerson() {
                    const personName = (this.currentPerson.full_name || '').trim();
                    if (!personName) {
                        alert('Please enter a name.');
                        return;
                    }

                    const fd = new FormData();
                    if (this.currentPerson.id) fd.append('id', this.currentPerson.id);
                    fd.append('full_name', personName);
                    fd.append('relationship', this.currentPerson.relationship);
                    fd.append('birthdate', this.currentPerson.birthdate || '');
                    fd.append('is_abroad', this.currentPerson.is_abroad ? '1' : '0');
                    fd.append('notes', this.currentPerson.notes || '');
                    fd.append('groups', JSON.stringify(this.selectedGroups));

                    fetch('api.php?action=save_person', { method: 'POST', body: fd })
                        .then(() => {
                            this.showPersonModal = false;
                            this.fetchData();
                        });
                },

                openGiftModal(gift = null) {
                    const targetPersonId = (gift && gift.person_id) ? gift.person_id : null;
                    const recipientPerson = targetPersonId ? this.people.find(p => p.id == targetPersonId) : null;
                    
                    if (recipientPerson) {
                        this.recipientSearchQuery = recipientPerson.full_name;
                    } else if (gift && !gift.person_id) {
                        this.recipientSearchQuery = '📦 -- Unassigned Stash --';
                    } else {
                        this.recipientSearchQuery = '';
                    }
                    this.recipientDropdownOpen = false;

                    let targetEventId = (gift && gift.event_id) ? gift.event_id : '';
                    if (!targetEventId && gift && gift.forBirthday) {
                        const bEvent = this.events.find(e => e.title && e.title.toLowerCase().includes('birthday'));
                        if (bEvent) targetEventId = bEvent.id;
                    }

                    if (gift && gift.id) {
                        this.currentGift = { 
                            id: gift.id,
                            item_name: gift.item_name,
                            person_id: gift.person_id || '',
                            event_id: gift.event_id || '',
                            status: gift.status || 'Idea',
                            price: gift.price || '',
                            storage_location: gift.storage_location || '',
                            year_given: gift.year_given || this.selectedYear,
                            image_path: gift.image_path || null,
                            image_file: null,
                            image_preview: null,
                            image_name: gift.image_path ? 'Current photo' : '',
                            remove_image: false
                        };
                    } else {
                        this.currentGift = { 
                            id: null, 
                            item_name: '', 
                            person_id: targetPersonId || '', 
                            event_id: targetEventId, 
                            status: 'Idea', 
                            price: '', 
                            storage_location: '', 
                            year_given: this.selectedYear,
                            image_path: null,
                            image_file: null,
                            image_preview: null,
                            image_name: '',
                            remove_image: false
                        };
                    }
                    this.showGiftModal = true;
                },

                async compressImage(file, maxDimension = 1000, quality = 0.75) {
                    if (!file || !file.type.startsWith('image/')) return file;
                    return new Promise((resolve) => {
                        const reader = new FileReader();
                        reader.readAsDataURL(file);
                        reader.onload = (e) => {
                            const img = new Image();
                            img.src = e.target.result;
                            img.onload = () => {
                                let width = img.width;
                                let height = img.height;
                                if (width > height) {
                                    if (width > maxDimension) {
                                        height = Math.round((height * maxDimension) / width);
                                        width = maxDimension;
                                    }
                                } else {
                                    if (height > maxDimension) {
                                        width = Math.round((width * maxDimension) / height);
                                        height = maxDimension;
                                    }
                                }
                                const canvas = document.createElement('canvas');
                                canvas.width = width;
                                canvas.height = height;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, 0, 0, width, height);

                                canvas.toBlob((blob) => {
                                    if (!blob) { resolve(file); return; }
                                    const compressedFile = new File(
                                        [blob], 
                                        file.name.replace(/\.[^/.]+$/, "") + ".jpg", 
                                        { type: 'image/jpeg', lastModified: Date.now() }
                                    );
                                    resolve(compressedFile);
                                }, 'image/jpeg', quality);
                            };
                            img.onerror = () => resolve(file);
                        };
                        reader.onerror = () => resolve(file);
                    });
                },

                async handleImageSelection(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.currentGift.image_name = 'Compressing...';
                        const compressed = await this.compressImage(file, 1000, 0.75);
                        this.currentGift.image_file = compressed;
                        const sizeKb = Math.round(compressed.size / 1024);
                        this.currentGift.image_name = `${compressed.name} (~${sizeKb} KB)`;
                        this.currentGift.image_preview = URL.createObjectURL(compressed);
                        this.currentGift.remove_image = false;
                    }
                },

                removeAttachedImage() {
                    this.currentGift.image_file = null;
                    this.currentGift.image_preview = null;
                    this.currentGift.image_path = null;
                    this.currentGift.image_name = '';
                    this.currentGift.remove_image = true;
                    
                    const c1 = document.getElementById('cameraInput');
                    const c2 = document.getElementById('galleryInput');
                    if (c1) c1.value = '';
                    if (c2) c2.value = '';
                },

                openLightbox(imgUrl) {
                    this.lightboxImage = imgUrl;
                },

                saveGift() {
                    if (!this.currentGift.item_name || !this.currentGift.item_name.trim()) return;

                    const fd = new FormData();
                    if (this.currentGift.id) fd.append('id', this.currentGift.id);
                    fd.append('item_name', this.currentGift.item_name.trim());
                    fd.append('person_id', this.currentGift.person_id || '');
                    fd.append('event_id', this.currentGift.event_id || '');
                    fd.append('status', this.currentGift.status || 'Idea');
                    fd.append('price', this.currentGift.price !== '' ? this.currentGift.price : '0');
                    fd.append('storage_location', this.currentGift.storage_location || '');
                    fd.append('year_given', this.currentGift.year_given || this.selectedYear);

                    if (this.currentGift.image_file) fd.append('gift_image', this.currentGift.image_file);
                    if (this.currentGift.remove_image) fd.append('remove_image', '1');

                    fetch('api.php?action=save_gift', { method: 'POST', body: fd })
                        .then(() => {
                            this.showGiftModal = false;
                            this.fetchData();
                        });
                },

                deleteGift(id) {
                    const fd = new FormData();
                    fd.append('id', id);
                    fetch('api.php?action=delete_gift', { method: 'POST', body: fd })
                        .then(() => this.fetchData());
                },

                openEventModal() {
                    this.newEvent = { title: '', event_date: '', event_year: this.selectedYear };
                    this.showEventModal = true;
                },

                saveEvent() {
                    const fd = new FormData();
                    fd.append('title', this.newEvent.title);
                    fd.append('event_date', this.newEvent.event_date);
                    fd.append('event_year', this.newEvent.event_year);

                    fetch('api.php?action=add_event', { method: 'POST', body: fd })
                        .then(() => {
                            this.showEventModal = false;
                            this.fetchData();
                        });
                },

                uploadCSV() {
                    const fileInput = document.getElementById('csvFileInput');
                    if (!fileInput.files.length) return;
                    const fd = new FormData();
                    fd.append('csv_file', fileInput.files[0]);

                    fetch('api.php?action=import_csv', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(() => {
                            this.showImportModal = false;
                            fileInput.value = '';
                            this.fetchData();
                        });
                },

                deletePerson(id, name) {
                    if (!confirm(`Are you sure you want to delete ${name}? Assigned gifts will be moved to the unassigned stash.`)) {
                        return;
                    }
                    const fd = new FormData();
                    fd.append('id', id);

                    fetch('api.php?action=delete_person', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(() => {
                            this.showPersonModal = false;
                            this.fetchData();
                        });
                },

                executeGroupMerge() {
                    if (!this.mergeSourceGroup || !this.mergeTargetGroup) {
                        alert('Please select both a source and target group.');
                        return;
                    }
                    const fd = new FormData();
                    fd.append('source_group_id', this.mergeSourceGroup);
                    fd.append('target_group_id', this.mergeTargetGroup);

                    fetch('api.php?action=merge_groups', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(data => {
                            if (data.error) {
                                alert(data.error);
                                return;
                            }
                            this.showMergeModal = false;
                            this.mergeSourceGroup = '';
                            this.mergeTargetGroup = '';
                            this.fetchData();
                        });
                },

                executePeopleMerge() {
                    if (!this.mergeSourcePerson || !this.mergeTargetPerson) {
                        alert('Please select both a duplicate person and a target person.');
                        return;
                    }
                    const fd = new FormData();
                    fd.append('source_person_id', this.mergeSourcePerson);
                    fd.append('target_person_id', this.mergeTargetPerson);

                    fetch('api.php?action=merge_people', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(data => {
                            if (data.error) {
                                alert(data.error);
                                return;
                            }
                            this.showMergeModal = false;
                            this.mergeSourcePerson = '';
                            this.mergeTargetPerson = '';
                            this.fetchData();
                        });
                }
            };
        }
    </script>
</body>
</html>