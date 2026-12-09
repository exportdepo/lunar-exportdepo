@php
    if (! auth('staff')->check()) {
        return;
    }

    use Filament\Support\Facades\FilamentView;
    use Filament\View\PanelsRenderHook;

    $dashboardUrl = route('filament.lunar.pages.dashboard');
    $ordersUrl = route('filament.lunar.resources.orders.index');
    $productsUrl = route('filament.lunar.resources.products.index');
    $collectionsUrl = route('filament.lunar.resources.collection-groups.index');
    $customersUrl = route('filament.lunar.resources.customers.index');
    $reviewsUrl = route('filament.lunar.resources.product-reviews.index');
    $messagesUrl = route('filament.lunar.resources.contact-messages.index');
    $staffUrl = route('filament.lunar.resources.staff.index');
    $customerCreateUrl = route('filament.lunar.resources.customers.create');
    $storefrontUrl = config('app.url') ?? '/';
    $logoutUrl = filament()->getLogoutUrl();

    $pendingOrdersCount = \Lunar\Models\Order::query()->whereNotNull('placed_at')->where('status', '!=', 'dispatched')->count();
    $pendingReviewsCount = \App\Models\ProductReview::query()->where('is_approved', false)->count();
    $unreadMessagesCount = \App\Models\ContactMessage::query()->where('is_read', false)->count();

    $railItems = [
        ['label' => 'Genel Bakış', 'href' => $dashboardUrl, 'path' => parse_url($dashboardUrl, PHP_URL_PATH), 'exact' => true, 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['label' => 'Siparişler', 'badge' => $pendingOrdersCount, 'href' => $ordersUrl, 'path' => parse_url($ordersUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
        ['label' => 'Ürünler', 'href' => $productsUrl, 'path' => parse_url($productsUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['label' => 'Koleksiyonlar', 'href' => $collectionsUrl, 'path' => parse_url($collectionsUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
        ['label' => 'Müşteriler', 'href' => $customersUrl, 'path' => parse_url($customersUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        ['label' => 'Yorumlar', 'badge' => $pendingReviewsCount, 'href' => $reviewsUrl, 'path' => parse_url($reviewsUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976-2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
        ['label' => 'Mesajlar', 'badge' => $unreadMessagesCount, 'href' => $messagesUrl, 'path' => parse_url($messagesUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ['label' => 'Personel', 'href' => $staffUrl, 'path' => parse_url($staffUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
    ];

    $tabs = array_slice($railItems, 0, 3);
    $tabs[] = $railItems[4];

    $quickActions = [
        ['label' => 'Yeni Ürün', 'href' => $productsUrl, 'icon' => 'M12 4v16m8-8H4'],
        ['label' => 'Yeni Müşteri', 'href' => $customerCreateUrl, 'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'],
        ['label' => 'Ürün Yorumları', 'href' => $reviewsUrl, 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
    ];

    $user = filament()->auth()->user();
    $userName = filament()->getUserName($user);
    $userEmail = $user->email ?? '';
    $userInitials = collect(explode(' ', $userName))->map(fn ($n) => mb_substr($n, 0, 1))->implode('');
    $userAvatarUrl = filament()->getUserAvatarUrl($user);

    $brandLogo = filament()->getBrandLogo();
    $brandName = filament()->getBrandName();

    $isActive = fn (string $path, bool $exact): bool => $exact
        ? request()->path() === ltrim($path, '/')
        : str_starts_with(request()->path(), ltrim($path, '/'));
@endphp

<div
    x-data="{
        collapsed: false,
        userMenuOpen: false,
        open: false,
        currentPath: window.location.pathname,
        isDark: false,
        searchQuery: '',
        filteredItems() {
            if (!this.searchQuery) return this.railItems;
            const q = this.searchQuery.toLowerCase();
            return this.railItems.filter(item =>
                item.label.toLowerCase().includes(q)
            );
        },
        isActive(path, exact) {
            return exact ? this.currentPath === path : this.currentPath.startsWith(path);
        },
        init() {
            this.currentPath = window.location.pathname;
            const saved = localStorage.getItem('exportdepo_sidebar_collapsed');
            if (saved !== null) {
                this.collapsed = JSON.parse(saved);
            }
            const theme = localStorage.getItem('theme') || '{{ filament()->getDefaultThemeMode()->value }}';
            this.isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', this.isDark);
            this.applyBodyClass();
        },
        toggleCollapsed() {
            this.collapsed = !this.collapsed;
            localStorage.setItem('exportdepo_sidebar_collapsed', JSON.stringify(this.collapsed));
            this.applyBodyClass();
        },
        applyBodyClass() {
            document.body.classList.toggle('ed-sidebar-collapsed', this.collapsed);
        },
        handleKeydown(e) {
            if (e.key === '[' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) && !e.target.isContentEditable) {
                e.preventDefault();
                this.toggleCollapsed();
            }
        },
        openGlobalSearch() {
            this.collapsed = false;
            this.applyBodyClass();
            this.$nextTick(() => {
                const input = document.querySelector('.fi-global-search-field input');
                if (input) input.focus();
            });
        },
        openGlobalSearchResult() {
            this.collapsed = false;
            this.applyBodyClass();
            this.$nextTick(() => {
                const input = document.querySelector('.fi-global-search-field input');
                if (input) input.focus();
            });
        },
        toggleTheme() {
            this.isDark = !this.isDark;
            localStorage.setItem('theme', this.isDark ? 'dark' : 'light');
            this.$dispatch('theme-changed', this.isDark ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', this.isDark);
        }
    }"
    x-init="init(); document.addEventListener('keydown', this.handleKeydown); $watch('collapsed', () => this.applyBodyClass())"
    @theme-changed.window="isDark = $event.detail === 'dark' || ($event.detail === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches); document.documentElement.classList.toggle('dark', isDark)"
    @keydown.escape.window="userMenuOpen = false; open = false"
    x-on:livewire:navigated.window="currentPath = window.location.pathname; open = false; userMenuOpen = false"
    id="spatial-dock-root"
>

    {{-- Single Liquid Glass Sidebar (Expands/Collapses In-Place) --}}
    <aside
        aria-label="Sol uygulama rayı"
        class="fixed left-3 top-1/2 -translate-y-1/2 z-40 rounded-3xl flex flex-col transition-all duration-300 ease-out overflow-visible lg:flex hidden"
        x-bind:class="[
            collapsed ? 'w-[4.5rem] px-0 py-3 items-center' : 'w-64 p-3',
            'liquid-glass-sidebar'
        ]"
        @keydown.escape="userMenuOpen = false"
    >
        {{-- Sidebar Background (Liquid Glass) --}}
        <div class="absolute inset-0 rounded-3xl liquid-glass-sidebar-bg" aria-hidden="true"></div>

        {{-- Collapse/Expand Toggle Button (First Element, Top Right) --}}
        <button
            type="button"
            @click="toggleCollapsed()"
            @keydown.space.prevent="toggleCollapsed()"
            @keydown.enter.prevent="toggleCollapsed()"
            :aria-expanded="!collapsed"
            :aria-label="collapsed ? 'Kenar çubuğunu genişlet [)' : 'Kenar çubuğunu daralt [)'"
            class="absolute -right-3.5 top-5 z-50 w-7 h-7 rounded-full flex items-center justify-center backdrop-blur-md border border-white/20 shadow-md transition-all duration-200 hover:bg-white/10 dark:hover:bg-white/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
            x-data="{ showTooltip: false }"
            @mouseenter="showTooltip = true"
            @mouseleave="showTooltip = false"
            aria-controls="spatial-dock-root"
        >
            <span
                x-show="showTooltip && !collapsed"
                class="absolute right-full mr-2 whitespace-nowrap rounded px-2 py-1 text-xs bg-slate-900 text-white opacity-0 transition-opacity duration-150"
            >Close [</span>
            <span
                x-show="showTooltip && collapsed"
                class="absolute right-full mr-2 whitespace-nowrap rounded px-2 py-1 text-xs bg-slate-900 text-white opacity-0 transition-opacity duration-150"
            >Open [</span>
            <svg class="h-3.5 w-3.5 motion-fast" :class="collapsed ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
        </button>

        {{-- Content Wrapper --}}
        <div class="relative flex flex-col p-3 pb-4 min-w-0">

            {{-- ===== TOP: LOGO + BRAND ===== --}}
            <div
                x-show="!collapsed"
                x-transition:enter="transition-all duration-200 ease-out"
                x-transition:enter-start="opacity-0 translate-y-2 w-0"
                x-transition:enter-end="opacity-100 translate-y-0 w-full"
                x-transition:leave="transition-all duration-150 ease-in"
                x-transition:leave-start="opacity-100 translate-y-0 w-full"
                x-transition:leave-end="opacity-0 translate-y-2 w-0"
                class="flex items-center gap-3 px-2 py-3 border-b border-white/10 dark:border-white/5 overflow-hidden relative"
            >
                <div class="relative flex-shrink-0 w-10 h-10 rounded-xl liquid-glass-card flex items-center justify-center overflow-hidden flex-shrink-0 p-1.5">
                    @php
                        $logoPath = 'images/exportdepo-logo.png';
                        $useCustomLogo = file_exists(public_path($logoPath));
                    @endphp
                    @if ($useCustomLogo)
                        <img src="{{ asset($logoPath) }}" alt="ExportDepo" class="w-7 h-7 object-contain" loading="lazy" />
                    @elseif ($brandLogo)
                        <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-8 w-auto max-w-[150px] object-contain" loading="lazy" />
                    @else
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 flex items-center justify-center shadow-md">
                            <span class="text-white font-bold text-lg">ED</span>
                        </div>
                    @endif
                </div>
                <div class="min-w-0 flex-1 overflow-hidden">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $brandName }}</p>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate">Panel</p>
                </div>
            </div>

            {{-- Collapsed Logo Only --}}
            <div
                x-show="collapsed"
                x-transition:enter="transition-opacity duration-200 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-150 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="flex flex-col items-center py-3 border-b border-white/10 dark:border-white/5 relative"
            >
                <div class="relative w-10 h-10 rounded-full liquid-glass-card flex items-center justify-center overflow-hidden mb-2 p-1.5">
                    @if ($useCustomLogo)
                        <img src="{{ asset($logoPath) }}" alt="ExportDepo" class="w-7 h-7 object-contain" loading="lazy" />
                    @elseif ($brandLogo)
                        <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="w-7 h-7 object-contain" loading="lazy" />
                    @else
                        <div class="w-7 h-7 rounded-full bg-gradient-to-br from-indigo-500 to-sky-500 flex items-center justify-center">
                            <span class="text-white font-bold text-sm">ED</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ===== SEARCH BOX ===== --}}
            {{-- Collapsed: Magnifier Button --}}
            <div
                x-show="collapsed"
                x-transition:enter="transition-opacity duration-200 ease-out delay-50"
                x-transition:leave="transition-opacity duration-150 ease-in"
                class="px-0 py-2"
            >
                <button
                    type="button"
                    @click="openGlobalSearch()"
                    @keydown.space.prevent="openGlobalSearch()"
                    @keydown.enter.prevent="openGlobalSearch()"
                    class="w-10 h-10 mx-auto rounded-full liquid-glass-card flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/50 dark:hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    aria-label="Küresel arama (Ctrl+K)"
                    title="Panelde ara... (Ctrl+K)"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>
            </div>

            {{-- Expanded: Full Search Input --}}
            <div
                x-show="!collapsed"
                x-transition:enter="transition-all duration-200 ease-out delay-50"
                x-transition:enter-start="opacity-0 translate-y-2 max-h-0"
                x-transition:enter-end="opacity-100 translate-y-0 max-h-24"
                x-transition:leave="transition-all duration-150 ease-in"
                x-transition:leave-start="opacity-100 translate-y-0 max-h-24"
                x-transition:leave-end="opacity-0 translate-y-2 max-h-0"
                class="px-2 py-2"
            >
                <div class="relative flex items-center gap-2 w-full focus-within:ring-2 focus-within:ring-amber-400/60 rounded-xl liquid-glass-card p-2 transition-shadow duration-200">
                    <svg class="h-5 w-5 text-slate-400 dark:text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="search"
                        x-model="searchQuery"
                        @keydown.enter="openGlobalSearchResult()"
                        placeholder="Panelde ara..."
                        class="min-w-0 flex-1 w-full bg-transparent text-[13px] text-slate-900 dark:text-white placeholder-slate-500 dark:placeholder-slate-400 outline-none"
                    />
                    <template x-if="searchQuery.length > 0">
                        <button @click="searchQuery = ''" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300" aria-label="Temizle">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </template>
                    <template x-if="searchQuery.length === 0">
                        <kbd class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 rounded bg-white/50 dark:bg-white/10 px-1.5 py-0.5 text-[10px] font-mono font-medium text-slate-500 dark:text-slate-400 border border-white/10 dark:border-white/5">
                            <span class="text-[10px] font-mono font-medium">Ctrl K</span>
                        </kbd>
                    </template>
                </div>
            </div>

            {{-- ===== NAVIGATION ===== --}}
            <nav class="py-2 space-y-1.5" aria-label="Ana gezinme">
                @foreach ($railItems as $item)
                    <a href="{{ $item['href'] }}"
                       wire:navigate
                       :aria-current="isActive('{{ $item['path'] }}', {{ $item['exact'] ? 'true' : 'false' }}) ? 'page' : false"
                       class="group relative flex flex-row flex-nowrap items-center transition-all duration-200
                              hover:bg-white/15 dark:hover:bg-white/10
                              hover:shadow-[inset_0_1px_0_rgba(255,255,255,0.22)]
                              active:scale-[0.97]
                              {{ $isActive($item['path'], $item['exact'])
                                  ? 'bg-white/25 dark:bg-white/15 border border-white/30 shadow-[inset_0_1px_0_rgba(255,255,255,0.35),0_4px_16px_rgba(0,0,0,0.18)] text-slate-900 dark:text-white font-semibold'
                                  : 'text-slate-700 dark:text-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 dark:focus-visible:ring-offset-slate-900' }}"
                       :class="collapsed
                           ? (isActive('{{ $item['path'] }}', {{ $item['exact'] ? 'true' : 'false' }})
                               ? 'w-10 h-10 mx-auto justify-center p-0 rounded-full backdrop-blur-xl bg-indigo-500/20 dark:bg-indigo-500/30 border border-indigo-400/50 dark:border-indigo-400/45 shadow-[0_6px_20px_-4px_rgba(99,102,241,0.38),inset_0_1px_0_rgba(255,255,255,0.7)] dark:shadow-[0_6px_22px_-4px_rgba(99,102,241,0.52),inset_0_1px_0_rgba(255,255,255,0.28)]'
                               : 'w-10 h-10 mx-auto justify-center p-0 rounded-full liquid-glass-card')
                           : 'w-full px-3 py-2 justify-start gap-3 rounded-xl'"
                       title="{{ $item['label'] }}"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <svg :class="isActive('{{ $item['path'] }}', {{ $item['exact'] ? 'true' : 'false' }}) ? 'text-indigo-600 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            @if (($item['badge'] ?? 0) > 0)
                                <span class="absolute -top-1 -right-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[10px] font-bold leading-none tabular-nums text-white shadow-sm ring-2 ring-slate-900/70 dark:ring-slate-100/70">
                                    {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                </span>
                            @endif
                        </span>

                        {{-- Label (visible when expanded) --}}
                        <span
                            x-show="!collapsed"
                            x-transition:enter="transition-all duration-200 ease-out"
                            x-transition:enter-start="opacity-0 w-0"
                            x-transition:enter-end="opacity-100 w-full"
                            x-transition:leave="transition-all duration-150 ease-in"
                            x-transition:leave-start="opacity-100 w-full"
                            x-transition:leave-end="opacity-0 w-0"
                            class="flex-1 text-left text-sm font-medium truncate overflow-hidden whitespace-nowrap"
                        >
                            {{ $item['label'] }}
                        </span>

                        {{-- Collapsed Tooltip --}}
                        <span
                            x-show="collapsed"
                            x-transition:enter="transition-all duration-150 ease-out"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition-all duration-100 ease-in"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute left-full ml-3 top-1/2 -translate-y-1/2 whitespace-nowrap rounded-lg bg-slate-900/90 text-white text-xs font-medium px-2.5 py-1 shadow-lg pointer-events-none opacity-0 group-hover:opacity-100"
                        >
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endforeach
            </nav>

            {{-- ===== BOTTOM: THEME TOGGLE & USER MENU ===== --}}
            <div class="py-2 border-t border-white/10 dark:border-white/5 space-y-2">

                {{-- Theme Toggle: Single Switch with justify-between --}}
                <div class="px-2">
                    {{-- Expanded: Pill Switch with justify-between --}}
                    <div
                        x-show="!collapsed"
                        x-transition:enter="transition-all duration-200 ease-out"
                        x-transition:enter-start="opacity-0 w-0"
                        x-transition:enter-end="opacity-100 w-full"
                        x-transition:leave="transition-all duration-150 ease-in"
                        x-transition:leave-start="opacity-100 w-full"
                        x-transition:leave-end="opacity-0 w-0"
                        class="liquid-glass-card rounded-xl p-1 overflow-hidden"
                    >
                        <div class="w-full flex items-center justify-between px-3 py-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center" :class="isDark ? 'bg-amber-500/20' : 'bg-slate-400/20'">
                                    <svg x-show="isDark" class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" /></svg>
                                    <svg x-show="!isDark" class="h-4 w-4 text-slate-600 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                </span>
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap">Koyu Mod</span>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="isDark.toString()"
                                @click="toggleTheme()"
                                class="relative w-10 h-5 rounded-full transition-colors duration-200 shrink-0"
                                :class="isDark ? 'bg-indigo-500/80' : 'bg-slate-400/50'"
                                aria-label="Koyu mod"
                            >
                                <span
                                    x-show="isDark"
                                    x-transition:enter="transition-transform duration-200 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    x-transition:enter-start="transform translate-x-0.5"
                                    x-transition:enter-end="transform translate-x-5"
                                    x-transition:leave="transition-transform duration-200 ease-in"
                                    x-transition:leave-start="transform translate-x-5"
                                    x-transition:leave-end="transform translate-x-0.5"
                                    class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200"
                                ></span>
                                <span
                                    x-show="!isDark"
                                    x-transition:enter="transition-transform duration-200 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    x-transition:enter-start="transform translate-x-5"
                                    x-transition:enter-end="transform translate-x-0.5"
                                    x-transition:leave="transition-transform duration-200 ease-in"
                                    x-transition:leave-start="transform translate-x-0.5"
                                    x-transition:leave-end="transform translate-x-5"
                                    class="absolute right-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200"
                                ></span>
                            </button>
                        </div>
                    </div>

                    {{-- Collapsed: Compact Icon Toggle --}}
                    <div
                        x-show="collapsed"
                        x-transition:enter="transition-opacity duration-200 ease-out"
                        x-transition:leave="transition-opacity duration-150 ease-in"
                        class="flex justify-center"
                    >
                        <button
                            type="button"
                            @click="toggleTheme()"
                            :aria-pressed="isDark"
                            :aria-label="isDark ? 'Açık moda geç' : 'Koyu moda geç'"
                            class="w-10 h-10 mx-auto rounded-full liquid-glass-card flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/50 dark:hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 dark:focus-visible:ring-offset-slate-900"
                        >
                            <svg x-show="isDark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            <svg x-show="!isDark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" /></svg>
                        </button>
                    </div>
                </div>

                {{-- User Menu --}}
                <div
                    x-data="{ profileOpen: false }"
                    :class="collapsed ? 'w-10 mx-auto' : 'w-full'"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="profileOpen = !profileOpen"
                        @keydown.escape.window="profileOpen = false"
                        :aria-expanded="profileOpen"
                        aria-haspopup="menu"
                        :class="collapsed
                            ? 'w-10 h-10 p-0 rounded-full flex items-center justify-center'
                            : 'w-full p-2 rounded-2xl flex items-center gap-3 text-left'"
                        class="transition-all duration-200 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    >
                        {{-- Avatar (always visible) --}}
                        <div class="relative w-9 h-9 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-100">
                            @if ($userAvatarUrl)
                                <img src="{{ $userAvatarUrl }}" alt="" class="w-full h-full object-cover" loading="lazy" />
                            @else
                                <span class="text-white font-semibold text-sm">{{ $userInitials }}</span>
                            @endif
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white dark:border-slate-900" aria-label="Çevrimiçi"></span>
                        </div>

                        {{-- Name, Email, Chevron (expanded only) --}}
                        <div
                            x-show="!collapsed"
                            x-transition:enter="transition-all duration-200 ease-out"
                            x-transition:enter-start="opacity-0 w-0"
                            x-transition:enter-end="opacity-100 w-full"
                            x-transition:leave="transition-all duration-150 ease-in"
                            x-transition:leave-start="opacity-100 w-full"
                            x-transition:leave-end="opacity-0 w-0"
                            class="min-w-0 flex-1 flex flex-col justify-center overflow-hidden"
                        >
                            <p class="text-sm font-semibold truncate text-slate-900 dark:text-white">{{ $userName }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $userEmail }}</p>
                        </div>
                        <svg
                            x-show="!collapsed"
                            x-transition:enter="transition-opacity duration-150"
                            x-transition:leave="transition-opacity duration-100"
                            class="h-5 w-5 shrink-0 text-slate-500 dark:text-slate-400"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div
                        x-show="profileOpen"
                        x-cloak
                        @click.outside="profileOpen = false"
                        @keydown.escape.window="profileOpen = false"
                        x-transition:enter="transition-opacity duration-200 ease-out"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition-opacity duration-150 ease-in"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        :class="collapsed ? 'left-full ml-3 bottom-0 w-56' : 'bottom-full mb-2 left-0 w-full'"
                        class="!absolute z-50 rounded-2xl border border-white/70 dark:border-white/15 bg-white/75 dark:bg-slate-900/75 shadow-2xl backdrop-blur-2xl p-2"
                        role="menu"
                    >
                        <div class="px-3 py-2 border-b border-slate-200/50 dark:border-white/10 mb-2">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $userName }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $userEmail }}</p>
                        </div>
                        <a
                            href="{{ $storefrontUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            @click="profileOpen = false"
                            role="menuitem"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-100/50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 dark:focus-visible:ring-offset-slate-900"
                        >
                            <svg class="h-5 w-5 text-slate-500 dark:text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            <span>Vitrine Git</span>
                        </a>

                        <form action="{{ $logoutUrl }}" method="POST" @submit="profileOpen = false">
                            @csrf
                            <button
                                type="submit"
                                role="menuitem"
                                class="w-full flex items-center gap-3 rounded-xl px-3 py-2 text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 dark:hover:bg-rose-500/10 hover:text-rose-700 dark:hover:text-rose-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 dark:focus-visible:ring-offset-slate-900"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Çıkış Yap</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    {{-- v25 Alt Yüzen Cam Sekme Çubuğu + Hızlı Ekle (+) - TEK PARÇA --}}
    <div class="fixed bottom-4 left-1/2 z-50 -translate-x-1/2" aria-label="Hızlı gezinme çubuğu">
        <div x-show="open"
             x-cloak
             x-transition:enter="motion-fast"
             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="motion-fast"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-2 scale-95"
             @click.outside="open = false"
             id="spatial-quick-popover"
             role="menu"
             class="spatial-dock absolute right-0 bottom-full mb-3 w-56 rounded-2xl p-2">
            <p class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hızlı Ekle</p>
            <div class="space-y-1">
                @foreach ($quickActions as $action)
                    <a href="{{ $action['href'] }}"
                       wire:navigate
                       @click="open = false"
                       role="menuitem"
                       class="motion-fast flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 active:scale-95 dark:text-slate-200 dark:hover:bg-white/10 dark:hover:text-white">
                        <svg class="h-4 w-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $action['icon'] }}" />
                        </svg>
                        <span>{{ $action['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <nav aria-label="Alt gezinme" class="spatial-dock flex items-center gap-1 rounded-full p-1.5">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}"
                   wire:navigate
                   :aria-current="isActive('{{ $tab['path'] }}', {{ $tab['exact'] ? 'true' : 'false' }}) ? 'page' : false"
                   :class="isActive('{{ $tab['path'] }}', {{ $tab['exact'] ? 'true' : 'false' }}) ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-900/5 dark:text-slate-200 dark:hover:bg-white/10'"
                   class="motion-fast inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium active:scale-95">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}" />
                    </svg>
                    <span class="hidden sm:inline">{{ $tab['label'] }}</span>
                </a>
            @endforeach

            <button type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="spatial-quick-popover"
                    aria-label="Hızlı ekle menüsünü aç"
                    class="motion-fast ml-1 inline-flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-white shadow-md hover:bg-blue-500 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                <svg class="motion-fast h-5 w-5" :class="open ? 'rotate-45' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
            </button>
        </nav>
    </div>

</div>

<script>
// Global event listener for Filament's global search keybinding
document.addEventListener('open-global-search', () => {
    const input = document.querySelector('.fi-global-search-field input');
    if (input) {
        input.focus();
    }
});

// Sync theme on load
document.addEventListener('DOMContentLoaded', () => {
    const theme = localStorage.getItem('theme') || '{{ filament()->getDefaultThemeMode()->value }}';
    if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
});

// Listen for theme changes from other components
document.addEventListener('theme-changed', (e) => {
    const theme = e.detail;
    if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
});
</script>