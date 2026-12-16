{{-- Halaman publik dari QR di belakang kartu pelajar. Datanya dibatasi di CekMuridController. --}}
@php
    $siteSettings = $siteSettings ?? [];
    $siteLogo = \App\Models\Setting::resolveAssetUrl($siteSettings['logo'] ?? null, asset('assets/img/logo_smkn_2-96.png'));
    $siteCopyright = $siteSettings['copyright'] ?? 'SMKN 2 Banjarmasin © 2026';

    $centang = 'M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z';
    $silang = 'M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z';
    $tanya = 'M11 18h2v-2h-2zm1-16C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2m0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8m0-14c-2.21 0-4 1.79-4 4h2c0-1.1.9-2 2-2s2 .9 2 2c0 2-3 1.75-3 5h2c0-2.25 3-2.5 3-5 0-2.21-1.79-4-4-4';

    [$judul, $keterangan, $warna, $ikon] = [
        'aktif' => ['Murid aktif', 'Pemilik kartu ini terdaftar sebagai murid SMKN 2 Banjarmasin.', 'bg-emerald-700', $centang],
        'lulus' => ['Tidak aktif, sudah lulus', 'Pemilik kartu ini sudah lulus dari SMKN 2 Banjarmasin.', 'bg-gray-600', $silang],
        'tidak-aktif' => ['Tidak aktif', 'Pemilik kartu ini bukan lagi murid aktif SMKN 2 Banjarmasin.', 'bg-rose-700', $silang],
        'belum-pasti' => ['Belum bisa dipastikan', 'Data kelas pemilik kartu ini belum lengkap. Silakan hubungi SMKN 2 Banjarmasin untuk memastikan.', 'bg-amber-700', $tanya],
        'tidak-dikenal' => ['Kartu tidak dikenal', 'Kode ini tidak ada di data sekolah. Coba pindai ulang QR di belakang kartu.', 'bg-gray-600', $tanya],
    ][$hasil['keadaan']];
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#052659">
        <title>{{ $judul }} - Cek status murid</title>
        <link rel="shortcut icon" href="{{ $siteLogo }}" type="image/x-icon">
        @vite('resources/css/app.css')
    </head>
    <body class="flex min-h-dvh flex-col items-center justify-center bg-gradient-to-br from-blue-deep via-blue-main to-blue-light p-4 text-gray-800">
        <main class="w-full max-w-sm overflow-hidden rounded-[2rem] bg-white shadow-2xl">
            <header class="flex items-center gap-3 px-6 pb-4 pt-6">
                <img src="{{ $siteLogo }}" width="44" height="44" alt="" class="h-11 w-11 object-contain">
                <div>
                    <p class="font-bold text-blue-deep">SMKN 2 Banjarmasin</p>
                    <p class="text-sm text-gray-600">Cek status murid</p>
                </div>
            </header>

            <section class="{{ $warna }} flex items-center gap-4 px-6 py-5 text-white">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/20" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="{{ $ikon }}" /></svg>
                </span>
                <h1 class="text-2xl font-bold leading-tight">{{ $judul }}</h1>
            </section>

            <div class="px-6 pb-6 pt-5">
                @if ($hasil['keadaan'] === 'aktif')
                    <div class="relative mx-auto mb-4 flex aspect-[3/4] w-36 items-center justify-center overflow-hidden rounded-2xl bg-blue-50 text-5xl font-bold text-blue-deep">
                        <span aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($hasil['nama']), 0, 1)) }}</span>
                        @if ($hasil['foto'])
                            <img src="{{ $hasil['foto'] }}" alt="Foto {{ $hasil['nama'] }}" onerror="this.remove()" class="absolute inset-0 h-full w-full object-cover">
                        @endif
                    </div>
                @endif

                @isset($hasil['nama'])
                    <p class="break-words text-center text-xl font-bold capitalize">{{ $hasil['nama'] }}</p>
                @endisset

                @if ($hasil['keadaan'] === 'aktif')
                    <dl class="mt-4 divide-y divide-gray-200 rounded-2xl bg-blue-50 px-4 text-sm">
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-gray-600">Tingkat</dt>
                            <dd class="text-right font-semibold">{{ $hasil['tingkat'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-gray-600">Kelas</dt>
                            <dd class="text-right font-semibold">{{ $hasil['kelas'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-gray-600">NISN</dt>
                            <dd class="text-right font-semibold tabular-nums">{{ $hasil['nisn'] }}</dd>
                        </div>
                    </dl>
                @endif

                <p class="mt-4 text-center text-sm text-gray-600">{{ $keterangan }}</p>
                <p class="mt-2 text-center text-xs text-gray-600">Dicek {{ now()->locale('id')->translatedFormat('j F Y, H.i') }} WITA</p>
            </div>
        </main>
        <p class="mt-5 text-center text-xs text-blue-dark">{{ $siteCopyright }}</p>
    </body>
</html>
