{{--
    ExportDepo sepet çekmecesi (Livewire) — Layout seviyesinde render edilir.
    `cart-updated` olayında hem satırlar hem başlık (Sepetim (N ürün)) otomatik yenilenir.
    header + mobile-dock butonları `$store.cartDrawer.toggle()` ile tetikler.

    Responsive davranış:
    - Mobil (< md): bottom-sheet (fixed bottom-20 inset-x-3 max-h-[68vh] rounded-2xl)
    - Masaüstü (>= md): sağdan kayan panel (inset-y-0 right-0 max-h-none w-full max-w-md rounded-none)
    - Masaüstünde alt toplamlar + CTA'lar en alta sabit (mt-auto shrink-0 border-t)
--}}
<div id="cart-drawer"
     x-data="{
         title: '{{ $title }}',
         init() {
             this.$watch('$store.cartDrawer.open', (open) => {
                 if (open) {
                     document.documentElement.classList.add('overflow-hidden');
                 } else {
                     document.documentElement.classList.remove('overflow-hidden');
                 }
             });
         }
     }"
     x-show="$store.cartDrawer.open"
     x-cloak
     @keydown.escape.window="$store.cartDrawer.hide()"
     class="fixed inset-0 z-50"
     role="dialog"
     aria-modal="true"
     aria-labelledby="cart-drawer-title"
     :aria-hidden="!$store.cartDrawer.open">

    {{-- Karartma katmanı: tıklanınca çekmece kapanır (mobilde mobile-dock erişilebilir kalsın) --}}
    <div x-show="$store.cartDrawer.open"
         x-transition.opacity
         @click="$store.cartDrawer.hide()"
         class="motion-fast fixed inset-0 bg-slate-900/60 z-[-1]"
         aria-hidden="true"></div>

    {{-- Responsive Panel:
         Mobil (< md): bottom-sheet — bottom-20 inset-x-3 max-h-[68vh] rounded-2xl
         Masaüstü (>= md): side drawer — inset-y-0 right-0 max-h-none w-full max-w-md rounded-none
         liquid-glass stilli: backdrop-blur-xl, ince beyaz kenarlık, gölge (proje stilleriyle uyumlu)
         İç yapı: flex flex-col h-full md:h-full
           - Başlık: shrink-0
           - İçerik: flex-1 overflow-y-auto min-h-0 (sadece ürün listesi)
           - Alt bar: shrink-0 mt-auto md:border-t (masaüstünde en alta sabit)
    --}}
    <div x-show="$store.cartDrawer.open"
         x-ref="panel"
         tabindex="-1"
         @keydown.escape.window="$store.cartDrawer.hide()"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-full md:translate-x-full"
         x-transition:enter-end="opacity-100 translate-y-0 md:translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 md:translate-x-0"
         x-transition:leave-end="opacity-0 translate-y-full md:translate-x-full"
         class="motion-normal fixed z-50 flex flex-col liquid-glass
                md:inset-y-0 md:right-0 md:left-auto md:bottom-0 md:max-h-none md:w-full md:max-w-md md:rounded-none
                bottom-20 inset-x-3 max-h-[68vh] rounded-2xl
                flex-col h-full md:h-full overflow-hidden">

        {{-- Üst sabit başlık + kapatma butonu (shrink-0) --}}
        <div class="flex items-center justify-between border-b border-slate-200/80 dark:border-white/10 px-5 py-4 md:px-6 shrink-0">
            <h2 id="cart-drawer-title" class="text-optical-base font-bold text-slate-900 dark:text-white" x-text="title"></h2>
            <button type="button"
                    @click="$store.cartDrawer.hide()"
                    aria-label="Sepeti kapat"
                    class="inline-flex h-10 w-10 min-h-[44px] min-w-[44px] items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white dark:focus-visible:ring-indigo-400 dark:focus-visible:ring-offset-slate-950">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Orta: yalnızca ürün satırlarının kaydırıldığı alan (flex-1 overflow-y-auto min-h-0) --}}
        <div class="flex-1 overflow-y-auto min-h-0 space-y-3 px-4 py-3 md:px-5">
            @if (empty($lines))
                <div class="flex flex-col items-center justify-center py-12 text-center">
                    <span class="text-5xl" aria-hidden="true">🛒</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900 dark:text-white">Sepetiniz şu an boş</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Alışverişe başlamak için ürünleri keşfedin.</p>
                    <x-button href="{{ url('/') }}" size="sm" class="mt-5">Alışverişe Başla</x-button>
                </div>
            @else
                <ul class="space-y-3">
                    @foreach ($lines as $line)
                        <li>
                            <div class="liquid-glass-card flex items-center justify-between gap-3 p-3.5 rounded-2xl">
                                {{-- Sol alan: Ürün adı, varyant, adet --}}
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $line['name'] }}</p>
                                    @if (! empty($line['options']))
                                        <p class="mt-0.5 truncate text-xs opacity-80 text-slate-500 dark:text-slate-400">{{ $line['options'] }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $line['quantity'] }} adet</p>
                                </div>

                                {{-- Sağ alan: Fiyat + Silme butonu --}}
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-semibold text-slate-900 dark:text-white whitespace-nowrap shrink-0">
                                        {{ number_format($line['total'] / 100, 2, ',', '.') }} ₺
                                    </span>
                                    <button type="button"
                                            wire:click="removeLine({{ $line['id'] }})"
                                            wire:loading.attr="disabled"
                                            wire:key="cart-drawer-remove-{{ $line['id'] }}"
                                            title="Ürünü kaldır"
                                            aria-label="{{ $line['name'] }} ürününü kaldır"
                                            class="inline-flex h-10 w-10 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 dark:text-slate-500 dark:hover:bg-rose-500/10 dark:hover:text-rose-400">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m-4 0h14" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Alt: sabit toplamlar ve CTA'lar (shrink-0, masaüstünde mt-auto ile en alta sabit) --}}
        @if (!empty($lines))
        <div class="shrink-0 border-t border-slate-200/80 dark:border-white/10 mt-auto md:border-t px-5 py-4 md:px-6 md:py-5 space-y-4">
            {{-- Toplam satırları --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-slate-600 dark:text-slate-400">Ara toplam (KDV hariç)</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ number_format($subTotal / 100, 2, ',', '.') }} ₺</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-600 dark:text-slate-400">KDV</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ number_format($taxTotal / 100, 2, ',', '.') }} ₺</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-200/70 dark:border-white/10">
                    <span class="font-semibold text-slate-700 dark:text-slate-200">Toplam</span>
                    <span class="text-base font-bold text-slate-900 dark:text-white">{{ number_format($total / 100, 2, ',', '.') }} ₺</span>
                </div>
            </div>

            {{-- CTA'lar --}}
            <div class="grid grid-cols-2 gap-3 pt-1">
                <x-button variant="outline" size="sm" href="{{ url('/sepet') }}" class="min-h-[44px]">Sepeti Gör</x-button>
                <x-button size="sm" href="{{ url('/checkout') }}" class="min-h-[44px]">Ödemeye Geç</x-button>
            </div>
        </div>
        @endif

        {{-- Canlı bölge: ürün sayısı değiştiğinde ekran okuyucu duyurur (WCAG 4.1.3) --}}
        <div id="cart-live-region-drawer" role="status" aria-live="polite" class="sr-only">
            @if ($cartAnnouncement !== null)
                <span>{{ $cartAnnouncement }}</span>
            @endif
        </div>
    </div>
</div>