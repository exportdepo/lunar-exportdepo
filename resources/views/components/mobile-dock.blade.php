{{--
    Mobil alt navigasyon (dock) — yalnızca md:hidden görünür.
    Ana Sayfa, Ürünler, İstek Listesi (canlı rozetli), Sepet (buton + rozet), Hesabım.
    Sabit alt bar: fixed bottom-0 inset-x-0 (ekranın en altına tam genişlikte).
    İç grid: 5 eşit kolon, box-border px-2 pb-[calc(0.375rem+env(safe-area-inset-bottom))] pt-1.5, gap-0.5.
    Her öğe: min-h-[44px] min-w-0 w-full flex flex-col items-center justify-center.
    Badge'ler ikonun relative sarmalayıcısı içinde; etiketler truncate.
--}}
<div class="fixed bottom-0 inset-x-0 z-40 w-full max-w-full md:hidden [transform:translate3d(0,0,0)] will-change-transform" aria-hidden="false">
    <nav aria-label="Mobil alt navigasyon" class="w-full">
        <div class="liquid-glass grid grid-cols-5 items-center gap-0.5 rounded-none border-x-0 border-b-0 box-border px-2 pb-[calc(0.375rem+env(safe-area-inset-bottom))] pt-1.5">
            {{-- Ana Sayfa --}}
            <a href="{{ url('/') }}"
               wire:navigate
               class="motion-fast active:scale-95 relative flex flex-col items-center justify-center gap-0.5 rounded-full min-h-[44px] min-w-0 w-full text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Ana Sayfa">
                <span class="relative inline-flex items-center justify-center">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                </span>
                <span class="text-[10px] font-medium leading-tight whitespace-nowrap truncate max-w-full">Ana Sayfa</span>
            </a>

            {{-- Ürünler --}}
            <a href="{{ url('/urunler') }}"
               wire:navigate
               class="motion-fast active:scale-95 relative flex flex-col items-center justify-center gap-0.5 rounded-full min-h-[44px] min-w-0 w-full text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Ürünler">
                <span class="relative inline-flex items-center justify-center">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
                <span class="text-[10px] font-medium leading-tight whitespace-nowrap truncate max-w-full">Ürünler</span>
            </a>

            {{-- İstek Listesi (canlı rozetli Livewire bileşeni) --}}
            <livewire:storefront.mobile-dock-wishlist />

            {{-- Sepet (mobil-dock özel: sadece buton + rozet, çekmece Alpine store ile) --}}
            <livewire:storefront.mobile-dock-cart />

            {{-- Hesabım / Giriş --}}
            <a href="{{ auth()->check() ? url('/hesabim') : url('/giris') }}"
               wire:navigate
               class="motion-fast active:scale-95 relative flex flex-col items-center justify-center gap-0.5 rounded-full min-h-[44px] min-w-0 w-full text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="{{ auth()->check() ? 'Hesabım' : 'Giriş Yap' }}">
                <span class="relative inline-flex items-center justify-center">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </span>
                <span class="text-[10px] font-medium leading-tight whitespace-nowrap truncate max-w-full">{{ auth()->check() ? 'Hesabım' : 'Giriş' }}</span>
            </a>
        </div>
    </nav>
</div>
