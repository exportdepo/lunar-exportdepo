{{--
    ExportDepo üst navigasyon bileşeni — masaüstünde yuvarlatılmış yüzen cam kapsül.

    - Logo, tema düğmesi ve üyelik alanı içerir; istek listesi ve sepet mobil alt navigasyonda (mobile-dock)
      arama ikonla açılır ve ekran ortasında modal (popup) olarak belirir.
    - Masaüstü yerleşim (2 satır):
        Üst satır: logo solda, arama formu ortada (hidden md:flex), aksiyonlar sağda.
        Alt satır: kategori linkleri (hidden md:flex, ortalanmış).
    - Üyelik menüsü: giriş yapmışken avatar + ad, misafirken kullanıcı ikonu
      tetikler; her iki hâlde de aynı Alpine `open` deseni kullanılır. Misafir
      menüsünde "Giriş Yap" ve "Üye Ol" butonları "Kayıt ol" başlığının
      altında toplanır (mobil hamburger'da da aynı başlık + buton düzeni).
    - Mobilde hamburger menü (Alpine `mobileOpen` durumu) ile açılır panel.
    - Sepet düğmesi ve çekmece `livewire:storefront.cart-indicator` bileşenindedir (mobilde mobile-dock içinde);
      açılıp kapanma `$store.cartDrawer` Alpine store'u ile yönetilir.
    - Not: panelde `backdrop-blur` KULLANILMAZ; aksi halde backdrop-filter,
      içindeki `fixed` çekmeceyi viewport yerine header'a göre konumlandırır.
--}}
<header class="sticky top-0 inset-x-0 z-40 w-full max-w-full [transform:translate3d(0,0,0)] will-change-transform" x-data="header" @@keydown.escape.window="mobileOpen = false; searchOpen = false" @@scroll.window.passive="handleScroll()" @@livewire:navigated.window="onLivewireNavigated()">
    {{-- Katalog sayfası kontrolü: /urunler ve /koleksiyon/* rotaları --}}
    @php
        $isCatalogPage = request()->is('urunler', 'urunler/*', 'koleksiyon', 'koleksiyon/*');
    @endphp
    <div class="relative isolate rounded-none">
    <div aria-hidden="true" x-data="{ scrolled: window.scrollY > 16 }" @@scroll.window.passive="scrolled = window.scrollY > 16" class="liquid-glass pointer-events-none absolute inset-0 -z-10 rounded-none transition-all duration-200" :class="{ 'liquid-glass-scrolled': scrolled }"></div>
    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        
        {{-- ÜST SATIR: Mobil + Tablet (kardeş 1) — Logo/Geri + Hap Arama + Hamburger --}}
        <div class="flex w-full h-14 lg:h-16 min-w-0 items-center gap-2.5 py-2 lg:hidden" role="banner">
            {{-- Logo (sol, kompakt, shrink-0) — Varsayılan sayfalar --}}
            @unless ($isCatalogPage)
            <a href="{{ url('/') }}" wire:navigate aria-label="ExportDepo ana sayfa" class="flex min-w-0 items-center shrink-0 min-h-[44px]">
                <img src="{{ asset('images/sitelogo.png') }}" alt="ExportDepo" class="h-6 sm:h-7 w-auto max-w-[120px] sm:max-w-[140px] object-contain shrink-0" loading="lazy" />
                <span class="sr-only">ExportDepo</span>
            </a>
            @endunless

            {{-- Geri ok butonu (sol, kompakt, shrink-0) — Katalog sayfaları (/urunler, /koleksiyon/*) --}}
            @if ($isCatalogPage)
            <button type="button"
                    aria-label="Geri dön"
                    title="Geri dön"
                    onclick="window.history.length > 1 ? window.history.back() : (window.Livewire?.navigate ? window.Livewire.navigate('{{ url('/') }}') : window.location.assign('{{ url('/') }}'))"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center -ml-3.5 pl-0 rounded-lg text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
            @endif

            {{-- Satır içi hap arama alanı (orta, flex-1 min-w-0) --}}
            <form action="{{ route('products.index') }}" method="GET" class="flex-1 min-w-0" role="search">
                <div class="relative w-full min-w-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="search"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="{{ __('storefront.filters.search_placeholder') }}"
                           aria-label="{{ __('storefront.filters.search_aria') }}"
                           class="w-full h-9 sm:h-10 rounded-full border border-slate-200/80 bg-slate-100/85 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-500 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-white/15 dark:bg-slate-800/80 dark:text-slate-100 dark:placeholder:text-slate-400 dark:focus:bg-slate-900" />
                </div>
            </form>

            {{-- Hamburger menü butonu (sağ, shrink-0) — -mr-3.5 ile sayfa sağ kenarıyla hizalama --}}
            <button type="button"
                    id="mobile-menu-trigger"
                    x-ref="mobileTrigger"
                    @@click="mobileOpen = !mobileOpen"
                    :aria-expanded="mobileOpen"
                    aria-controls="mobile-menu"
                    aria-label="Menüyü aç/kapat"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center -mr-3.5 pr-0 rounded-lg text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                <svg x-show="!mobileOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="mobileOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- ÜST SATIR: Masaüstü (kardeş 2) — 3 sütunlu grid (lg+) — kompakt dikey padding --}}
        <div class="hidden lg:grid lg:grid-cols-[1fr_minmax(0,32rem)_1fr] lg:gap-4 items-center py-2.5" role="banner">

            {{-- Logo (1. sütun) — sadece masaüstü (≥ lg) --}}
            <div class="flex items-center min-w-0 lg:justify-start shrink-0">
                <a href="{{ url('/') }}" wire:navigate aria-label="ExportDepo ana sayfa" class="group flex min-w-0 items-center gap-1.5 sm:gap-2 min-h-[44px]">
                    {{-- Masaüstü (≥ lg): sitelogo.png — orantılı büyüme --}}
                    <img src="{{ asset('images/sitelogo.png') }}" alt="ExportDepo" class="block lg:h-9 xl:h-10 2xl:h-11 w-auto object-contain shrink-0" loading="lazy" />
                    <span class="sr-only">ExportDepo</span>
                </a>
            </div>

            {{-- Masaüstü arama formu (2. sütun, görsel merkezde) — lg+ görünür --}}
            <form action="{{ route('products.index') }}" method="GET" class="hidden lg:flex flex-row items-center gap-2 flex-1 h-11 rounded-full border border-slate-200/90 bg-slate-100/80 px-3.5 dark:border-white/15 dark:bg-white/5" role="search">
                <button type="submit"
                        x-ref="searchTrigger"
                        aria-label="Ara"
                        class="flex-shrink-0 inline-flex items-center justify-center text-slate-400 transition-colors hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-indigo-400"
                        title="Ara">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </button>
                <input type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Ürün, marka veya kategori ara..."
                       aria-label="Ürün, marka veya kategori ara"
                       class="flex-1 min-w-0 border-0 bg-transparent py-0 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0 dark:text-slate-100 dark:placeholder:text-slate-500" />
            </form>

            {{-- Aksiyonlar (3. sütun, sağa yaslı) — sadece masaüstü (lg+) --}}
            <div class="ml-auto flex shrink-0 items-center gap-0.5 sm:gap-2 lg:justify-end hidden lg:flex">

                {{-- Tema düğmesi (mobilde mobil menüde, masaüstünde görünür) --}}
                <button type="button"
                        x-data
                        @@click="$store.theme.toggle()"
                        :aria-label="$store.theme.dark ? 'Açık temaya geç' : 'Koyu temaya geç'"
                        :title="$store.theme.dark ? 'Açık temaya geç' : 'Koyu temaya geç'"
                        class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400 md:inline-flex">
                    <svg x-show="!$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="CurrentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg x-show="$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="CurrentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42-1.42M18.36 5.64l1.42-1.42" />
                    </svg>
                </button>

                {{-- İstek listesi (sadece masaüstü) — sarmalayıcı ile hidden md:inline-flex garantisi --}}
                <div class="hidden md:inline-flex items-center gap-2">
                    @livewire('storefront.wishlist-indicator')
                </div>

                {{-- Sepet (sadece masaüstü, uniqueId='header') — sarmalayıcı ile hidden md:inline-flex garantisi --}}
                <div class="hidden md:inline-flex items-center gap-2">
                    @livewire('storefront.cart-indicator', ['uniqueId' => 'header'])
                </div>

                {{-- Üyelik: kullanıcı menüsü --}}
                @auth
                    {{-- Escape menüyü kapatır ve odağı tetikleyiciye döndürür
                         (WCAG 2.1.1 / 2.4.3). `if (open)` koruması olmadan menü
                         kapalıyken Escape odak bağlamadan çalışırdı. --}}
                    <div class="relative hidden shrink-0 md:block" x-data="{ open: false }">
                        <button type="button"
                                x-ref="userTrigger"
                                @@click="open = !open"
                                @@keydown.escape.window="if (open) { open = false; $refs.userTrigger.focus(); }"
                                aria-controls="user-dropdown"
                                :aria-expanded="open"
                                class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-slate-600 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-linear-to-br from-indigo-500 to-purple-600 text-xs font-bold text-white">
                                {{ mb_substr(auth()->user()->firstName() ?: auth()->user()->name, 0, 1) }}
                            </span>
                            <span class="hidden text-sm font-semibold xl:inline max-w-28 truncate">{{ auth()->user()->firstName() ?: auth()->user()->name }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="user-dropdown"
                             x-show="open"
                             x-transition.opacity
                             @@click.outside="open = false"
                             x-cloak
                             class="motion-fast absolute right-0 z-50 mt-3 w-56 liquid-glass liquid-glass-scrolled rounded-2xl p-3 shadow-xl">
                            <a href="{{ url('/hesabim') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700">👤 Hesabım</a>
                            <a href="{{ url('/hesabim/siparislerim') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700">📦 Siparişlerim</a>
                            <a href="{{ url('/istek-listesi') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700">❤️ İstek Listem</a>
                            <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-rose-600 transition-colors hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">🚪 Çıkış Yap</button>
                            </form>
                        </div>
                    </div>
                @else
                    {{-- Misafir: kullanıcı ikonu açılır menüsü.
                         Giriş/üyelik butonları "Kayıt ol" başlığının altında
                         toplanır; tetikleyici giriş yapmış durumdaki menüyle
                         aynı ikon + chevron dilini kullanır. --}}
                    <div class="relative hidden shrink-0 md:block" x-data="{ open: false }">
                        <button type="button"
                                x-ref="guestTrigger"
                                @@click="open = !open"
                                @@keydown.escape.window="if (open) { open = false; $refs.guestTrigger.focus(); }"
                                aria-controls="guest-auth-dropdown"
                                :aria-expanded="open"
                                aria-label="Giriş ve üyelik seçenekleri"
                                title="Giriş ve üyelik seçenekleri"
                                class="inline-flex h-11 shrink-0 items-center gap-0.5 rounded-lg py-0 pl-2.5 pr-1.5 text-slate-600 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="guest-auth-dropdown"
                             x-show="open"
                             x-transition.opacity
                             @@click.outside="open = false"
                             x-cloak
                             class="motion-fast absolute right-0 z-50 mt-3 w-64 liquid-glass liquid-glass-scrolled rounded-2xl p-3 shadow-xl">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">Kayıt ol</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Üyelik ol, siparişlerinizi ve favorilerinizi takip edin.</p>
                            <div class="mt-3 flex flex-col gap-2">
                                <x-button block href="{{ url('/kayit') }}" wire:navigate>Üye Ol</x-button>
                                <x-button block variant="outline" href="{{ url('/giris') }}" wire:navigate>Giriş Yap</x-button>
                            </div>
                        </div>
                    </div>
                @endauth

            </div>
        </div>
    </div>

        {{-- MOBİL ALT NAVİGASYON: Yatay kaydırılabilir hap butonlar (lg:hidden) — Sadece varsayılan sayfalarda --}}
        @unless ($isCatalogPage)
        <nav
            aria-label="Mobil kategori navigasyonu"
            @@focusin="showSubNav = true"
            :class="showSubNav ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'"
            :inert="!showSubNav"
            class="-mx-4 sm:-mx-6 grid lg:hidden transition-[grid-template-rows,opacity] duration-200 ease-out motion-reduce:transition-none"
        >
            <div class="min-h-0 overflow-hidden">
                <div class="border-t border-slate-200/70 dark:border-white/10">
                    <nav class="flex min-w-full items-center justify-center gap-1.5 sm:gap-2 px-4 sm:px-6 py-1.5 overflow-x-auto no-scrollbar" role="navigation" aria-label="Kategori koleksiyonları">
                    {{-- Ürünler --}}
                    <a href="{{ url('/urunler') }}"
                       wire:navigate
                       class="rounded-full border px-3 py-1 text-xs font-medium whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900
                              {{ request()->is('urunler')
                                  ? 'border-indigo-400/80 text-indigo-600 bg-indigo-50/70 dark:border-indigo-400/60 dark:text-indigo-300 dark:bg-indigo-500/15'
                                  : 'border-slate-200/80 bg-white/80 text-slate-700 dark:border-white/10 dark:bg-slate-800/70 dark:text-slate-200' }}"
                       :aria-current="request()->is('urunler') ? 'page' : null">
                        Ürünler
                    </a>

                    {{-- Elektronik --}}
                    <a href="{{ url('/koleksiyon/elektronik') }}"
                       wire:navigate
                       class="rounded-full border px-3 py-1 text-xs font-medium whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900
                              {{ request()->is('koleksiyon/elektronik*')
                                  ? 'border-indigo-400/80 text-indigo-600 bg-indigo-50/70 dark:border-indigo-400/60 dark:text-indigo-300 dark:bg-indigo-500/15'
                                  : 'border-slate-200/80 bg-white/80 text-slate-700 dark:border-white/10 dark:bg-slate-800/70 dark:text-slate-200' }}"
                       :aria-current="request()->is('koleksiyon/elektronik*') ? 'page' : null">
                        Elektronik
                    </a>

                    {{-- Giyim --}}
                    <a href="{{ url('/koleksiyon/giyim') }}"
                       wire:navigate
                       class="rounded-full border px-3 py-1 text-xs font-medium whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900
                              {{ request()->is('koleksiyon/giyim*')
                                  ? 'border-indigo-400/80 text-indigo-600 bg-indigo-50/70 dark:border-indigo-400/60 dark:text-indigo-300 dark:bg-indigo-500/15'
                                  : 'border-slate-200/80 bg-white/80 text-slate-700 dark:border-white/10 dark:bg-slate-800/70 dark:text-slate-200' }}"
                       :aria-current="request()->is('koleksiyon/giyim*') ? 'page' : null">
                        Giyim
                    </a>

                    {{-- Ev & Yaşam --}}
                    <a href="{{ url('/koleksiyon/ev-yasam') }}"
                       wire:navigate
                       class="rounded-full border px-3 py-1 text-xs font-medium whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900
                              {{ request()->is('koleksiyon/ev-yasam*')
                                  ? 'border-indigo-400/80 text-indigo-600 bg-indigo-50/70 dark:border-indigo-400/60 dark:text-indigo-300 dark:bg-indigo-500/15'
                                  : 'border-slate-200/80 bg-white/80 text-slate-700 dark:border-white/10 dark:bg-slate-800/70 dark:text-slate-200' }}"
                       :aria-current="request()->is('koleksiyon/ev-yasam*') ? 'page' : null">
                        Ev &amp; Yaşam
                    </a>
                    </nav>
                </div>
            </div>
        </nav>
        @endunless

        {{-- Masaüstü kategori navigasyonu (tam genişlikte çizgi, linkler site hizasında) --}}
        <nav
            aria-label="Kategori navigasyonu"
            @@focusin="showSubNav = true"
            :class="showSubNav ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'"
            :inert="!showSubNav"
            class="hidden lg:grid transition-[grid-template-rows,opacity] duration-200 ease-out motion-reduce:transition-none"
        >
            <div class="min-h-0 overflow-hidden">
                <div class="w-full border-t border-slate-200/70 dark:border-white/10">
                    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-2.5">
                        <div class="flex items-center justify-center gap-4 px-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                            <a href="{{ url('/urunler') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400" :aria-current="request()->is('urunler') ? 'page' : null">Ürünler</a>
                            <a href="{{ url('/koleksiyon/elektronik') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400" :aria-current="request()->is('koleksiyon/elektronik*') ? 'page' : null">Elektronik</a>
                            <a href="{{ url('/koleksiyon/giyim') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400" :aria-current="request()->is('koleksiyon/giyim*') ? 'page' : null">Giyim</a>
                            <a href="{{ url('/koleksiyon/ev-yasam') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400" :aria-current="request()->is('koleksiyon/ev-yasam*') ? 'page' : null">Ev &amp; Yaşam</a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        {{-- Arama modalı: ikon ile açılır, ekran ortasında modal olarak belirir --}}
        <template x-teleport="body">
            <div id="header-search-modal"
                 x-show="searchOpen"
                 x-cloak
                 x-ref="searchModal"
                 x-transition.opacity
                 @@click.self="searchOpen = false"
                 role="dialog"
                 aria-modal="true"
                 aria-label="Arama"
                 class="motion-fast fixed inset-0 z-50 flex items-start justify-center bg-slate-950/60 px-4 pt-24 sm:pt-32">
                <div x-show="searchOpen"
                     x-cloak
                     x-transition
                     class="motion-normal liquid-glass w-full max-w-xl overflow-hidden rounded-2xl">
                    <form action="{{ route('products.index') }}" method="GET" role="search" class="relative">
                        <input type="search"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Ürün ara..."
                               aria-label="Ürün ara"
                               x-ref="searchInput"
                               class="w-full border-0 bg-slate-100 py-3.5 pl-12 pr-4 text-base text-slate-900 placeholder:text-slate-400 transition-colors focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:bg-slate-700 dark:text-slate-100 dark:placeholder:text-slate-500">
                        <button type="submit" aria-label="Ara" class="absolute left-0 top-0 z-10 inline-flex h-full w-12 items-center justify-center text-slate-400 transition-colors hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-indigo-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </button>
                    </form>
                    <div class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-400 dark:border-slate-700 dark:text-slate-500">
                        Aramak için <span class="font-semibold">Enter</span>'a basın · Kapatmak için <span class="font-semibold">Esc</span>'e basın
                    </div>
                </div>
            </div>
        </template>

        {{-- Mobil menü paneli --}}
        <template x-teleport="body">
            <div id="mobile-menu"
                 x-show="mobileOpen"
                 x-cloak
                 x-ref="mobileMenu"
                 x-transition.opacity
                 class="motion-normal fixed inset-0 z-50 md:hidden">
                
                {{-- Arka plan örtüsü: tıklayınca menü kapanır --}}
                <div @@click="mobileOpen = false"
                     aria-hidden="true"
                     class="fixed inset-0 bg-slate-950/35 backdrop-blur-sm"></div>

                {{-- İçerik kartı: üstten açılan, yuvarlak köşeli cam kart --}}
                <div @@click.stop
                     class="mx-4 mt-20 max-h-[calc(100dvh-7.5rem)] overflow-y-auto rounded-2xl border border-white/70 bg-white/92 p-4 shadow-2xl backdrop-blur-2xl dark:border-white/15 dark:bg-slate-900/92">
                     
                    {{-- Başlık + Kapat butonu --}}
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-lg font-semibold text-slate-900 dark:text-white">Menü</span>
                        <button type="button"
                                @@click="mobileOpen = false"
                                aria-label="Menüyü kapat"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Kategoriler --}}
                    <nav aria-label="Mobil menü" class="space-y-1 text-sm font-medium text-slate-700 dark:text-slate-300">
                        <a href="{{ url('/urunler') }}" wire:navigate class="block rounded-lg px-3 py-2 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800">🛍️ Ürünler</a>
                        <a href="{{ url('/koleksiyon/elektronik') }}" wire:navigate class="block rounded-lg px-3 py-2 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800">🎧 Elektronik</a>
                        <a href="{{ url('/koleksiyon/giyim') }}" wire:navigate class="block rounded-lg px-3 py-2 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800">👕 Giyim</a>
                        <a href="{{ url('/koleksiyon/ev-yasam') }}" wire:navigate class="block rounded-lg px-3 py-2 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800">🏡 Ev &amp; Yaşam</a>
                    </nav>

                    {{-- Görünüm / Tema --}}
                    <div class="border-t border-slate-100 pt-2 mt-2 space-y-1 dark:border-slate-800">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Görünüm</span>
                            <button type="button"
                                    x-data
                                    @@click="$store.theme.toggle()"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                                <svg x-show="!$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                                </svg>
                                <svg x-show="$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42-1.42M18.36 5.64l1.42-1.42" />
                                </svg>
                                <span x-text="$store.theme.dark ? 'Açık tema' : 'Koyu tema'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Hesap linkleri --}}
                    <div class="border-t border-slate-100 pt-2 mt-2 space-y-1 dark:border-slate-800">
                        @auth
                            <a href="{{ url('/hesabim') }}" wire:navigate class="block rounded-lg px-3 py-2 text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">👤 Hesabım</a>
                            <a href="{{ url('/hesabim/siparislerim') }}" wire:navigate class="block rounded-lg px-3 py-2 text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">📦 Siparişlerim</a>
                            <a href="{{ url('/istek-listesi') }}" wire:navigate class="block rounded-lg px-3 py-2 text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">❤️ İstek Listem</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-rose-600 transition-colors hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">🚪 Çıkış Yap</button>
                            </form>
                        @else
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">Kayıt ol</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Üyelik ol, siparişlerinizi ve favorilerinizi takip edin.</p>
                            <div class="flex flex-col gap-2 mt-2">
                                <x-button block href="{{ url('/kayit') }}" wire:navigate>Üye Ol</x-button>
                                <x-button block variant="outline" href="{{ url('/giris') }}" wire:navigate>Giriş Yap</x-button>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </template>
    </div>
    </div>
</header>