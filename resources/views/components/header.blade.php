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
<header class="sticky top-0 z-40 mx-auto mb-4 w-full max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="relative rounded-b-2xl rounded-t-none isolate">
    <div aria-hidden="true" x-data="{ scrolled: window.scrollY > 16 }" @scroll.window.passive="scrolled = window.scrollY > 16" class="liquid-glass pointer-events-none absolute inset-0 -z-10 rounded-b-2xl rounded-t-none transition-all duration-200" :class="{ 'liquid-glass-scrolled': scrolled }"></div>
    <div x-data="header" @keydown.escape.window="mobileOpen = false; searchOpen = false" @scroll.window.passive="handleScroll()" class="px-2.5 sm:px-3.5 lg:px-4">
        
        {{-- ÜST SATIR: Logo + Masaüstü Arama + Aksiyonlar — 3 sütunlu grid (md+) --}}
        <div class="relative flex h-14 md:h-16 min-w-0 items-center gap-1.5 sm:gap-3 md:grid md:grid-cols-[auto_minmax(0,1fr)_auto] lg:grid-cols-[1fr_minmax(0,32rem)_1fr] md:gap-4">

            {{-- Logo (1. sütun) --}}
            <div class="flex items-center min-w-0 md:justify-start shrink-0">
                <a href="{{ url('/') }}" wire:navigate aria-label="ExportDepo ana sayfa" class="group flex min-w-0 items-center gap-1.5 sm:gap-2 min-h-[44px]">
                    {{-- Mobil: sitelogo.png — cam yüzeyde yüksek kontrast, dokunma alanı ≥44px --}}
                    <img src="{{ asset('images/sitelogo.png') }}" alt="ExportDepo" class="h-8 sm:h-9 w-auto max-w-[148px] sm:max-w-[176px] md:hidden object-contain shrink-0" loading="lazy" />
                    {{-- Masaüstü/Tablet: sitelogo.png — md ve üzeri, orantılı büyüme --}}
                    <img src="{{ asset('images/sitelogo.png') }}" alt="" class="hidden md:block md:h-9 lg:h-10 xl:h-11 w-auto object-contain shrink-0" loading="lazy" />
                    <span class="sr-only">ExportDepo</span>
                </a>
            </div>

            {{-- Masaüstü arama formu (2. sütun, görsel merkezde) --}}
            <form action="{{ route('products.index') }}" method="GET" class="hidden md:flex flex-row items-center gap-2 flex-1 h-11 rounded-full border border-slate-200/90 bg-slate-100/80 px-3.5 dark:border-white/15 dark:bg-white/5" role="search">
                <button type="submit" aria-label="Ara" class="flex-shrink-0 inline-flex items-center justify-center text-slate-400 transition-colors hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-indigo-400" title="Ara">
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

            {{-- Aksiyonlar (3. sütun, sağa yaslı) --}}
            <div class="ml-auto flex shrink-0 items-center gap-0.5 sm:gap-2 md:justify-end">

                {{-- Mobil arama tetikleyici (sadece mobil, md:hidden) --}}
                <button type="button"
                        id="mobile-search-trigger"
                        x-ref="mobileSearchTrigger"
                        @click="searchOpen = !searchOpen; mobileOpen = false"
                        :aria-expanded="searchOpen"
                        aria-controls="header-search-modal"
                        aria-label="Arama yap"
                        title="Arama yap"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-indigo-400 md:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </button>

                {{-- Tema düğmesi (mobilde mobil menüde, masaüstünde görünür) --}}
                <button type="button"
                        x-data
                        @click="$store.theme.toggle()"
                        :aria-label="$store.theme.dark ? 'Açık temaya geç' : 'Koyu temaya geç'"
                        :title="$store.theme.dark ? 'Açık temaya geç' : 'Koyu temaya geç'"
                        class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400 md:inline-flex">
                    <svg x-show="!$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg x-show="$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" />
                    </svg>
                </button>

                {{-- İstek listesi (sadece masaüstü) — sarmalayıcı ile hidden md:inline-flex garantisi --}}
                <div class="hidden md:inline-flex items-center gap-2">
                    <livewire:storefront.wishlist-indicator />
                </div>

                {{-- Sepet (sadece masaüstü, uniqueId='header') — sarmalayıcı ile hidden md:inline-flex garantisi --}}
                <div class="hidden md:inline-flex items-center gap-2">
                    <livewire:storefront.cart-indicator :unique-id="'header'" />
                </div>

                {{-- Üyelik: kullanıcı menüsü --}}
                @auth
                    {{-- Escape menüyü kapatır ve odağı tetikleyiciye döndürür
                         (WCAG 2.1.1 / 2.4.3). `if (open)` koruması olmadan menü
                         kapalıyken Escape odak bağlamadan çalışırdı. --}}
                    <div class="relative hidden shrink-0 md:block" x-data="{ open: false }">
                        <button type="button"
                                x-ref="userTrigger"
                                @click="open = !open"
                                @keydown.escape.window="if (open) { open = false; $refs.userTrigger.focus(); }"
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
                             @click.outside="open = false"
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
                                @click="open = !open"
                                @keydown.escape.window="if (open) { open = false; $refs.guestTrigger.focus(); }"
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
                             @click.outside="open = false"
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

                {{-- Hamburger (mobil) --}}
                <button type="button"
                        id="mobile-menu-trigger"
                        x-ref="mobileTrigger"
                        @click="mobileOpen = !mobileOpen; searchOpen = false"
                        :aria-expanded="mobileOpen"
                        aria-controls="mobile-menu"
                        aria-label="Menüyü aç/kapat"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 md:hidden">
                    <svg x-show="!mobileOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mobileOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- ALT SATIR: Kategori navigasyonu (sadece masaüstü) --}}
        <nav
            aria-label="Kategori navigasyonu"
            @focusin="showSubNav = true"
            :class="showSubNav ? 'grid-rows-[1fr]' : 'grid-rows-[0fr] pointer-events-none'"
            class="hidden md:grid overflow-hidden transition-[grid-template-rows] duration-200 ease-out"
        >
            <div class="min-h-0 overflow-hidden">
                <div class="flex items-center justify-center gap-4 border-t border-slate-200/70 px-2 py-2.5 dark:border-white/10 text-sm font-medium text-slate-600 dark:text-slate-300">
                    <a href="{{ url('/urunler') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Ürünler</a>
                    <a href="{{ url('/koleksiyon/elektronik') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Elektronik</a>
                    <a href="{{ url('/koleksiyon/giyim') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Giyim</a>
                    <a href="{{ url('/koleksiyon/ev-yasam') }}" wire:navigate class="nav-underline transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Ev &amp; Yaşam</a>
                </div>
            </div>
        </nav>

        {{-- Arama popup: ikon ile açılır, ekran ortasında modal olarak belirir --}}
        <template x-teleport="body">
            <div id="header-search-modal"
                 x-show="searchOpen"
                 x-cloak
                 x-ref="searchModal"
                 x-transition.opacity
                 @click.self="searchOpen = false"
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
                <div @click="mobileOpen = false"
                     aria-hidden="true"
                     class="fixed inset-0 bg-slate-950/35 backdrop-blur-sm"></div>

                {{-- İçerik kartı: üstten açılan, yuvarlak köşeli cam kart --}}
                <div @click.stop
                     class="mx-4 mt-20 max-h-[calc(100dvh-7.5rem)] overflow-y-auto rounded-2xl border border-white/70 bg-white/92 p-4 shadow-2xl backdrop-blur-2xl dark:border-white/15 dark:bg-slate-900/92">
                    
                    {{-- Başlık + Kapat butonu --}}
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-lg font-semibold text-slate-900 dark:text-white">Menü</span>
                        <button type="button"
                                @click="mobileOpen = false"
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
                                    @click="$store.theme.toggle()"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                                <svg x-show="!$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                                </svg>
                                <svg x-show="$store.theme.dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" />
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