{{--
    ExportDepo footer bileşeni — Spatial Koyu Cam (liquid-glass) tasarım dili.

    Katmanlar (yukarıdan aşağıya):
    - Güven bandı: 4 hizmet rozeti (hızlı teslimat, güvenli ödeme, iade, destek) — .liquid-glass-card Bento yüzeyleri.
    - Üst Bento satırı: Bülten aboneliği + Sipariş Takibi yan yana — .liquid-glass-card yüzeyleri.
    - Orta Bento ızgarası: Marka/İletişim/Sosyal, Kategoriler, Kurumsal, Hesabım — .liquid-glass-card yüzeyleri.
    - Alt bant: telif + ödeme yöntemi rozetleri (Stripe koşullu, Kapıda Ödeme, Türkiye — TRY).

    Düzen:
    - Dış sarmalayıcı: mobilde mobile-dock ile çakışmayı önlemek için pb-24 md:pb-8.
    - İçerik header.blade.php ile birebir aynı genişlikte (mx-auto max-w-7xl px-4 sm:px-6 lg:px-8)
      yüzen cam kapsül (.liquid-glass rounded-3xl) içinde.
--}}
<footer class="mt-4 pb-24 md:pb-8">
    {{-- Yüzen cam kapsül: header ile aynı max-w-7xl ve padding değerleri --}}
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="liquid-glass rounded-3xl overflow-hidden">
            {{-- Güven bandı: .liquid-glass-card Bento yüzeyleri --}}
            <div class="p-4 sm:p-6 lg:p-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- Hızlı Teslimat --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5 flex items-start gap-3">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">Hızlı Teslimat</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Tüm siparişlerde özenli kargo</p>
                        </div>
                    </div>

                    {{-- Güvenli Ödeme --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5 flex items-start gap-3">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">Güvenli Ödeme</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Bilgileriniz SSL ile korunur</p>
                        </div>
                    </div>

                    {{-- 14 Gün İade --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5 flex items-start gap-3">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v1M3 10l4-4M3 10l4 4" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">14 Gün İade</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Koşulsuz iade garantisi</p>
                        </div>
                    </div>

                    {{-- 7/24 Destek --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5 flex items-start gap-3">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">7/24 Destek</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Sorularınızda yanınızdayız</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Üst Bento satırı: Bülten + Sipariş Takibi yan yana --}}
            <div class="border-t border-white/20 dark:border-white/10 px-4 sm:px-6 lg:px-8 pb-6 lg:pb-8">
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-6">
                    {{-- Bülten Kartı --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Fırsatlardan ilk siz haberdar olun</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Yeni ürünler, indirimler ve kampanyalar e-postanızda.</p>
                        <livewire:storefront.newsletter-subscription />
                    </div>

                    {{-- Sipariş Takibi Kartı --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-6">
                        <h4 class="mb-3 text-sm font-semibold text-slate-900 dark:text-white">Sipariş Takibi</h4>
                        <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">Sipariş durumunu referans kodunuzla sorgulayın.</p>
                        <form x-data="{ reference: '' }"
                              @submit.prevent="
                                  const ref = reference.trim();
                                  if (ref) {
                                      if (window.Livewire && window.Livewire.navigate) {
                                          window.Livewire.navigate('{{ url('/siparis') }}/' + encodeURIComponent(ref));
                                      } else {
                                          window.location = '{{ url('/siparis') }}/' + encodeURIComponent(ref);
                                      }
                                  }
                              "
                              class="flex gap-2">
                            <label for="order-reference" class="sr-only">Sipariş referans kodu</label>
                            <input id="order-reference"
                                   x-model="reference"
                                   type="text"
                                   placeholder="Referans kodu"
                                   class="block h-11 w-full min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/30">
                            <x-button type="submit" size="sm" class="h-11 shrink-0">Sorgula</x-button>
                        </form>
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Referans kodunuz sipariş onay e-postanızda bulunur.</p>
                    </div>
                </div>
            </div>

            {{-- Orta Bento ızgarası: 4 sütun dengeli --}}
            <div class="p-4 sm:p-6 lg:p-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-[1.35fr_1fr_1fr_1fr] lg:gap-6">
                    {{-- 1. Sütun: Marka, İletişim ve Sosyal Kanallar --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5 space-y-6">
                        {{-- Logo ve Slogan --}}
                        <div>
                            <a href="{{ url('/') }}" wire:navigate aria-label="ExportDepo ana sayfa" class="flex items-center gap-3 group">
                                <img src="{{ asset('images/sitelogo.png') }}" alt="ExportDepo" class="h-8 sm:h-9 w-auto max-w-[160px] object-contain shrink-0" loading="lazy" />
                                <span class="sr-only">ExportDepo</span>
                            </a>
                            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400 leading-relaxed">Teknoloji ve E-Ticarette Güvenilir Çözüm Ortağınız</p>
                        </div>

                        {{-- İletişim Bilgileri --}}
                        <div class="space-y-3 text-sm text-slate-500 dark:text-slate-400">
                            <address class="not-italic space-y-2">
                                <div class="flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 mt-0.5 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Merkez, 670 Sk. 2b, 34200 Bağcılar / İstanbul</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 mt-0.5 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                    <div>
                                        <a href="tel:+905525286153" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">0552 528 61 53</a>
                                        <span class="mx-2 text-slate-300 dark:text-slate-600">•</span>
                                        <a href="https://wa.me/905525286153" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp üzerinden yazın" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">WhatsApp</a>
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 mt-0.5 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Pzt – Cmt: 08:30 – 19:00</span>
                                </div>
                            </address>
                        </div>

                        {{-- Sosyal Medya --}}
                        <div class="flex items-center gap-3 pt-2">
                            <span class="text-xs font-medium text-slate-400 dark:text-slate-500 uppercase tracking-wide">Bizi Takip Edin</span>
                            <div class="flex items-center gap-2">
                                <a href="https://instagram.com/exportdepo_" target="_blank" rel="noopener noreferrer" aria-label="Instagram'da takip et" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition-all hover:bg-indigo-500 hover:text-white dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-indigo-500 dark:hover:text-white" title="Instagram">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                </a>
                                <a href="https://youtube.com/@exportdepo" target="_blank" rel="noopener noreferrer" aria-label="YouTube'da takip et" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition-all hover:bg-rose-600 hover:text-white dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-rose-600 dark:hover:text-white" title="YouTube">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                </a>
                                <a href="https://facebook.com/exportdepo.store" target="_blank" rel="noopener noreferrer" aria-label="Facebook'ta takip et" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition-all hover:bg-blue-600 hover:text-white dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-blue-600 dark:hover:text-white" title="Facebook">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                </a>
                                <a href="https://linkedin.com/in/mustafa-parlak-954175288" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn'de takip et" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition-all hover:bg-blue-700 hover:text-white dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-blue-700 dark:hover:text-white" title="LinkedIn">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Sütun: Kategoriler --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5">
                        <div x-data="{ open: false }" class="space-y-3">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    class="flex min-h-11 w-full items-center justify-between text-left text-sm font-semibold text-slate-900 dark:text-white md:min-h-0 md:cursor-default md:pointer-events-none">
                                <span>Kategoriler</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 transition-transform duration-200 md:hidden" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <ul :class="open ? 'block' : 'hidden md:block'" class="mt-2 space-y-2 text-sm md:mt-0">
                                <li><a href="{{ url('/urunler') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Tüm Ürünler</a></li>
                                <li><a href="{{ url('/koleksiyon/elektronik') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Elektronik</a></li>
                                <li><a href="{{ url('/koleksiyon/giyim') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Giyim</a></li>
                                <li><a href="{{ url('/koleksiyon/ev-yasam') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Ev &amp; Yaşam</a></li>
                            </ul>
                        </div>
                    </div>

                    {{-- 3. Sütun: Kurumsal --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5">
                        <div x-data="{ open: false }" class="space-y-3">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    class="flex min-h-11 w-full items-center justify-between text-left text-sm font-semibold text-slate-900 dark:text-white md:min-h-0 md:cursor-default md:pointer-events-none">
                                <span>Kurumsal</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 transition-transform duration-200 md:hidden" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <ul :class="open ? 'block' : 'hidden md:block'" class="mt-2 space-y-2 text-sm md:mt-0">
                                <li><a href="{{ url('/hakkimizda') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Hakkımızda</a></li>
                                <li><a href="{{ url('/iletisim') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">İletişim</a></li>
                                <li><a href="{{ url('/gizlilik') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Gizlilik ve KVKK</a></li>
                                <li><a href="{{ url('/iade-degisim') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">İade ve Değişim</a></li>
                                <li><a href="{{ url('/sss') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Sıkça Sorulan Sorular</a></li>
                            </ul>
                        </div>
                    </div>

                    {{-- 4. Sütun: Hesabım --}}
                    <div class="liquid-glass-card rounded-2xl p-4 sm:p-5">
                        <div x-data="{ open: false }" class="space-y-3">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    class="flex min-h-11 w-full items-center justify-between text-left text-sm font-semibold text-slate-900 dark:text-white md:min-h-0 md:cursor-default md:pointer-events-none">
                                <span>Hesabım</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 transition-transform duration-200 md:hidden" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <ul :class="open ? 'block' : 'hidden md:block'" class="mt-2 space-y-2 text-sm md:mt-0">
                                <li><a href="{{ url('/sepet') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Sepetim</a></li>
                                <li><a href="{{ url('/istek-listesi') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">İstek Listem</a></li>
                                @auth
                                    <li><a href="{{ url('/hesabim') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Hesabım</a></li>
                                    <li><a href="{{ url('/hesabim/siparislerim') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Siparişlerim</a></li>
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400 text-left w-full">Çıkış Yap</button>
                                        </form>
                                    </li>
                                @else
                                    <li><a href="{{ url('/giris') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Giriş Yap</a></li>
                                    <li><a href="{{ url('/kayit') }}" wire:navigate class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">Üye Ol</a></li>
                                @endauth
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Alt bant: telif + ödeme yöntemleri --}}
            <div class="border-t border-white/20 dark:border-white/10 px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center sm:pt-4">
                    <span class="text-xs text-slate-500 dark:text-slate-400">© {{ date('Y') }} ExportDepo. Tüm hakları saklıdır.</span>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                        @php
                            // Checkout ile aynı anahtarlar: Stripe tam yapılandırılmadıysa
                            // rozet gösterilmez, yalnızca gerçekten kullanılabilen yöntem listelenir.
                            $stripeEnabled = filled(config('lunar.payments.types.stripe.secret'))
                                && filled(config('services.stripe.webhook_secret'));
                        @endphp
                        @if ($stripeEnabled)
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white/50 px-2 py-1 dark:border-slate-700 dark:bg-slate-800/50">💳 Kart ile Ödeme (Stripe)</span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white/50 px-2 py-1 dark:border-slate-700 dark:bg-slate-800/50">💵 Kapıda Ödeme</span>
                        <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white/50 px-2 py-1 dark:border-slate-700 dark:bg-slate-800/50">🇹🇷 Türkiye — TRY</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>