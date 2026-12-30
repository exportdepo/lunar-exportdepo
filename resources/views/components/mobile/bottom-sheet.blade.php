{{--
    Yeniden kullanılabilir mobil alt çabuk (bottom-sheet) kabuğu.
    Trendyol mobil akışı ergonomisine inspired, ExportDepo Spatial Koyu Cam /
    .liquid-glass tasarım dilinde.

    - `open` durumu yalnızca Alpine.js ile yönetilir (kök kapsayıcıda).
    - `open-sheet-{$name}.window` / `close-sheet-{$name}.window` pencere olaylarıyla hariciden
      açılıp kapanır.
    - `Escape` ve arka plan tıklamasıyla kapanır.
    - `aria-modal="true"`, `x-cloak`, `lg:hidden` (mobilde görünür, masaüstünde gizli),
      `.motion-normal`, `.mobile-sheet-glass`, `.filter-scroll`, `.pb-safe`.
    - `x-teleport="body"` KULLANILMADI — Livewire wire:model / wire:click bağlarının kopmasını
      engeller; kök Livewire elementi içinde kalır.
--}}
@props([
    'title' => null,
    'name' => null,
    'id' => null,
])

@php
    $openEvent = $name ? 'open-sheet-'.$name : 'open-sheet';
    $closeEvent = $name ? 'close-sheet-'.$name : 'close-sheet';
@endphp

<div
    x-data="{ open: false }"
    x-on:{{ $openEvent }}.window="open = true"
    x-on:{{ $closeEvent }}.window="open = false"
    @keydown.escape.window="open = false"
    class="contents"
>

    {{-- Overlay katmanı: yalnızca açıkken ve yalnızca mobilde (lg:hidden) görünür --}}
    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[60] flex items-end justify-center bg-slate-950/60 p-0 sm:p-4 lg:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $title ?? 'Çabuk panel' }}"
        @if ($id) id="{{ $id }}" @endif
        @click.self="open = false"
    >

        {{-- Sheet paneli: alt kenardan yukarı doğru kayar, safe-area uyumlu --}}
        <div
            x-ref="panel"
            tabindex="-1"
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-full"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-full"
            @click.stop
            class="w-full max-w-lg max-h-[85dvh] rounded-t-3xl sm:rounded-3xl border border-white/70 bg-white dark:border-white/15 dark:bg-slate-900 shadow-2xl flex flex-col overflow-hidden pb-[env(safe-area-inset-bottom)]"
        >

            {{-- Kaydırılabilir içerik alanı --}}
            <div class="filter-scroll flex-1 min-h-0 overflow-y-auto">
                <div class="pt-2 pb-4">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>