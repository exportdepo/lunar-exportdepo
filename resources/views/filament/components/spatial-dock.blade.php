@php
    if (! auth('staff')->check()) {
        return;
    }

    $dashboardUrl = route('filament.lunar.pages.dashboard');
    $ordersUrl = route('filament.lunar.resources.orders.index');
    $productsUrl = route('filament.lunar.resources.products.index');
    $collectionsUrl = route('filament.lunar.resources.collection-groups.index');
    $customersUrl = route('filament.lunar.resources.customers.index');
    $reviewsUrl = route('filament.lunar.resources.product-reviews.index');
    $messagesUrl = route('filament.lunar.resources.contact-messages.index');
    $staffUrl = route('filament.lunar.resources.staff.index');
    $customerCreateUrl = route('filament.lunar.resources.customers.create');

    $pendingOrdersCount = \Lunar\Models\Order::query()->whereNotNull('placed_at')->where('status', '!=', 'dispatched')->count();
    $pendingReviewsCount = \App\Models\ProductReview::query()->where('is_approved', false)->count();
    $unreadMessagesCount = \App\Models\ContactMessage::query()->where('is_read', false)->count();

    $railItems = [
        ['label' => 'Genel Bakış', 'href' => $dashboardUrl, 'path' => parse_url($dashboardUrl, PHP_URL_PATH), 'exact' => true, 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['label' => 'Siparişler', 'badge' => $pendingOrdersCount, 'href' => $ordersUrl, 'path' => parse_url($ordersUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
        ['label' => 'Ürünler', 'href' => $productsUrl, 'path' => parse_url($productsUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['label' => 'Koleksiyonlar', 'href' => $collectionsUrl, 'path' => parse_url($collectionsUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
        ['label' => 'Müşteriler', 'href' => $customersUrl, 'path' => parse_url($customersUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        ['label' => 'Yorumlar', 'badge' => $pendingReviewsCount, 'href' => $reviewsUrl, 'path' => parse_url($reviewsUrl, PHP_URL_PATH), 'exact' => false, 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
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
@endphp

<div x-data="{
        open: false,
        currentPath: window.location.pathname,
        isActive(path, exact) {
            return exact ? this.currentPath === path : this.currentPath.startsWith(path);
        }
     }"
     x-on:livewire:navigated.window="currentPath = window.location.pathname; open = false"
     @keydown.escape.window="open = false">

    {{-- v25 Sol Dikey Yüzen Cam İkon Rayı (Masaüstü) --}}
    <aside aria-label="Sol uygulama rayı"
           class="spatial-dock fixed top-1/2 left-4 z-50 hidden -translate-y-1/2 flex-col items-center gap-1.5 rounded-full p-2 lg:flex">
        @foreach ($railItems as $item)
            <a href="{{ $item['href'] }}"
               wire:navigate
               title="{{ $item['label'] }}"
               aria-label="{{ $item['label'] }}"
               :aria-current="isActive('{{ $item['path'] }}', {{ $item['exact'] ? 'true' : 'false' }}) ? 'page' : false"
               :class="isActive('{{ $item['path'] }}', {{ $item['exact'] ? 'true' : 'false' }}) ? 'bg-blue-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-900/10 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white'"
               class="motion-fast group relative flex h-10 w-10 items-center justify-center rounded-full active:scale-95">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                @if (($item['badge'] ?? 0) > 0)
                    <span class="absolute -top-0.5 -right-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none tabular-nums text-white shadow-sm ring-2 ring-slate-900/70">
                        {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                    </span>
                @endif
                <span class="pointer-events-none absolute left-full ml-3 whitespace-nowrap rounded-lg bg-slate-900/90 px-2.5 py-1 text-xs font-medium text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 dark:bg-slate-800">
                    {{ $item['label'] }}
                </span>
            </a>
        @endforeach
    </aside>

    {{-- v25 Alt Yüzen Cam Sekme Çubuğu + Hızlı Ekle (+) --}}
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
