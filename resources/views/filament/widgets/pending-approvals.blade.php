@php
    $starFilled = '<svg class="h-3.5 w-3.5 text-amber-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .587l3.668 7.568 8.332 1.151-6.064 5.828 1.48 8.279-7.416-3.967-7.416 3.967 1.48-8.279-6.064-5.828 8.332-1.151z"/></svg>';
    $starEmpty = '<svg class="h-3.5 w-3.5 text-slate-300 dark:text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 .587l3.668 7.568 8.332 1.151-6.064 5.828 1.48 8.279-7.416-3.967-7.416 3.967 1.48-8.279-6.064-5.828 8.332-1.151z"/></svg>';
@endphp

<div class="liquid-glass-card rounded-2xl p-5 shadow-sm backdrop-blur-md dark:border-white/10 dark:bg-slate-900/55">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Onay Bekleyen Yorumlar</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ count($reviews) }} yorum onayını bekliyor</p>
        </div>
        <span class="inline-flex items-center rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-amber-700 dark:text-amber-300">{{ count($reviews) }}</span>
    </div>

    @if ($reviews->isEmpty())
        <div class="mt-4 rounded-xl border border-slate-900/5 bg-white/50 p-5 text-center dark:border-white/10 dark:bg-white/5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Onay bekleyen yorum yok.</p>
        </div>
    @else
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($reviews as $review)
                <div class="liquid-glass-card rounded-xl p-4 dark:border-white/10 dark:bg-white/5">
                    @php $rating = (int) ($review->rating ?? 0); @endphp
                    <div class="mb-2 flex items-center justify-between">
                        <div class="flex gap-0.5">@for ($i = 1; $i <= 5; $i++) {!! $i <= $rating ? $starFilled : $starEmpty !!} @endfor</div>
                        <span class="text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400">{{ $rating }}/5</span>
                    </div>
                    <h3 class="line-clamp-1 text-sm font-semibold text-slate-900 dark:text-white">{{ $review->product_title }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $review->name }}</p>
                    <p class="mt-2 mb-3 line-clamp-2 text-xs text-slate-700 dark:text-slate-300">{{ $review->title }}</p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="approveReview({{ $review->id }})" aria-label="{{ $review->name }} adlı yorumu onayla" class="motion-fast flex-1 rounded-full bg-blue-600 py-1.5 text-xs font-semibold text-white hover:bg-blue-500 active:scale-95">Onayla</button>
                        <button type="button" wire:click="rejectReview({{ $review->id }})" aria-label="{{ $review->name }} adlı yorumu reddet ve sil" class="motion-fast flex-1 rounded-full bg-rose-600/90 py-1.5 text-xs font-semibold text-white hover:bg-rose-600 active:scale-95">Reddet</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
