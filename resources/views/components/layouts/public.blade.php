@php
    $siteName = setting('site_name', 'PATO');
    $metaTitle = trim($title ?? '') !== '' ? $title . ' — ' . $siteName : setting('seo_title', $siteName);
    $metaDescription = $description ?? setting('seo_description', '');
    // Pages with filterable query strings pass an explicit canonical so that
    // every facet combination points back at one indexable URL.
    $canonicalUrl = $canonical ?? url()->current();

    use App\Support\Brand;
    use App\Support\StructuredData;

    $iconSvg = Brand::url(Brand::MARK);
    $iconIco = Brand::icoUrl();
    // Social cards cannot render SVG, so this is a PNG or nothing.
    $socialImage = Brand::url(Brand::SOCIAL);

    /*
     | Site-wide JSON-LD, plus whatever the page passed in via :schemas.
     | localBusiness() returns null until the profile is filled in, so an
     | incomplete setup emits nothing rather than a half-built entry.
     */
    $structuredData = app(StructuredData::class);
    $schemas = array_merge(
        [$structuredData->localBusiness(), $structuredData->website()],
        (array) ($schemas ?? []),
    );
@endphp
<!DOCTYPE html>
<html lang="bg" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="theme-color" content="#164A41">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @isset($robots)
        <meta name="robots" content="{{ $robots }}">
    @endisset

    {{-- Declared explicitly so browsers do not fall back to /favicon.ico. --}}
    @if ($iconSvg)
        <link rel="icon" type="image/svg+xml" href="{{ $iconSvg }}">
        <link rel="apple-touch-icon" href="{{ $iconSvg }}">
    @endif
    @if ($iconIco)
        <link rel="icon" sizes="any" href="{{ $iconIco }}">
    @endif

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="bg_BG">
    @if ($socialImage)
        <meta property="og:image" content="{{ $socialImage }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    @include('partials.structured-data', ['schemas' => $schemas])

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('partials.analytics-head')
</head>
<body class="min-h-screen bg-white text-brand-900 antialiased flex flex-col">
    @include('partials.analytics-body')

    <a href="#main"
       class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-3 focus:rounded-lg focus:bg-brand-900 focus:px-4 focus:py-2 focus:text-white">
        Към съдържанието
    </a>

    <x-public.nav />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <x-public.footer />
</body>
</html>
