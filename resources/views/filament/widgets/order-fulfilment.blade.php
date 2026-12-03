<div class="space-y-5">
    <div>
        <h2 class="text-base font-semibold text-balance text-gray-900 dark:text-white">Sipariş Karşılama</h2>
        <p class="text-sm text-pretty text-gray-500 dark:text-gray-400 mt-1">
            Dönem bazlı karşılaşılan sipariş sayısına göre karşılaştırma ve dönem cirosu.
        </p>
    </div>

    <div class="flex items-center gap-2">
        <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Dönem</span>
        <button
            wire:click="setPeriod('weekly')"
            class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ $period === 'weekly' ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }} shadow-sm"
            aria-pressed="{{ $period === 'weekly' ? 'true' : 'false' }}"
        >
            Haftalık
        </button>
        <button
            wire:click="setPeriod('monthly')"
            class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ $period === 'monthly' ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }} shadow-sm"
            aria-pressed="{{ $period === 'monthly' ? 'true' : 'false' }}"
        >
            Aylık
        </button>
    </div>

    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm font-semibold text-gray-900 dark:text-white">Karşılama ilerlemesi</p>
            <span class="text-sm tabular-nums text-gray-500 dark:text-gray-400">{{ $progress }}%</span>
        </div>
        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
            <div class="h-full bg-blue-600 rounded-full" style="width: {{ $progress }}%"></div>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
            {{ $dispatchedOrders }} / {{ $totalOrders }} sipariş teslim edildi.
        </p>
    </div>

    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
        <div class="mb-2">
            <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $periodLabel }} ciro</p>
        </div>
        <p class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">
            {{ number_format($turnover, 2, ',', '.') }}
            <span class="text-sm font-normal text-gray-500 dark:text-gray-400 ml-1">{{ $currencyCode }}</span>
        </p>
    </div>
</div>
