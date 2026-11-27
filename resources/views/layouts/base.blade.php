<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $textDirection ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', setting('site_name', config('nexora.brand.name')))</title>
    <meta name="description" content="@yield('description', setting('site_description', config('nexora.brand.tagline')))">
    <meta name="theme-color" content="#3346D3">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ config('nexora.brand.name') }}">
    <meta property="og:title" content="@yield('title', config('nexora.brand.name'))">
    <meta property="og:description" content="@yield('description', config('nexora.brand.tagline'))">
    <meta property="og:image" content="@yield('og_image', asset('assets/img/brand/og-cover.svg'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">

    @foreach (config('nexora.locales') as $code => $meta)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}">
    @endforeach

    <link rel="icon" href="{{ asset('assets/img/brand/mark.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/brand/mark.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Sora:wght@500;600;700;800&display=swap">

    <link rel="stylesheet" href="{{ asset('assets/css/nexora.css') }}?v={{ setting('asset_version', '1') }}.2">
    @stack('styles')
</head>

<body
    @if (session('success')) data-flash-success="{{ session('success') }}" @endif
    @if (session('error'))   data-flash-error="{{ session('error') }}"     @endif
    @if (session('warning')) data-flash-warning="{{ session('warning') }}" @endif
    @if (session('info'))    data-flash-info="{{ session('info') }}"       @endif
>
    <a href="#main" class="skip btn btn-outline btn-sm">{{ __('common.skip_to_content') }}</a>
    <div class="progress-line" role="presentation"></div>

    @yield('body')

    @if ($errors->any() && ! request()->routeIs('login', 'register'))
        <script>window.addEventListener('load', () => window.nxToast?.(@json($errors->first()), 'error', 8000));</script>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <script src="{{ asset('assets/js/nexora.js') }}?v={{ setting('asset_version', '1') }}.2" defer></script>
    @stack('scripts')
</body>
</html>
