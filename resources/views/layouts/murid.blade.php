<!DOCTYPE html>
@php
    $siteSettings = $siteSettings ?? [];
    $siteLogo = \App\Models\Setting::resolveAssetUrl($siteSettings['logo'] ?? null, asset('assets/img/logo_smkn_2-96.png'));
    $siteName = $siteSettings['nama_website'] ?? config('app.name');
    $murid = auth('murid')->user()->murid;
    $menuMurid = \App\Support\MenuMurid::daftar();
    $isSidebarCollapsed = request()->cookie('sidebar-collapsed') === '1';
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-hidden">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <meta name="theme-color" content="#052659">

        @include('layouts.partials.sidebar-state-head')

        <title>{{ isset($title) ? "$title - $siteName" : $siteName }}</title>
        <link rel="shortcut icon" href="{{ $siteLogo }}" type="image/x-icon">
        <link rel="preload" href="{{ Vite::asset('resources/fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        {{-- Iconify dan data ikonnya jadi satu berkas, dibuat dengan `npm run ikon:murid`. --}}
        <script src="{{ asset('assets/js/ikon-murid.js') }}?v={{ filemtime(public_path('assets/js/ikon-murid.js')) }}"></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {!! ToastMagic::styles() !!}
        @livewireStyles
    </head>

    <body class="min-h-screen bg-blue-50 text-gray-800 [-webkit-tap-highlight-color:transparent]"
        x-data="{ openside: false, isSidebarCollapsed: $persist({{ $isSidebarCollapsed ? 'true' : 'false' }}).as('sidebar-collapsed') }"
        x-init="$watch('isSidebarCollapsed', ciut => {
            document.cookie = 'sidebar-collapsed=' + (ciut ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax'
            if (ciut) document.documentElement.setAttribute('data-sidebar-collapsed', 'true')
            else document.documentElement.removeAttribute('data-sidebar-collapsed')
        })">
        <div class="md:flex">

            <!-- SIDEBAR (tablet dan desktop) -->
            <x-app-sidebar :pencarian="false" :laci="false">
                @foreach ($menuMurid as $menu)
                    <x-nav-link href="{{ route($menu['route']) }}" :icon="$menu['ikon']">{{ $menu['label'] }}</x-nav-link>
                @endforeach

                <x-slot:footer>
                    <form method="POST" action="{{ route('murid.keluar') }}" class="px-1">
                        @csrf
                        <button type="submit" title="Keluar" aria-label="Keluar"
                            class="sidebar-group-btn flex w-full items-center gap-2 rounded-xl px-4 py-2.5 font-semibold text-gray-200 hover:bg-blue-deep-solid hover:text-white focus-visible:outline-2 focus-visible:outline-white">
                            <iconify-icon icon="lineicons:exit" width="24" height="24" class="shrink-0"></iconify-icon>
                            <span class="sidebar-label">Keluar</span>
                        </button>
                    </form>
                </x-slot:footer>
            </x-app-sidebar>

            <div class="min-w-0 flex-1">

                <!-- BAR ATAS (HP) -->
                <header class="sticky top-0 z-30 bg-blue-deep pt-[env(safe-area-inset-top)] text-white md:hidden">
                    <div class="flex h-14 items-center justify-between gap-3 px-4">
                        <p class="truncate text-xl font-semibold">{{ $title ?? $siteName }}</p>
                        <a href="{{ route('murid.profil') }}" wire:navigate aria-label="Buka profil"
                            class="-mr-1.5 flex h-12 w-12 items-center justify-center rounded-full transition active:bg-white/20 focus-visible:outline-2 focus-visible:outline-white">
                            <x-murid-avatar :murid="$murid" class="h-9 w-9 rounded-full bg-white/20 text-sm font-bold" />
                        </a>
                    </div>
                </header>

                <main class="p-4 pb-[calc(7rem+env(safe-area-inset-bottom))] md:pb-8">

                    <!-- HEADER (tablet dan desktop) -->
                    <div class="mb-5 mt-2 hidden items-start justify-between gap-5 md:flex">
                        <div>
                            <h1 class="text-3xl font-bold">{{ $title ?? $siteName }}</h1>
                            <p class="text-lg text-gray-600">{{ now()->locale('id')->translatedFormat('d F Y, l') }}</p>
                        </div>
                        <a href="{{ route('murid.profil') }}" wire:navigate
                            class="flex min-w-0 items-center gap-3 rounded-2xl p-1 text-right focus-visible:outline-2 focus-visible:outline-blue-deep-solid">
                            <span class="min-w-0">
                                <span class="block max-w-60 truncate text-sm font-semibold capitalize">{{ $murid->nama }}</span>
                                <span class="block text-xs text-gray-600">{{ $murid->rombel?->nama_lengkap ?: 'Belum ada kelas' }}</span>
                            </span>
                            <x-murid-avatar :murid="$murid" class="h-10 w-10 rounded-full bg-white text-sm font-bold text-blue-deep shadow-sm" />
                        </a>
                    </div>

                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- NAVIGASI BAWAH (HP) -->
        <x-murid.navigasi-bawah />

        @if (app()->environment('local'))
            {{-- Digeser ke atas navigasi bawah. --}}
            <div class="max-md:[&>div]:bottom-28">
                <livewire:components.test-time :key="'layout-test-time-murid'" />
            </div>
        @endif

        @livewireScripts
        {!! ToastMagic::scripts() !!}
        @include('layouts.partials.sidebar-state-navigate')
    </body>
</html>
