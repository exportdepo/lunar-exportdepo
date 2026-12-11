{{--
    Mobil alt navigasyon (dock) içindeki İstek Listesi öğesi.
    Canlı rozet (wishlist-updated olayıyla güncellenir), wire:navigate, ≥44×44px dokunma hedefi.
    Badge ikonun relative sarmalayıcısı içinde; etiket truncate.
--}}
<a href="{{ url('/istek-listesi') }}"
   wire:navigate
   class="motion-fast active:scale-95 relative flex flex-col items-center justify-center gap-0.5 rounded-full min-h-[44px] min-w-0 w-full text-slate-600 transition-colors hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-400"
   aria-label="{{ $count > 0 ? 'İstek Listem, '.$count.' ürün' : 'İstek Listem' }}">
    <span class="relative inline-flex items-center justify-center">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="{{ $count > 0 ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 10-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
        </svg>
        @if ($count > 0)
            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-4 h-4 px-0.5 text-[9px] font-bold text-white bg-rose-500 rounded-full">{{ $count }}</span>
        @endif
    </span>
    <span class="text-[10px] font-medium leading-tight whitespace-nowrap truncate max-w-full">İstek Listesi</span>
</a>
