@props([
    'title' => null,
    'description' => 'ExportDepo — kaliteli ürünler, uygun fiyatlar ve hızlı teslimatla yeni nesil e-ticaret deneyimi.',
    'ogImage' => null,
    'noindex' => false,
])

@php
    $appName = config('app.name', 'ExportDepo');
    $pageTitle = filled($title) ? $title . ' — ' . $appName : $appName;

    // Canonical URL (query string'siz) — og:url ve canonical için tek kaynak
    $canonicalUrl = url()->current();
    $parsedUrl = parse_url($canonicalUrl);
    $canonicalUrl = ($parsedUrl['scheme'] ?? 'https') . '://' . ($parsedUrl['host'] ?? '') . ($parsedUrl['path'] ?? '/');

    // Varsayılan sosyal kart görseli: og:image / twitter:image için fallback.
    // public/ içinde gerçekte var olan bir dosya; boş bir ogImage prop'una düşer.
    $defaultOgImage = asset('images/demo/photos/koleksiyon-elektronik.jpg');

    // JSON-LD: WebSite + Organization
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                'name' => $appName,
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => url('/?q={search_term_string}'),
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => 'Organization',
                'name' => $appName,
                'url' => url('/'),
                'sameAs' => [],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth overscroll-y-none overflow-x-clip max-w-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">

    {{-- Favicon --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    {{-- PWA: manifest, tema rengi ve apple-touch-icon --}}
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    {{-- Canonical & Open Graph / Twitter --}}
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $appName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:image" content="{{ filled($ogImage) ? $ogImage : $defaultOgImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ filled($ogImage) ? $ogImage : $defaultOgImage }}">

    {{-- Robots: sepet/ödemе/hesabim sayfaları için noindex (opsiyonel prop ile) --}}
    @if ($noindex)
        <meta name="robots" content="noindex, follow">
    @endif

    <title>{{ $pageTitle }}</title>

    {{-- JSON-LD Structured Data --}}
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

    {{-- Tema tercihi ilk boyamadan önce uygulanır; böylece karanlık modda beyaz flaş (FOUC) olmaz. --}}
    <script>
        (() => {
            try {
                if (localStorage.getItem('theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (error) {
                // localStorage erişilemezse varsayılan (açık) tema kullanılır.
            }
        })();
    </script>

    {{-- Tipografi: render-blocking olmayan font yükleme (preload + onload + noscript fallback) --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.bunny.net">
    <link rel="preload" href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" as="style" onload="this.onload=null;this.rel='stylesheet'" crossorigin>
    <noscript><link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" crossorigin></noscript>

    {{-- Tailwind CSS v4 + Alpine.js (Vite derlemesi) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>
<body class="min-h-dvh flex flex-col overscroll-y-none overflow-x-clip max-w-full text-slate-900 antialiased font-sans dark:text-slate-100 storefront-backdrop">

    {{-- Erişilebilirlik: klavye kullanıcıları için sayfa içeriğine atlama bağlantısı (ilk Tab'da görünür olur) --}}
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-100 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2 dark:focus:ring-offset-slate-950">
        İçeriğe geç
    </a>

    {{ $slot }}

    {{-- Mobil alt navigasyon (dock) — yalnızca mobilde görünür --}}
    <x-mobile-dock />

    {{-- Sepet çekmecesi (her zaman render edilir; header + mobile-dock tetikler)
         Livewire CartDrawer bileşeni: satırlar, toplamlar, başlık (Sepetim (N ürün))
         `cart-updated` olayında otomatik yenilenir. --}}
    <livewire:storefront.cart-drawer />

    @livewireScripts

    {{-- PWA servis çalışanı kaydı — wire:navigate akışını bozmaz (Livewire kendi gezinmesini yönetir). --}}
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js');
        }
    </script>
</body>
</html>
