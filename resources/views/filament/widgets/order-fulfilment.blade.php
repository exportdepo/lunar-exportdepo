@php
    $pct = max(0, min(100, (int) $progress));
    $arcLength = 251.33;
    $dashOffset = round($arcLength - ($arcLength * $pct / 100), 2);
@endphp

<div class="liquid-glass-card rounded-2xl p-5 shadow-sm backdrop-blur-md">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Sipariş Karşılama</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Dönem bazlı teslimat kadranı ve ciro</p>
        </div>

        <div class="inline-flex rounded-full border border-slate-900/10 bg-slate-900/5 p-1 dark:border-white/10 dark:bg-white/5">
            <button type="button" wire:click="setPeriod('weekly')" aria-pressed="{{ $period === 'weekly' ? 'true' : 'false' }}" class="motion-fast rounded-full px-3 py-1 text-xs font-semibold active:scale-95 {{ $period === 'weekly' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">Haftalık</button>
            <button type="button" wire:click="setPeriod('monthly')" aria-pressed="{{ $period === 'monthly' ? 'true' : 'false' }}" class="motion-fast rounded-full px-3 py-1 text-xs font-semibold active:scale-95 {{ $period === 'monthly' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">Aylık</button>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 items-center gap-4 sm:grid-cols-2">
        <div class="liquid-glass-card flex flex-col items-center justify-center rounded-xl p-4">
            <svg viewBox="0 0 200 112" class="w-44 overflow-visible" role="img" aria-label="Sipariş karşılama oranı yüzde {{ $pct }}">
                <defs>
                    <linearGradient id="ed-gauge-grad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#3b82f6" />
                        <stop offset="100%" stop-color="#10b981" />
                    </linearGradient>
                </defs>
                <path d="M 20 100 A 80 80 0 0 1 180 100" fill="none" stroke="currentColor" stroke-width="14" stroke-linecap="round" class="text-slate-900/10 dark:text-white/10" />
                <path d="M 20 100 A 80 80 0 0 1 180 100" fill="none" stroke="url(#ed-gauge-grad)" stroke-width="14" stroke-linecap="round" stroke-dasharray="{{ $arcLength }}" stroke-dashoffset="{{ $dashOffset }}" />
                <text x="100" y="84" text-anchor="middle" class="fill-slate-900 text-2xl font-extrabold dark:fill-white" style="font-variant-numeric: tabular-nums;">{{ $pct }}%</text>
                <text x="100" y="102" text-anchor="middle" class="fill-slate-500 text-[10px] font-semibold uppercase tracking-wider dark:fill-slate-400">KARŞILAMA</text>
            </svg>
            <p class="mt-1 text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $dispatchedOrders }} / {{ $totalOrders }} sipariş teslim edildi</p>
        </div>

        <div class="liquid-glass-card flex h-full flex-col justify-between rounded-xl p-4">
            <div>
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $periodLabel }} Ciro</span>
                <p class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums text-slate-900 dark:text-white">
                    {{ number_format($turnover, 2, ',', '.') }}
                    <span class="ml-1 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $currencyCode }}</span>
                </p>
            </div>
            <div class="mt-4 flex items-center gap-2 border-t border-slate-900/10 pt-3 text-xs text-emerald-600 dark:border-white/10 dark:text-emerald-400">
                <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>{{ $period === 'weekly' ? 'Son 7 gün canlı veri' : 'Son 30 gün canlı veri' }}</span>
            </div>
        </div>
    </div>
</div>
