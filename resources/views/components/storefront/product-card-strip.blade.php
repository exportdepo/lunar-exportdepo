{{--
    Ürün kartı görsel-altı tekil öncelikli şerit.

    Görsel kutusunun (relative) alt kenarına sabitlenir:
    absolute inset-x-0 bottom-0 z-10, h-5 sm:h-6, tam genişlik, rounded-none,
    backdrop-blur-md, WCAG 2.2 kontrastlı.

    strip null ise hiçbir şey render edilmez.

    Props:
        - strip: array|null { type, label, variant, ends_at }
            variant: 'flash'|'ranking'|'campaign'|'shipping'|'free_shipping'
--}}
@props(['strip' => null])

@if (blank($strip))
    {{-- Şerit tanımı yok, render etme. --}}
@else
    @php
        $variant = $strip['variant'] ?? 'campaign';
        $label = $strip['label'] ?? __('storefront.strip.campaign');
        $endsAt = $strip['ends_at'] ?? null;
        $isFlash = $variant === 'flash';
    @endphp

    <div
        x-data="{ remaining: '--:--:--' }"
        x-init="
            const end = $el.dataset.endsAt ? new Date($el.dataset.endsAt) : null;
            const update = () => {
                if (!end) { return; }
                const diff = end - new Date();
                if (diff <= 0) { this.remaining = '00:00:00'; return; }
                const h = String(Math.floor(diff / 3600000)).padStart(2, '0');
                const m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                const s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                this.remaining = h + ':' + m + ':' + s;
            };
            update();
            setInterval(update, 1000);
        "
        class="absolute inset-x-0 bottom-0 z-10 h-5 sm:h-6 w-full rounded-none backdrop-blur-md
               flex items-center justify-center gap-1.5 px-3 text-[10px] sm:text-xs font-semibold leading-tight whitespace-nowrap shadow-sm
               {{ $isFlash ? 'bg-gradient-to-r from-rose-600 via-rose-700 to-amber-600 text-white' : '' }}
               {{ $variant === 'ranking' ? 'bg-gradient-to-r from-amber-600 via-orange-700 to-rose-700 text-white' : '' }}
               {{ $variant === 'campaign' ? 'bg-gradient-to-r from-indigo-600 via-purple-700 to-indigo-700 text-white' : '' }}
               {{ $variant === 'shipping' ? 'bg-emerald-600 text-white' : '' }}
               {{ $variant === 'free_shipping' ? 'bg-slate-800/90 text-white' : '' }}"
        aria-label="{{ $label }}"
        data-ends-at="{{ $endsAt ?? '' }}"
    >
        @if ($isFlash)
            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            <span class="text-[10px] sm:text-xs font-bold tabular-nums drop-shadow-[0_0_4px_rgba(0,0,0,0.45)]" x-text="remaining">--:--:--</span>
        @elseif ($variant === 'ranking')
            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
            </svg>
            <span class="text-[10px] sm:text-xs font-bold">{{ $label }}</span>
        @elseif ($variant === 'campaign')
            <span class="text-[10px] sm:text-xs font-bold">{{ $label }}</span>
        @elseif ($variant === 'shipping')
            <span class="text-[10px] sm:text-xs font-semibold">{{ $label }}</span>
        @else
            <span class="text-[10px] sm:text-xs font-semibold">{{ $label }}</span>
        @endif

        <span class="sr-only">{{ $label }}</span>
    </div>
@endif
