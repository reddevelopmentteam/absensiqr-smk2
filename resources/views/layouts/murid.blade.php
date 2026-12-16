<!DOCTYPE html>
@php
    $siteSettings = $siteSettings ?? [];
    $siteLogo = \App\Models\Setting::resolveAssetUrl($siteSettings['logo'] ?? null, asset('assets/img/logo_smkn_2.png'));
    $siteName = $siteSettings['nama_website'] ?? config('app.name');
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ isset($title) ? "$title - $siteName" : $siteName }}</title>
        <link rel="shortcut icon" href="{{ $siteLogo }}" type="image/x-icon">
        <script defer src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {!! ToastMagic::styles() !!}
        @livewireStyles
    </head>

    <body class="min-h-screen bg-blue-50 text-gray-800">
        {{ $slot }}

        @if (app()->environment('local'))
            <livewire:components.test-time :key="'layout-test-time-murid'" />
        @endif

        @livewireScripts
        {!! ToastMagic::scripts() !!}
    </body>
</html>
