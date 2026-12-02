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
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('images/logo.png'),
                ],
                'sameAs' => [],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">

    {{-- Canonical & Open Graph / Twitter --}}
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $appName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="tr_TR">
    @if (filled($ogImage))
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="{{ filled($ogImage) ? 'summary_large_image' : 'summary' }}">

    {{-- Robots: sepet/ödemе/hesabim sayfaları için noindex (opsiyonel prop ile) --}}
    @if ($noindex)
        <meta name="robots" content="noindex, follow">
    @endif

    <meta name="theme-color" content="#4f46e5">

    <title>{{ $pageTitle }}</title>

    {{-- JSON-LD Structured Data --}}
    <script type="application/ld+json">{{ json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</script>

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

    {{-- Tipografi: preconnect + dns-prefetch (harici ağır bağımlılık yok) --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet" />

    {{-- Tailwind CSS v4 + Alpine.js (Vite derlemesi) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased font-sans dark:bg-slate-950 dark:text-slate-100">

    {{-- Erişilebilirlik: klavye kullanıcıları için sayfa içeriğine atlama bağlantısı (ilk Tab'da görünür olur) --}}
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2 dark:focus:ring-offset-slate-950">
        İçeriğe geç
    </a>

    {{ $slot }}

    @livewireScripts
</body>
</html>
