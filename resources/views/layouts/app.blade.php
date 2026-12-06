<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <x-pwa-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-900">
<div class="min-h-screen">
    @include('layouts.navigation')
    <div id="offline-banner" class="hidden sticky top-16 z-20 bg-amber-100 text-amber-900 text-sm text-center px-4 py-2" role="status">
        You're offline. Showing pages saved on this device.
    </div>

    @isset($header)
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto py-5 px-4 sm:px-6 lg:px-8">{{ $header }}</div>
        </header>
    @endisset

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <x-flash />
        {{ $slot }}
    </main>

    <footer class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-24 md:pb-8 text-xs text-slate-500">
        SoleGlance &middot; social networking with news and sentiment analytics &middot;
        <a class="underline" href="https://github.com/Tertsegha1/soleglance-automated" rel="noopener">source code</a> &middot;
        <a class="underline" href="{{ route('app.install') }}">get the app</a>
    </footer>
    @include('layouts.bottom-nav')
</div>
</body>
</html>
