import './bootstrap';

/**
 * Tema tercihini uygular ve senkronize eder.
 * - localStorage'dan 'dark'/'light' okur (gizli modda erişilemezse hata yakalar)
 * - Alpine store varsa store.dark ile başlar, yoksa <html class="dark"> ile başlar
 * - <html> sınıfını ve varsa Alpine store'u günceller
 * - dark durumu döndürür
 */
function applySavedTheme() {
    // Alpine store henüz oluşturulmamış olabilir; varsa onun dark değerini başlangıç olarak al
    const store = window.Alpine?.store?.('theme');
    let dark = store?.dark ?? document.documentElement.classList.contains('dark');

    try {
        const saved = localStorage.getItem('theme');
        if (saved === 'dark' || saved === 'light') {
            dark = saved === 'dark';
        }
    } catch (error) {
        // localStorage erişilemezse (gizli mod vb.) mevcut dark değerini koru
    }

    document.documentElement.classList.toggle('dark', dark);

    if (store) {
        store.dark = dark;
    }

    return dark;
}

/**
 * wire:navigate sayfa geçişlerinde tema sınıfını yeniden uygula.
 * Livewire <head>'i yeniden değerlendirmediği için inline FOUC scripti
 * tekrar çalışmaz; bu dinleyici yeni sayfada dark sınıfını ve store durumunu geri yükler.
 */
document.addEventListener('livewire:navigated', applySavedTheme);

/**
 * Sekmeler arası tema senkronizasyonu.
 * Başka bir sekmede tema değiştiğinde (localStorage 'theme' anahtarı değiştiğinde)
 * bu sekmede de applySavedTheme() çalışarak dark sınıfı ve store durumu güncellenir.
 */
window.addEventListener('storage', (event) => {
    if (event.key === 'theme') {
        applySavedTheme();
    }
});

/**
 * Alpine.js entegrasyonu
 * ---------------------------------------------------------------------------
 * Livewire 3, Alpine.js'i kendi paketi içinde taşır ve `window.Alpine` olarak
 * sunar; zaten bir Alpine örneği varsa "Detected multiple instances of Alpine
 * running" uyarısı verip kendi kopyasıyla üzerine yazar. Bu yüzden ikinci bir
 * Alpine kopyası (ör. `npm install alpinejs` + `Alpine.start()`) başlatmak
 * yerine Livewire'ın Alpine örneğine `alpine:init` olayı üzerinden kayıt
 * oluyoruz. Bu, Livewire tabanlı paketlerin (Filament vb.) kullandığı yaklaşımdır.
 *
 * Not: Livewire'ın `@livewireScripts` direktifi Alpine'ı da her sayfada yükler;
 * bu yüzden saf Blade sayfalarında da Alpine kullanılabilir.
 */
