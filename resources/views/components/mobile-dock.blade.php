{{--
    Mobil alt navigasyon (dock) — yalnızca md:hidden görünür.
    Ana Sayfa, Ürünler, İstek Listesi (canlı rozetli), Sepet (tam bileşen: rozet + çekmece), Hesabım.
    Yatay boşluk minimize; öğeler arası gap ile 320–375px'de taşma/yatay kaydırma yok.
    Dokunma hedefleri ≥44×44px (WCAG 2.5.5).
--}}
<div class="fixed bottom-0 left-0 right-0 z-40 md:hidden" aria-hidden="false">
    <nav aria-label="Mobil alt navigasyon" class="mx-auto max-w-7xl px-2 pb-3">
        <div class="liquid-glass flex items-center justify-between gap-1.5 rounded-full px-2.5 py-1.5">
            {{-- Ana Sayfa --}}
            <a href="{{ url('/') }}"
               wire:navigate
               class="motion-fast active:scale-95 flex flex-col items-center gap-0.5 rounded-full px-3 py-2 min-h-[44px] min-w-[44px] text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Ana Sayfa">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">Ana Sayfa</span>
            </a>

            {{-- Ürünler --}}
            <a href="{{ url('/urunler') }}"
               wire:navigate
               class="motion-fast active:scale-95 flex flex-col items-center gap-0.5 rounded-full px-3 py-2 min-h-[44px] min-w-[44px] text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Ürünler">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">Ürünler</span>
            </a>

            {{-- İstek Listesi (canlı rozetli Livewire bileşeni) --}}
            <livewire:storefront.mobile-dock-wishlist />

            {{-- Sepet (tam bileşen: rozet + çekmece + canlı bölge) — uniqueId='mobile' ile header'dan ayrı --}}
            <livewire:storefront.cart-indicator :unique-id="'mobile'" />

            {{-- Hesabım / Giriş --}}
            <a href="{{ auth()->check() ? url('/hesabim') : url('/giris') }}"
               wire:navigate
               class="motion-fast active:scale-95 flex flex-col items-center gap-0.5 rounded-full px-3 py-2 min-h-[44px] min-w-[44px] text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="{{ auth()->check() ? 'Hesabım' : 'Giriş Yap' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">{{ auth()->check() ? 'Hesabım' : 'Giriş' }}</span>
            </a>
        </div>
    </nav>
</div>
