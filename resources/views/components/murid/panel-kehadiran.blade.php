{{-- Kartu kehadiran satu bulan di dalam korsel halaman Riwayat (HP). --}}
@props(['kartu'])
@php
    ['persen' => $persen, 'persenLalu' => $persenLalu, 'pekan' => $pekan] = $kartu;
    $selisih = $persen === null || $persenLalu === null ? null : $persen - $persenLalu;
    $warnaSelisih = match (true) {
        $selisih > 0 => 'bg-emerald-700',
        $selisih < 0 => 'bg-rose-700',
        default => 'bg-gray-600',
    };
    $terbanyak = max(1, ...array_column($pekan, 'datang'), ...array_column($pekan, 'tidak'));
    $batang = ['datang' => 'bg-blue-light', 'tidak' => 'bg-blue-soft'];
@endphp
<section data-panel aria-label="Kehadiran {{ $kartu['nama'] }}" {{ $attributes->class('relative flex flex-col rounded-[1.75rem] border border-white/20 bg-blue-deep text-white shadow-lg') }}>

    <!-- persentase -->
    <div class="-m-px rounded-[1.75rem] bg-gradient-to-br from-white via-white to-blue-light px-4 py-5 text-center text-gray-800 shadow-md">
        <p class="text-sm text-gray-600">Kehadiran {{ $kartu['nama'] }}</p>
        <p class="mt-1 text-5xl font-bold leading-none">{{ $persen === null ? '-' : $persen.'%' }}</p>
        {{-- Tinggi tetap supaya kartu semua bulan sama tinggi. --}}
        <p class="mt-3 flex min-h-13 flex-wrap content-center items-center justify-center gap-x-2 gap-y-1 text-sm text-gray-700 min-[360px]:min-h-6">
            @if ($selisih !== null)
                <span class="{{ $warnaSelisih }} rounded-full px-2.5 py-1 text-xs font-bold text-white">{{ $selisih > 0 ? '+' : '' }}{{ $selisih }}%</span>
                dibanding {{ $kartu['namaBulanLalu'] }} ({{ $persenLalu }}%)
            @elseif ($persen === null)
                Belum ada catatan di bulan ini.
            @endif
        </p>
    </div>

    <!-- per pekan -->
    <div class="space-y-4 p-4">
        <ul aria-label="Jumlah hari per pekan" class="flex justify-between gap-1">
            @foreach ($pekan as $item)
                <li class="flex flex-1 flex-col items-center">
                    <span class="sr-only">Tanggal {{ $item['label'] }}: datang {{ $item['datang'] }} hari, tidak datang {{ $item['tidak'] }} hari</span>
                    <span class="flex h-28 items-end gap-1 pt-4" aria-hidden="true">
                        @foreach ($batang as $jenis => $warna)
                            <span class="relative flex h-full w-2 flex-col justify-end">
                                @if ($item[$jenis])
                                    <span class="{{ $warna }} relative w-full origin-bottom rounded-full transition duration-700 ease-out motion-reduce:transition-none starting:scale-y-0"
                                        style="height: {{ round($item[$jenis] / $terbanyak * 100, 2) }}%">
                                        <span class="absolute -top-4 left-1/2 -translate-x-1/2 text-[0.6875rem] font-semibold leading-none">{{ $item[$jenis] }}</span>
                                    </span>
                                @endif
                            </span>
                        @endforeach
                    </span>
                    <span class="mt-2 whitespace-nowrap text-[0.6875rem] text-blue-50" aria-hidden="true">{{ $item['label'] }}</span>
                </li>
            @endforeach
        </ul>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <ul class="flex gap-x-4 gap-y-1.5 text-xs text-blue-50 min-[360px]:flex-col" aria-hidden="true">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-blue-light"></span>Datang</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-blue-soft"></span>Tidak datang</li>
            </ul>
            <a href="{{ route('murid.kalender', ['bulan' => $kartu['nilai']]) }}" wire:navigate
                draggable="false"
                class="flex h-12 grow items-center justify-center gap-2 whitespace-nowrap rounded-full bg-blue-dark px-3 text-[0.8125rem] font-semibold text-white transition active:scale-95 focus-visible:outline-2 focus-visible:outline-white motion-reduce:active:scale-100">
                <iconify-icon icon="mdi:calendar-month-outline" width="18" height="18"></iconify-icon>
                Lihat kalender
            </a>
        </div>
    </div>

    <!-- peredup saat kartu berada di belakang -->
    <div class="pointer-events-none absolute -inset-px rounded-[1.75rem] bg-blue-deep opacity-0" wire:ignore.self aria-hidden="true"></div>
</section>
