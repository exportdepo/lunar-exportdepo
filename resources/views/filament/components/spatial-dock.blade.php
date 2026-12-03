@php
    if (! auth('staff')->check()) {
        return;
    }

    $dashboardUrl = route('filament.lunar.pages.dashboard');
    $ordersUrl = route('filament.lunar.resources.orders.index');
    $productsUrl = route('filament.lunar.resources.products.index');
    $customersUrl = route('filament.lunar.resources.customers.index');
    $customerCreateUrl = route('filament.lunar.resources.customers.create');
    $productReviewsUrl = route('filament.lunar.resources.product-reviews.index');

    $currentUrl = rtrim(request()->url(), '/');
    $tabs = [
        ['label' => 'Genel Bakış', 'href' => $dashboardUrl, 'active' => $currentUrl === rtrim($dashboardUrl, '/'), 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['label' => 'Siparişler', 'href' => $ordersUrl, 'active' => str_starts_with($currentUrl, rtrim($ordersUrl, '/')), 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
        ['label' => 'Ürünler', 'href' => $productsUrl, 'active' => str_starts_with($currentUrl, rtrim($productsUrl, '/')), 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['label' => 'Müşteriler', 'href' => $customersUrl, 'active' => str_starts_with($currentUrl, rtrim($customersUrl, '/')), 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
    ];

    $quickActions = [
        ['label' => 'Yeni Ürün', 'href' => $productsUrl, 'icon' => 'M12 4v16m8-8H4'],
        ['label' => 'Yeni Müşteri', 'href' => $customerCreateUrl, 'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'],
        ['label' => 'Ürün Yorumları', 'href' => $productReviewsUrl, 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
    ];
@endphp

<div x-data="{ open: false }"
     @keydown.escape.window="open = false"
     class="fixed bottom-4 left-1/2 z-50 -translate-x-1/2"
     aria-label="Hızlı gezinme çubuğu">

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
               @if ($tab['active']) aria-current="page" @endif
               class="motion-fast inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium active:scale-95 {{ $tab['active'] ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-900/5 dark:text-slate-200 dark:hover:bg-white/10' }}">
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
