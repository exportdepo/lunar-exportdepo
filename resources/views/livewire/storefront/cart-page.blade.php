{{--
    Sepet sayfası (Phase 5a).

    Akış: satır listesi (görsel, ad, birim fiyat, adet stepper, satır toplamı,
    kaldır) + sağ sticky sipariş özeti (ara toplam, KDV, kargo, toplam, CTA).
    Adetleme: PDP ile aynı Alpine stepper desen. `updateQuantity` ve
    `removeLine` Livewire aksiyonları korunur. Reddedilen adetlerde (stok dışı)
    `cart` hata torbası `x-cart-alert` ile gösterilir ve stepper
    `cart-quantity-rejected` olayıyla sunucudaki adete geri döner.
--}}
<div class="overflow-x-clip">
    <section class="mx-auto max-w-5xl px-4 pt-4 pb-3 sm:px-6 sm:py-12 lg:px-8">
        <div class="mb-4 sm:mb-8 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">ExportDepo</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-4xl text-balance text-optical-lg">Sepetim</h1>
            </div>
            <a href="{{ url('/') }}" class="text-sm font-semibold text-indigo-600 transition-colors hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300">Alışverişe devam et</a>
        </div>

        @error('cart')
            <x-cart-alert id="cart-error" :message="$message" />
        @enderror

        {{-- Quantity rejection announcement (WCAG 2.1 AA 4.1.3) --}}
        <div id="cart-qty-announcement" role="status" aria-live="polite" aria-atomic="true" class="sr-only"></div>

        @if (empty($lines))
            <x-empty-state icon="🛒"
                           title="Sepetiniz boş"
                           description="Beğendiğiniz ürünleri sepete ekleyerek başlayabilirsiniz.">
                <x-button href="{{ url('/') }}" size="sm">Ürünleri keşfet</x-button>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 items-start gap-4 sm:gap-6 lg:gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                {{-- Satırlar --}}
                <ul class="min-w-0 space-y-2.5 sm:space-y-4">
                    @foreach ($lines as $line)
                        <li class="liquid-glass-card flex min-w-0 items-start gap-3 rounded-2xl p-3.5 sm:gap-4 sm:p-4" wire:key="cart-line-{{ $line['id'] }}">
                            {{-- 1. Çocuk: Sol Görsel --}}
                            <div class="h-20 w-20 sm:h-24 sm:w-24 shrink-0 overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                                @if ($line['image_url'])
                                    <img src="{{ $line['image_url'] }}"
                                         alt="{{ $line['name'] }}"
                                         loading="lazy"
                                         decoding="async"
                                         width="200"
                                         height="200"
                                         class="h-full w-full object-cover">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-4xl text-slate-300 dark:text-slate-600" aria-hidden="true">📦</span>
                                @endif
                            </div>

                            {{-- 2. Çocuk: Sağ İçerik Kapsayıcısı (iç sol blok + satır toplamı) --}}
                            <div class="min-w-0 flex-1 flex flex-col sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                {{-- İç Sol Blok --}}
                                <div class="min-w-0 flex-1">
                                    <h2 class="font-semibold leading-snug text-slate-900 dark:text-white text-balance line-clamp-2">{{ $line['name'] }}</h2>
                                    @if (! empty($line['options']))
                                        <p class="mt-0.5 break-words text-xs font-medium text-slate-500 dark:text-slate-400">{{ $line['options'] }}</p>
                                    @endif
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 tabular-nums">
                                        {{ number_format($line['unit_price'] / 100, 2, ',', '.') }} ₺ / adet
                                        <span class="text-xs text-slate-400">(KDV dahil)</span>
                                    </p>

                                    {{-- Adet stepper ve silme butonu: mutlaka iç sol bloğun altında kalsın --}}
                                    <div class="mt-3 flex items-center gap-2">
                                        {{-- Adet stepper: artırma/azaltma mantığı x-data
                                             metotlarında toplandı; tıklama ve ok tuşları aynı
                                             işlemi çağırır (WCAG 2.1.1). `x-model` ile giriş
                                             değeri Alpine durumuna bağlıdır; böylece yazılan
                                             değer +/- düğmelerini de doğru etkiler.
                                             `aria-valuenow` yalnızca gerçek bir sayı
                                             varken bildirilir; boş alan "1" olarak
                                             duyurulmamalı (WCAG 4.1.2). --}}
                                        <div x-data="{ qty: {{ (int) $line['quantity'] }}, increase() { this.qty = Math.min(99, (parseInt(this.qty) || 1) + 1); this.$wire.updateQuantity({{ $line['id'] }}, this.qty); }, decrease() { this.qty = Math.max(1, (parseInt(this.qty) || 1) - 1); this.$wire.updateQuantity({{ $line['id'] }}, this.qty); } }"
                                             x-on:cart-quantity-rejected.window="if ($event.detail.lineId === {{ $line['id'] }}) { qty = $event.detail.quantity; const ann = document.getElementById('cart-qty-announcement'); if (ann) { ann.textContent = 'Adet ' + $event.detail.quantity + ' olarak düzeltildi'; ann.removeAttribute('aria-hidden'); setTimeout(() => ann.setAttribute('aria-hidden', 'true'), 2000); } }"
                                             class="inline-flex h-11 shrink-0 items-stretch overflow-hidden rounded-xl border border-slate-300/80 bg-white/90 shadow-xs dark:border-white/15 dark:bg-slate-800/80 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/30">
                                            <button type="button"
                                                    @click="decrease()"
                                                    @keydown.down.prevent="decrease()"
                                                    :disabled="(parseInt(qty) || 1) <= 1"
                                                    aria-label="{{ $line['name'] }} adet azalt"
                                                    class="inline-flex h-full w-9 sm:w-10 shrink-0 items-center justify-center border-0 bg-transparent text-base font-medium text-slate-700 transition-colors hover:bg-slate-100 active:bg-slate-200/80 disabled:opacity-40 dark:text-slate-200 dark:hover:bg-white/10">−</button>
                                            <input type="number"
                                                   wire:key="cart-qty-{{ $line['id'] }}"
                                                   data-line-id="{{ $line['id'] }}"
                                                   x-model.number="qty"
                                                   value="{{ (int) $line['quantity'] }}"
                                                   min="1"
                                                   max="99"
                                                   role="spinbutton"
                                                   aria-valuemin="1"
                                                   aria-valuemax="99"
                                                   aria-valuenow="{{ (int) $line['quantity'] }}"
                                                   :aria-valuenow="qty !== null && qty !== '' && Number.isFinite(Number(qty)) ? Number(qty) : false"
                                                   @if ($errors->has('cart') && $rejectedLineId === (int) $line['id']) aria-describedby="cart-error" aria-invalid="true" @endif
                                                   @change="$wire.updateQuantity({{ $line['id'] }}, $event.target.value)"
                                                   aria-label="{{ $line['name'] }} adet"
                                                   class="h-full w-10 sm:w-12 min-w-0 appearance-none border-0 border-x border-slate-200/90 bg-transparent p-0 text-center text-sm font-semibold tabular-nums text-slate-900 focus:outline-none focus:ring-0 dark:border-white/10 dark:text-white [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" />
                                            <button type="button"
                                                    @click="increase()"
                                                     wire:loading.attr="disabled"
                                                    @keydown.up.prevent="increase()"
                                                    aria-label="{{ $line['name'] }} adet artır"
                                                    class="inline-flex h-full w-9 sm:w-10 shrink-0 items-center justify-center border-0 bg-transparent text-base font-medium text-slate-700 transition-colors hover:bg-slate-100 active:bg-slate-200/80 disabled:opacity-40 dark:text-slate-200 dark:hover:bg-white/10">+</button>
                                        </div>

                                        <button type="button"
                                                wire:click="removeLine({{ $line['id'] }})"
                                                 wire:loading.attr="disabled"
                                                title="Ürünü kaldır"
                                                aria-label="{{ $line['name'] }} ürününü kaldır"
                                                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl p-0 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 disabled:opacity-50 dark:text-slate-500 dark:hover:bg-rose-500/10 dark:hover:text-rose-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m-4 0h14" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- İç Sağ Blok: Satır Toplamı --}}
                                <div class="mt-2.5 shrink-0 text-base font-extrabold text-slate-900 dark:text-white tabular-nums sm:mt-0 sm:text-right">
                                    {{ number_format($line['total'] / 100, 2, ',', '.') }} ₺
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{-- Sticky özet --}}
                <aside class="liquid-glass-card min-w-0 p-4 sm:p-6 lg:sticky lg:top-32">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white text-optical-base">Sipariş özeti</h2>

                    <div class="mt-5 space-y-2 px-1 py-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">Ürünler (KDV hariç)</span>
                            <span class="font-semibold text-slate-900 dark:text-white tabular-nums">{{ number_format($subTotal / 100, 2, ',', '.') }} ₺</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">KDV</span>
                            <span class="font-semibold text-slate-900 dark:text-white tabular-nums">{{ number_format($taxTotal / 100, 2, ',', '.') }} ₺</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">Kargo</span>
                            <span class="font-semibold text-slate-900 dark:text-white tabular-nums">{{ $shippingTotal > 0 ? number_format($shippingTotal / 100, 2, ',', '.') . ' ₺' : 'Ücretsiz' }}</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-200 pt-3 dark:border-slate-700">
                            <span class="font-semibold text-slate-700 dark:text-slate-200">Toplam</span>
                            <span class="text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ number_format($total / 100, 2, ',', '.') }} ₺</span>
                        </div>
                    </div>

                    <x-button block href="{{ url('/checkout') }}" class="mt-6 motion-fast active:scale-95">Ödemeye geç</x-button>
                </aside>
            </div>
        @endif
    </section>
</div>
