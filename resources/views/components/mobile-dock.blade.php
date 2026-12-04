{{--
    Mobil alt navigasyon (dock) — yalnızca md:hidden görünür.
    Ana Sayfa, Ürünler, Sepet, Hesabım bağlantılarını içerir.
--}}
<div class="fixed bottom-0 left-0 right-0 z-50 md:hidden" aria-hidden="false">
    <nav aria-label="Mobil alt navigasyon" class="mx-auto max-w-7xl px-4 pb-3">
        <div class="liquid-glass flex items-center justify-around gap-1 rounded-full px-3 py-1.5">
            <a href="{{ url('/') }}"
               wire:navigate
               class="motion-fast active:scale-95 flex flex-col items-center gap-0.5 rounded-full px-2.5 py-1.5 text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Ana Sayfa">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">Ana Sayfa</span>
            </a>
            <a href="{{ url('/urunler') }}"
               wire:navigate
               class="motion-fast active:scale-95 flex flex-col items-center gap-0.5 rounded-full px-2.5 py-1.5 text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Ürünler">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">Ürünler</span>
            </a>
            <a href="{{ url('/sepet') }}"
               wire:navigate
               class="motion-fast active:scale-95 relative flex flex-col items-center gap-0.5 rounded-full px-2.5 py-1.5 text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="Sepet">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">Sepet</span>
            </a>
            <a href="{{ auth()->check() ? url('/hesabim') : url('/giris') }}"
               wire:navigate
               class="motion-fast active:scale-95 flex flex-col items-center gap-0.5 rounded-full px-2.5 py-1.5 text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
               aria-label="{{ auth()->check() ? 'Hesabım' : 'Giriş Yap' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="text-[10px] font-medium leading-tight">{{ auth()->check() ? 'Hesabım' : 'Giriş' }}</span>
            </a>
        </div>
    </nav>
</div>
