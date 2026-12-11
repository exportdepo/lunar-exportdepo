{{--
    Mobil alt navigasyon (dock) içindeki Sepet öğesi.
    Sade buton + rozet (çekmece Alpine $store.cartDrawer ile), ≥44×44px dokunma hedefi.
    Badge ikonun relative sarmalayıcısı içinde; etiket truncate.
--}}
<button type="button"
        @click="$store.cartDrawer.toggle()"
        aria-label="{{ $count > 0 ? 'Sepeti aç, '.$count.' ürün' : 'Sepeti aç' }}"
        class="motion-fast active:scale-95 relative flex flex-col items-center justify-center gap-0.5 rounded-full min-h-[44px] min-w-0 w-full text-slate-600 transition-colors hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400">
    <span class="relative inline-flex items-center justify-center">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
        @if ($count > 0)
            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-4 h-4 px-0.5 text-[9px] font-bold text-white bg-indigo-600 rounded-full">{{ $count }}</span>
        @endif
    </span>
    <span class="text-[10px] font-medium leading-tight whitespace-nowrap truncate max-w-full">Sepet</span>
</button>
