@php
    $starFilled = '<svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24"><path d="M12 .587l3.668 7.568 8.332 1.151-6.064 5.828 1.48 8.279-7.416-3.967-7.416 3.967 1.48-8.279-6.064-5.828 8.332-1.151z"/></svg>';
    $starEmpty = '<svg class="w-4 h-4 text-gray-300" viewBox="0 0 24 24"><path d="M12 .587l3.668 7.568 8.332 1.151-6.064 5.828 1.48 8.279-7.416-3.967-7.416 3.967 1.48-8.279-6.064-5.828 8.332-1.151z" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
@endphp

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-balance text-gray-900 dark:text-white">Onay Bekleyen Yorumlar</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ count($reviews) }} yorum onayını bekliyor.</p>
        </div>
    </div>

    @if ($reviews->isEmpty())
        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-6 text-center shadow-sm">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Onay bekleyen yorum yok.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($reviews as $review)
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 shadow-sm">
                    <div class="mb-2">
                        @php
                            $rating = (int) ($review->rating ?? 0);
                        @endphp
                        <div class="flex gap-1">
                            @for ($i = 1; $i <= 5; $i++)
                                {!! $i <= $rating ? $starFilled : $starEmpty !!}
                            @endfor
                        </div>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400 ml-2">{{ $rating }} / 5</span>
                    </div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-1 line-clamp-1">{{ $review->product_title }}</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">{{ $review->name }}</p>
                    <p class="text-sm text-pretty text-gray-700 dark:text-gray-300 mb-3 line-clamp-2">{{ $review->title }}</p>
                    <div class="flex gap-2">
                        <button
                            wire:click="approveReview({{ $review->id }})"
                            class="flex-1 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 transition-colors"
                            aria-label="{{ $review->name }} adlı yorumu onayla"
                        >
                            Onayla
                        </button>
                        <button
                            wire:click="rejectReview({{ $review->id }})"
                            class="flex-1 py-1.5 rounded-lg text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition-colors"
                            aria-label="{{ $review->name }} adlı yorumu reddet ve sil"
                        >
                            Reddet
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
