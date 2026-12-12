@php
    $locale = app()->getLocale();
    $company = config('baaz.company');
    $title = trim(($title ?? null) ? $title.' | '.$company['name'] : $company['name'].' — '.__('Trucking, Warehousing & Express Logistics across India'));
    $description = $description ?? __('BAAZ Logistics moves India’s freight: full and part truck load, express, warehousing, cold chain, freight forwarding and customs, with live tracking and instant quotes.');
    $ogImage = $ogImage ?? asset('images/site/hero-poster-1600.webp');
    $overlayNav = $overlayNav ?? false;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}-IN" data-script="{{ config("baaz.locales.$locale.script") }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">
    <meta name="theme-color" content="#0b1424">
    <meta name="baaz-analytics" data-ga4="{{ config('baaz.analytics.ga4') }}" data-gtm="{{ config('baaz.analytics.gtm') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @foreach (array_keys(config('baaz.locales')) as $l)
        <link rel="alternate" hreflang="{{ $l }}-IN" href="{{ switch_locale_url($l) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ switch_locale_url('en') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $company['name'] }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="{{ $locale }}_IN">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @stack('preload')
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $company['legal_name'],
        'alternateName' => $company['name'],
        'url' => url('/'),
        'logo' => asset('favicon.svg'),
        'foundingDate' => (string) $company['founded'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Plot 42, Sector 37, Pace City II', 'addressLocality' => 'Gurugram', 'addressRegion' => 'Haryana', 'postalCode' => '122001', 'addressCountry' => 'IN'],
        'contactPoint' => [['@type' => 'ContactPoint', 'telephone' => '+91-'.preg_replace('/\D/', '', $company['phone']), 'contactType' => 'customer service', 'areaServed' => 'IN', 'availableLanguage' => ['en', 'hi', 'pa', 'mr', 'gu']]],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('head')
</head>
<body class="{{ $bodyClass ?? '' }}">
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>

<div class="site-header {{ $overlayNav ? 'is-overlay' : '' }}">
<div class="topbar d-none d-lg-block">
    <div class="container d-flex justify-content-between align-items-center py-2 gap-3">
        <div class="announce text-truncate"><i class="bi bi-lightning-charge-fill me-1"></i>{{ setting('announcement')[$locale] ?? setting('announcement')['en'] ?? '' }}</div>
        <div class="d-flex gap-4 flex-none">
            <a href="tel:{{ preg_replace('/\s/', '', $company['phone']) }}" data-event="call_click" data-label="topbar"><i class="bi bi-telephone me-1"></i>{{ $company['phone'] }} <span class="opacity-50">({{ __('toll-free') }})</span></a>
            <a href="{{ lroute('track') }}"><i class="bi bi-geo-alt me-1"></i>{{ __('Track') }}</a>
            <a href="{{ lroute('pickup') }}"><i class="bi bi-box-seam me-1"></i>{{ __('Book a pickup') }}</a>
            <a href="{{ route('portal.login') }}"><i class="bi bi-person-circle me-1"></i>{{ __('Customer login') }}</a>
        </div>
    </div>
</div>

@include('partials.nav', ['overlay' => $overlayNav])
</div>

<main id="main">
    @yield('content')
</main>

@include('partials.footer')
@include('partials.cookie-bar')

<button class="fab-wa" type="button" data-whatsapp="{{ __('WhatsApp chat will be live soon. Meanwhile call us on :phone.', ['phone' => $company['phone']]) }}" data-event="whatsapp_click" aria-label="{{ __('Chat on WhatsApp') }}"><i class="bi bi-whatsapp"></i></button>

@if (session('flash'))
    <div data-flash="{{ session('flash') }}" data-tone="success" hidden></div>
@endif
@stack('scripts')
</body>
</html>
