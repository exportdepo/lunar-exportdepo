@php
    $icons = [
        'bag' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>',
        'chat' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z" /></svg>',
        'tag' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h18v18H3V3zm2 2h14v14H5V5z" /></svg>',
        'inbox' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H7a2 2 0 00-2-2z" /></svg>',
    ];
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-base font-semibold text-balance text-gray-900 dark:text-white">Hoş geldiniz</h2>
        <p class="text-sm text-pretty text-gray-500 dark:text-gray-400 mt-1">
            ExportDepo yönetim panelinize hoş geldiniz. Aşağıdan güncel işletme özetini görebilirsiniz.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Bekleyen Sipariş</p>
                    <p class="text-xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($pendingOrders) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400">
                    {!! $icons['bag'] !!}
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Onay Bekleyen Yorum</p>
                    <p class="text-xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($pendingReviews) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center text-amber-600 dark:text-amber-400">
                    {!! $icons['chat'] !!}
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Okunmamış Mesaj</p>
                    <p class="text-xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($unreadMessages) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                    {!! $icons['inbox'] !!}
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Düşük Stoklu Varyant</p>
                    <p class="text-xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($lowStockVariants) }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center text-rose-600 dark:text-rose-400">
                    {!! $icons['tag'] !!}
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Hızlı bağlantılar</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <a href="{{ $links[0]['url'] }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 hover:bg-gray-100 dark:hover:bg-gray-700/50 transition-colors text-sm font-medium text-gray-700 dark:text-gray-300">
                <span class="w-5 h-5 flex-shrink-0 text-gray-400">{!! $icons['bag'] !!}</span>
                {{ $links[0]['label'] }}
            </a>
            <a href="{{ $links[1]['url'] }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 hover:bg-gray-100 dark:hover:bg-gray-700/50 transition-colors text-sm font-medium text-gray-700 dark:text-gray-300">
                <span class="w-5 h-5 flex-shrink-0 text-gray-400">{!! $icons['chat'] !!}</span>
                {{ $links[1]['label'] }}
            </a>
            <a href="{{ $links[2]['url'] }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 hover:bg-gray-100 dark:hover:bg-gray-700/50 transition-colors text-sm font-medium text-gray-700 dark:text-gray-300">
                <span class="w-5 h-5 flex-shrink-0 text-gray-400">{!! $icons['tag'] !!}</span>
                {{ $links[2]['label'] }}
            </a>
        </div>
    </div>
</div>
