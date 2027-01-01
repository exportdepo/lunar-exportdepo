{{--
    Vitrin (storefront) iskeleti.

    Ana HTML iskeleti `components/layouts/app.blade.php` anonim bileşenindedir
    (meta etiketleri, @vite direktifi, Alpine entegrasyonu ve karanlık mod altyapısı).
    Üst navigasyon `components/header.blade.php` bileşenindedir; sepet çekmecesi
    `components/cart-drawer.blade.php` kabuğuyla, `livewire:storefront.cart-indicator`
    bileşeni üzerinden yönetilir. Footer (güven bandı, bülten, link grid'i ve
    sipariş takibi) `components/footer.blade.php` bileşenindedir.
--}}
<x-layouts.app :title="$title ?? null" :description="$description ?? null" :ogImage="$ogImage ?? null" :noindex="$noindex ?? false">
    <x-header />

    {{-- Ana içerik — `scroll-mt-20` yapışkan header'ın (h-16) altında kalan
         kısımların gizlenmesini engeller (WCAG 2.4.11 Focus Not Obscured).
         Mobil alt dock boşluğu artık footer üzerinden yönetiliyor. --}}
    <main id="main-content" tabindex="-1" class="flex-1 min-w-0 w-full max-w-full overflow-x-clip scroll-mt-20 focus:outline-none md:pb-0">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <x-footer />
</x-layouts.app>
