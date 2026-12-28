@php
    $appearance = appearance();
    $faviconUrl = $appearance->imageUrl('favicon');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', setting('airline.name', 'Redbeard Virtual Airlines'))</title>
    @php
        $metaDescription = trim($__env->yieldContent('meta_description'));
    @endphp
    <meta name="description" content="{{ $metaDescription !== '' ? $metaDescription : appearance_wording('site.description') }}">
    <meta name="theme-color" content="{{ appearance_color('dark') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ theme_asset('css/theme.css') }}">
    {{-- Palette chosen in Admin → Appearance. The base theme reads these tokens. --}}
    <style>:root { {!! $appearance->cssVariables() !!} }</style>
    @if ($appearance->customCss() !== '')
        <style id="rb-custom-css">{!! $appearance->customCss() !!}</style>
    @endif
    @stack('styles')
</head>
<body class="rb-body @yield('body_class')">
    <a class="rb-skip-link" href="#main-content">Skip to content</a>

    @hasSection('header')
        @yield('header')
    @else
        @include('partials.navbar')
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    @hasSection('footer')
        @yield('footer')
    @else
        @include('partials.footer')
    @endif

    @stack('scripts')
</body>
</html>