document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    if (!Alpine) {
        return;
    }

    /**
     * Odaklanabilir öğe seçicisi.
     *
     * `disabled` öğeler ve `tabindex="-1"` taşıyanlar (odaklanamaz) listeden
     * çıkarılır; `type="hidden"` girdiler zaten odaklanamaz.
     */
    const focusableSelector = [
        'button:not([disabled])',
        '[href]:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(', ');

    /**
     * Görünür odaklanabilir öğeleri listeler.
     *
     * `getClientRects()` kullanılır (offsetParent `position: fixed` öğelerde
     * yanıltıcı biçimde `null` döner). `display: none` öğelerin rect listesi
     * boş olduğu için zaten elenir.
     */
    const getFocusableElements = (container) => {
        if (!container) {
            return [];
        }

        return Array.from(container.querySelectorAll(focusableSelector))
            .filter((element) => element.getClientRects().length > 0);
    };

    /**
     * Odak tuzağı (focus trap) oluşturur.
     *
     * WCAG 2.1.1 (Keyboard) ve 2.4.3 (Focus Order): modal katman açıkken
     * Tab/Shift+Tab o katmanın içinde döngüde kalmalıdır.
     *
     * Odaklanabilir öğeler her Tab tuşunda yeniden hesaplanır: Alpine
     * geçiş animasyonları ve Livewire'ın DOM morph işlemleri (ör. sepet
     * satırı silinince) ilk/son öğeyi değiştirebilir.
     */
    const createFocusTrap = (container) => {
        const handler = (event) => {
            if (event.key !== 'Tab') {
                return;
            }

            const focusable = getFocusableElements(container);

            if (!focusable.length) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            const active = document.activeElement;

            // Odak katmanın dışına kaçtıysa ya da katmanın kendisindeyse
            // (tabindex="-1" taşıyan panel) ilk/son odaklanabilir öğeye al.
            if (!container.contains(active) || !focusable.includes(active)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();

                return;
            }

            if (event.shiftKey && active === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && active === last) {
                event.preventDefault();
                first.focus();
            }
        };

        container.addEventListener('keydown', handler);

        return {
            release() {
                container.removeEventListener('keydown', handler);
            },
        };
    };

    /**
     * Hangi katmanın odak tuzağının etkin olduğunu tutar.
     *
     * Birden fazla katman (arama modalı + mobil menü + sepet çekmecesi) aynı
     * anda açılabilir. Odak geri yüklemesini yalnızca en üstteki katman
     * yapmalıdır; aksi halde kapanan alt katman, üst katmanın odakını çalar.
     */
    let activeTrapOwner = null;

    /**
     * Odak geri yükleme yardımcısı (WCAG 2.4.3).
     *
     * @param {HTMLElement|null} target  Odakın döneceği tetikleyici öğe.
     * @param {string|null} fallbackSelector  Tetikleyici Livewire tarafından
     *                                        yeniden çizildiyse kullanılacak yedek seçici.
     */
    const restoreFocus = (target, fallbackSelector = null) => {
        const element = target?.isConnected
            ? target
            : (fallbackSelector ? document.querySelector(fallbackSelector) : null);

        element?.focus();
    };

    /**
     * Karanlık tema tercihi.
     * Doğruluk kaynağı `<html class="dark">` sınıfıdır; seçim localStorage'da
     * kalıcılaştırılır. `components/layouts/app.blade.php` içindeki inline
     * script, sayfa boyanmadan önce sınıfı uygular (FOUC engeli).
     *
     * `applySavedTheme()` yardımcı fonksiyonu ile wire:navigate geçişlerinde ve
     * sekmeler arası depolama olayında tema sınıfı ve store durumu senkronize edilir.
     */
    Alpine.store('theme', {
        dark: applySavedTheme(),

        toggle() {
            this.dark = !this.dark;

            document.documentElement.classList.toggle('dark', this.dark);

            try {
                localStorage.setItem('theme', this.dark ? 'dark' : 'light');
            } catch (error) {
                // localStorage kullanılamıyorsa (gizli mod vb.) sessizce devam et.
            }
        },

        /**
         * Tema durumunu localStorage ve <html> sınıfı ile yeniden senkronize eder.
         * wire:navigate sonrası veya depolama olayında çağrılabilir.
         */
        sync() {
            this.dark = applySavedTheme();
        },
    });

    /**
     * Sepet çekmecesi (drawer) durumu.
     * Header'daki sepet düğmesi ile `components/cart-drawer.blade.php` kabuğu
     * arasında ortak durumdur. Global store seçilmesiyle durum, Livewire'ın
     * DOM morph işlemlerinden etkilenmez ve her iki bileşen aynı kaynağı okur.
     */
    Alpine.store('cartDrawer', {
        open: false,

        /**
         * Çekmeceyi açan düğme. Çekmece kapanınca odak buraya geri döner
         * (WCAG 2.4.3 — Focus Order).
         */
        trigger: null,

        show(trigger = null) {
            this.trigger = trigger ?? document.activeElement;
            this.open = true;
        },

        hide() {
            this.open = false;
        },

        toggle(trigger = null) {
            if (this.open) {
                this.hide();

                return;
            }

            this.show(trigger);
        },
    });

    /**
     * Header bileşeni durumu ve davranışları.
     * - mobileOpen: mobil hamburger menüsü
     * - searchOpen: arama modalı
     * - focus trap: açılan katmanlarda Tab odağı katman içinde tutulur ve
     *   kapanışta odak tetikleyici düğmeye geri verilir (WCAG 2.4.3).
     */
    Alpine.data('header', () => ({
        mobileOpen: false,
        searchOpen: false,
        showSubNav: true,
        lastScrollY: 0,
        scrollLockedUntil: 0,

        _searchTrap: null,
        _mobileTrap: null,
        _searchRestoreTarget: null,
        _mobileRestoreTarget: null,
        _searchActive: false,
        _mobileActive: false,

        init() {
            this.$watch('searchOpen', (open) => {
                if (open) {
                    this.activateSearchModal();
                } else {
                    this.deactivateSearchModal();
                }
            });

            this.$watch('mobileOpen', (open) => {
                if (open) {
                    this.activateMobileMenu();
                } else {
                    this.deactivateMobileMenu();
                }
            });

            // Sepet çekmecesi açılırken header'daki diğer katmanlar kapanır:
            // aksi halde mobil menünün odak tuzağı açık kalır ve çekmece
            // kapandığında odak yanlış yere döner.
            this.$watch('$store.cartDrawer.open', (open) => {
                if (open) {
                    this.mobileOpen = false;
                    this.searchOpen = false;
                }
            });
        },

        /**
         * Pencere kaydırmasına göre alt navigasyon satırını göster/gizle.
         * Hem masaüstü hem mobilde çalışır (genişlik kısıtı yok).
         * - Sayfa en üstteyken (y <= 16) her zaman görünür.
         * - Eşiğin üzerindeki küçük titreşimler yoksayılır (|delta| > 6).
         * - Aşağı kaydırmada (y - lastY > 6 ve y > 48) kapatılır.
         * - Yukarı kaydırmada (lastY - y > 6) açılır.
         * - livewire:navigated ile sayfa değişiminde sıfırlanır.
         */
        handleScroll() {
            const y = Math.max(window.scrollY || 0, document.documentElement.scrollTop || 0);
            const now = Date.now();

            if (now < this.scrollLockedUntil) {
                this.lastScrollY = y;
                return;
            }

            if (y <= 16) {
                this.showSubNav = true;
                this.lastScrollY = y;
                return;
            }

            const delta = y - this.lastScrollY;

            if (Math.abs(delta) < 6) {
                return;
            }

            if (delta > 6 && y > 48 && this.showSubNav) {
                this.showSubNav = false;
                this.scrollLockedUntil = now + 260;
            } else if (delta < -6 && !this.showSubNav) {
                this.showSubNav = true;
                this.scrollLockedUntil = now + 260;
            }

            this.lastScrollY = y;
        },

        /**
         * Livewire sayfa geçişinde scroll durumunu sıfırla.
         */
        onLivewireNavigated() {
            this.lastScrollY = 0;
            this.showSubNav = true;
        },

        /**
         * Arama modalı açılır: odak tuzağı kurulur ve odak arama alanına alınır.
         */
        activateSearchModal() {
            this._searchRestoreTarget = this.$refs.searchTrigger ?? document.activeElement;
            this._searchActive = true;

            this.$nextTick(() => {
                // Arada kapatıldıysa tuzak kurulmaz.
                if (!this._searchActive) {
                    return;
                }

                const modal = this.$refs.searchModal;

                if (!modal) {
                    return;
                }

                this._searchTrap = createFocusTrap(modal);
                activeTrapOwner = 'search';
                this.$refs.searchInput?.focus();
            });
        },

        /**
         * Arama modalı kapanır: tuzak serbest bırakılır, odak tetikleyiciye döner.
         */
        deactivateSearchModal() {
            this._searchActive = false;

            this._searchTrap?.release();
            this._searchTrap = null;

            const target = this._searchRestoreTarget;
            this._searchRestoreTarget = null;

            if (activeTrapOwner !== 'search') {
                return;
            }

            activeTrapOwner = null;
            restoreFocus(target, '#search-trigger-button');
        },

        /**
         * Mobil menü açılır: odak tuzağı kurulur ve odak menünün ilk
         * bağlantısına alınır.
         */
        activateMobileMenu() {
            this._mobileRestoreTarget = this.$refs.mobileTrigger ?? document.activeElement;
            this._mobileActive = true;

            this.$nextTick(() => {
                // Arada kapatıldıysa tuzak kurulmaz.
                if (!this._mobileActive) {
                    return;
                }

                const menu = this.$refs.mobileMenu;

                if (!menu) {
                    return;
                }

                this._mobileTrap = createFocusTrap(menu);
                activeTrapOwner = 'mobile';
                menu.querySelector('a, button')?.focus();
            });
        },

        /**
         * Mobil menü kapanır: tuzak serbest bırakılır, odak hamburger düğmesine döner.
         */
        deactivateMobileMenu() {
            this._mobileActive = false;

            this._mobileTrap?.release();
            this._mobileTrap = null;

            const target = this._mobileRestoreTarget;
            this._mobileRestoreTarget = null;

            if (activeTrapOwner !== 'mobile') {
                return;
            }

            activeTrapOwner = null;
            restoreFocus(target, '#mobile-menu-trigger');
        },
    }));

    /**
     * Sepet çekmecesi (drawer) bileşeni.
     * - focus trap: drawer açıldığında klavyeyi drawer içinde tutar
     * - kapanışta odak tetikleyici sepet düğmesine geri döner
     */
    Alpine.data('cartDrawer', () => ({
        _trap: null,
        _restoreTarget: null,
        _active: false,

        init() {
            this.$watch('$store.cartDrawer.open', (open) => {
                if (open) {
                    this.activate();
                } else {
                    this.deactivate();
                }
            });
        },

        /**
         * Çekmece açılır: odak tuzağı kurulur ve odak panele alınır.
         * Panel `tabindex="-1"` taşıdığı için ekran okuyucu diyalog adını
         * ("Sepetim") duyurabilir.
         */
        activate() {
            this._restoreTarget = this.$store.cartDrawer.trigger ?? document.activeElement;
            this._active = true;

            this.$nextTick(() => {
                // Arada kapatıldıysa tuzak kurulmaz.
                if (!this._active) {
                    return;
                }

                const panel = this.$refs.panel;

                if (!panel) {
                    return;
                }

                this._trap = createFocusTrap(panel);
                activeTrapOwner = 'cartDrawer';
                panel.focus();
            });
        },

        /**
         * Çekmece kapanır: tuzak serbest bırakılır, odak sepet düğmesine döner.
         */
        deactivate() {
            this._active = false;

            this._trap?.release();
            this._trap = null;

            const target = this._restoreTarget;
            this._restoreTarget = null;

            if (activeTrapOwner !== 'cartDrawer') {
                return;
            }

            activeTrapOwner = null;
            restoreFocus(target, '#cart-trigger-button');
            this.$store.cartDrawer.trigger = null;
        },
    }));

    /**
     * Storefront sıralama dropdown bileşeni.
     * - Klavye navigasyonu: ArrowDown, ArrowUp, Enter, Space, Escape, Tab
     * - role="listbox" / role="option" + aria-selected yönetimi
     * - Tetikleyici buton odak yönetimi
     * - @click.outside / @keydown.escape.window ile kapanış
     */
    Alpine.data('storefrontSortDropdown', () => ({
        open: false,
        highlightedIndex: -1,
        currentSortBy: '',

        init() {
            // Seçili sıralama değerini Blade'den alır (data atributundan)
            this.currentSortBy = this.$el.dataset.sortBy ?? 'default';

            this.$watch('open', (value) => {
                if (value) {
                    this.highlightedIndex = this.getOptions().findIndex(
                        (opt) => opt.dataset.value === this.currentSortBy
                    );
                } else {
                    this.highlightedIndex = -1;
                }
            });
        },

        getOptions() {
            return this.$refs.menu?.querySelectorAll('[role="option"]') ?? [];
        },

        highlightNext() {
            const options = this.getOptions();
            if (options.length === 0) return;
            this.highlightedIndex = Math.min(this.highlightedIndex + 1, options.length - 1);
            this.updateHighlight();
        },

        highlightPrev() {
            const options = this.getOptions();
            if (options.length === 0) return;
            this.highlightedIndex = Math.max(this.highlightedIndex - 1, 0);
            this.updateHighlight();
        },

        updateHighlight() {
            const options = this.getOptions();
            options.forEach((opt, i) => {
                opt.setAttribute('aria-selected', i === this.highlightedIndex);
                if (i === this.highlightedIndex) {
                    opt.focus({ preventScroll: true });
                }
            });
        },

        selectHighlighted() {
            const options = this.getOptions();
            if (this.highlightedIndex >= 0 && options[this.highlightedIndex]) {
                options[this.highlightedIndex].click();
            }
        },

        handleKeydown(event) {
            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    this.highlightNext();
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    this.highlightPrev();
                    break;
                case 'Enter':
                case ' ':
                    event.preventDefault();
                    this.selectHighlighted();
                    break;
                case 'Escape':
                    this.open = false;
                    this.$refs.trigger?.focus();
                    break;
                case 'Tab':
                    this.open = false;
                    break;
            }
        },
    }));

    /**
     * Hero Carousel bileşeni.
     * - Sıfır harici bağımlılık, yalnızca Alpine.js + CSS transition.
     * - WCAG 2.2.2 (Pause, Stop, Hide): duraklat/oynat kontrolü.
     * - prefers-reduced-motion: otomatik geçiş kapalı, geçişler anlık.
     * - Klavye: ArrowLeft/ArrowRight, Tab sırası.
     * - Dokunmatik: 40px+ yatay kaydırma ile slayt değiştirme.
     * - wire:navigate sızıntı önleme: destroy() içinde timer temizliği.
     */
    Alpine.data('heroCarousel', (total = 1, intervalMs = 6000) => ({
        activeIndex: 0,
        total: Math.max(1, Number(total) || 1),
        intervalMs: Math.max(3000, Number(intervalMs) || 6000),
        paused: false,
        interacting: false,
        reducedMotion: false,
        _timer: null,
        _touchStartX: null,

        init() {
            // prefers-reduced-motion medya sorgusu
            const mediaQuery = window.matchMedia?.('(prefers-reduced-motion: reduce)');
            this.reducedMotion = mediaQuery?.matches ?? false;

            if (this.reducedMotion) {
                this.paused = true;
            } else if (this.total > 1) {
                this.startTimer();
            }

            // Medya sorgusu dinamik değişirse (nadiren) tepki ver
            mediaQuery?.addEventListener?.('change', (e) => {
                this.reducedMotion = e.matches;
                if (this.reducedMotion) {
                    this.paused = true;
                    this.stopTimer();
                } else if (!this.paused && !this.interacting && this.total > 1) {
                    this.startTimer();
                }
            });
        },

        destroy() {
            this.stopTimer();
        },

        startTimer() {
            this.stopTimer();
            if (this.total <= 1 || this.paused || this.reducedMotion) {
                return;
            }
            this._timer = setInterval(() => this.next(), this.intervalMs);
        },

        stopTimer() {
            if (this._timer) {
                clearInterval(this._timer);
                this._timer = null;
            }
        },

        next() {
            if (this.total <= 1) return;
            this.activeIndex = (this.activeIndex + 1) % this.total;
            this.startTimer();
        },

        prev() {
            if (this.total <= 1) return;
            this.activeIndex = (this.activeIndex - 1 + this.total) % this.total;
            this.startTimer();
        },

        goTo(index) {
            const target = Math.max(0, Math.min(this.total - 1, Number(index) || 0));
            if (target === this.activeIndex) return;
            this.activeIndex = target;
            this.startTimer();
        },

        togglePause() {
            this.paused = !this.paused;
            if (this.paused) {
                this.stopTimer();
            } else if (!this.reducedMotion && this.total > 1) {
                this.startTimer();
            }
        },

        pauseForInteraction() {
            if (this.paused || this.reducedMotion) return;
            this.interacting = true;
            this.stopTimer();
        },

        resumeAfterInteraction() {
            if (this.paused || this.reducedMotion) return;
            this.interacting = false;
            this.startTimer();
        },

        handleKeydown(event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.prev();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.next();
            }
        },

        onTouchStart(event) {
            const touch = event.touches?.[0];
            if (touch) {
                this._touchStartX = touch.clientX;
            }
        },

        onTouchEnd(event) {
            if (this._touchStartX === null) return;
            const touch = event.changedTouches?.[0];
            if (!touch) return;
            const deltaX = touch.clientX - this._touchStartX;
            this._touchStartX = null;
            if (Math.abs(deltaX) < 40) return; // 40px eşik
            if (deltaX > 0) {
                this.prev();
            } else {
                this.next();
            }
        },
    }));
});
