@php
    $gaya = \App\Support\StatusAbsenMurid::GAYA;
    $totalBulan = array_sum(array_column($ringkasan, 'total'));
    $totalDatang = $ringkasan[0]['total'] + $ringkasan[1]['total'];
    $sapaan = match (true) {
        now()->hour < 11 => 'Selamat pagi',
        now()->hour < 15 => 'Selamat siang',
        now()->hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };

    // Batas atas grafik semester: kelipatan 5 atau 10 hari.
    $terbanyak = max(array_column($semester, 'total'));
    $langkah = $terbanyak > 15 ? 10 : 5;
    $atas = max($langkah, (int) ceil($terbanyak / $langkah) * $langkah);

    $kartu = 'rounded-3xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6';
    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid';
    $tooltip = 'pointer-events-none absolute z-10 -translate-x-1/2 whitespace-nowrap rounded-xl bg-blue-dark px-3 py-2 text-xs text-white shadow-lg';
@endphp
<div class="space-y-4 sm:space-y-5">

    <!-- SAPAAN: di HP menyatu dengan bar atas -->
    <section class="relative overflow-hidden bg-gradient-to-b from-blue-deep to-blue-deep-solid p-5 text-white max-md:-mx-4 max-md:-mt-4 max-md:rounded-b-[2rem] max-md:pb-6 max-md:pt-2 md:rounded-3xl md:bg-gradient-to-r md:from-blue-main md:to-blue-deep md:p-6 md:shadow-lg">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-white/10 max-md:hidden"></div>
        <div class="absolute -bottom-16 left-1/3 h-40 w-40 rounded-full bg-white/5 max-md:hidden"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                <x-murid-avatar :murid="$murid" class="h-16 w-16 rounded-2xl border border-white/20 bg-white/20 text-2xl font-bold md:h-20 md:w-20 md:text-3xl" />
                <div class="min-w-0">
                    <p class="text-sm text-blue-50">{{ $sapaan }},</p>
                    <h2 class="break-words text-xl font-bold capitalize leading-snug md:text-2xl">{{ $murid->nama }}</h2>
                    <p class="mt-0.5 text-sm text-blue-50">{{ $murid->rombel?->nama_lengkap ?: 'Belum ada kelas' }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-white/20 bg-white/10 p-4 lg:min-w-80">
                @if ($hariIni)
                    @php $g = \App\Support\StatusAbsenMurid::gaya($hariIni->status); @endphp
                    <span class="{{ $g['lembut'] }} flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl">
                        <iconify-icon icon="{{ $g['ikon'] }}" width="26" height="26"></iconify-icon>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm text-blue-50">Absen hari ini</p>
                        <p class="text-lg font-bold capitalize leading-snug">{{ $hariIni->status }}</p>
                        <x-murid.jam-absen :absen="$hariIni" class="text-sm text-blue-50" />
                    </div>
                @else
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/20">
                        <iconify-icon icon="solar:calendar-linear" width="26" height="26"></iconify-icon>
                    </span>
                    <div>
                        <p class="text-sm text-blue-50">Absen hari ini</p>
                        <p class="font-bold">Belum ada catatan</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <div class="grid gap-4 sm:gap-5 lg:grid-cols-12">

        <!-- KEHADIRAN SEBULAN -->
        <section aria-labelledby="judul-kehadiran" class="{{ $kartu }} lg:col-span-5">
            <h3 id="judul-kehadiran" class="text-lg font-bold text-gray-800">Kehadiran {{ $labelBulan }}</h3>
            <p class="mt-1 text-sm text-gray-600">
                {{ $totalBulan ? "Datang {$totalDatang} dari {$totalBulan} hari yang tercatat." : 'Belum ada catatan di bulan ini.' }}
            </p>

            <div class="mt-5 flex flex-col items-center gap-6 sm:flex-row lg:flex-col">
                <div class="relative h-48 w-48 shrink-0">
                    <svg viewBox="0 0 120 120" aria-hidden="true"
                        class="h-full w-full -rotate-90 transition duration-700 ease-out motion-reduce:transition-none starting:-rotate-180 starting:opacity-0">
                        <circle cx="60" cy="60" r="52" fill="none" stroke-width="11" class="stroke-blue-50" />
                        @php
                            $keliling = 2 * M_PI * 52;
                            $celah = $totalBulan > max(array_column($ringkasan, 'total')) ? 2 : 0;
                            $mulai = 0;
                        @endphp
                        @foreach ($ringkasan as $item)
                            @continue(! $item['total'])
                            @php $panjang = $item['total'] / $totalBulan * $keliling; @endphp
                            <circle cx="60" cy="60" r="52" fill="none" stroke-width="11" class="{{ $gaya[$item['label']]['garis'] }}"
                                stroke-dasharray="{{ round($panjang - $celah, 2) }} {{ round($keliling, 2) }}"
                                stroke-dashoffset="{{ round(-$mulai, 2) }}" />
                            @php $mulai += $panjang; @endphp
                        @endforeach
                    </svg>
                    <p class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-5xl font-bold text-gray-800">{{ $persen === null ? '-' : $persen.'%' }}</span>
                        <span class="mt-1 text-sm text-gray-600">kehadiran</span>
                    </p>
                </div>

                <dl class="w-full min-w-0 divide-y divide-gray-100">
                    @foreach ($ringkasan as $item)
                        <div class="flex items-center gap-3 py-2">
                            <dt class="flex flex-1 items-center gap-3 text-sm text-gray-700">
                                <span class="{{ $gaya[$item['label']]['isi'] }} h-3 w-3 shrink-0 rounded-sm"></span>
                                {{ $item['label'] }}
                            </dt>
                            <dd class="text-sm text-gray-600"><span class="text-lg font-bold tabular-nums text-gray-800">{{ $item['total'] }}</span> hari</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        <!-- GRAFIK SEMESTER -->
        <section aria-labelledby="judul-semester" class="{{ $kartu }} min-w-0 lg:col-span-7">
            <h3 id="judul-semester" class="text-lg font-bold text-gray-800">Absensi per bulan</h3>
            <p class="mt-1 text-sm text-gray-600">
                Jumlah hari, {{ $semester[0]['nama'] }} sampai {{ $semester[5]['nama'] }}. Pilih batang untuk membuka riwayatnya.
            </p>

            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-gray-700">
                @foreach ($gaya as $nama => $g)
                    <li class="flex items-center gap-1.5"><span class="{{ $g['isi'] }} h-2.5 w-2.5 rounded-sm"></span>{{ $nama }}</li>
                @endforeach
            </ul>

            <div class="relative mt-5 h-60 pl-7 lg:h-88">
                <div class="relative h-52 lg:h-80">
                    @for ($nilai = 0; $nilai <= $atas; $nilai += $langkah)
                        <div class="absolute inset-x-0 border-t border-gray-200" style="bottom: {{ $nilai / $atas * 100 }}%">
                            <span class="absolute -left-7 w-5 -translate-y-1/2 text-right text-xs tabular-nums text-gray-600">{{ $nilai }}</span>
                        </div>
                    @endfor

                    <div class="absolute inset-x-0 top-0 -bottom-8 grid grid-cols-6">
                        @foreach ($semester as $i => $bulanIni)
                            <a @if ($bulanIni['bisaDipilih']) href="{{ route('murid.riwayat', ['bulan' => $bulanIni['nilai']]) }}" wire:navigate @else role="link" aria-disabled="true" @endif
                                aria-label="{{ $bulanIni['nama'] }}: {{ $bulanIni['total'] ? collect($bulanIni['ringkasan'])->where('total', '>', 0)->map(fn ($r) => $r['label'].' '.$r['total'])->implode(', ') : 'belum ada catatan' }}"
                                class="{{ $fokus }} group flex flex-col rounded-xl transition [&[href]]:hover:bg-blue-50/70 [&[href]]:active:bg-blue-100">
                                <span class="flex h-52 w-full lg:h-80 flex-col-reverse items-center">
                                    <span class="flex w-6 origin-bottom flex-col-reverse gap-0.5 overflow-hidden rounded-t transition duration-700 ease-out motion-reduce:transition-none starting:scale-y-0"
                                        style="height: {{ round($bulanIni['total'] / $atas * 100, 2) }}%">
                                        @foreach ($bulanIni['ringkasan'] as $item)
                                            @if ($item['total'])
                                                <span class="{{ $gaya[$item['label']]['isi'] }} min-h-0 w-full" style="flex: {{ $item['total'] }} 1 0%"></span>
                                            @endif
                                        @endforeach
                                    </span>
                                </span>
                                <span class="flex h-8 w-full items-center justify-center">
                                    <span class="{{ $bulanIni['terpilih'] ? 'bg-blue-deep font-semibold text-white' : ($bulanIni['bisaDipilih'] ? 'text-gray-700' : 'text-gray-500') }} rounded-full px-2 py-0.5 text-xs">{{ $bulanIni['singkat'] }}</span>
                                </span>

                                @if ($bulanIni['total'])
                                    <span class="{{ $tooltip }} top-0 hidden text-left group-hover:block group-focus-visible:block" aria-hidden="true"
                                        style="left: clamp(4.5rem, {{ round(($i + 0.5) / 6 * 100, 2) }}%, calc(100% - 4.5rem))">
                                        <span class="block font-semibold">{{ $bulanIni['nama'] }}</span>
                                        @foreach ($bulanIni['ringkasan'] as $item)
                                            @if ($item['total'])
                                                <span class="mt-1 flex items-center gap-2">
                                                    <span class="{{ $gaya[$item['label']]['isi'] }} h-0.5 w-3 rounded-full"></span>
                                                    <strong class="tabular-nums">{{ $item['total'] }} hari</strong> {{ $item['label'] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <details class="mt-4 text-sm text-gray-700">
                <summary class="{{ $fokus }} inline-flex min-h-11 cursor-pointer items-center rounded-lg font-semibold text-blue-deep-solid">Lihat angkanya</summary>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs tabular-nums">
                        <thead class="text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-2 text-left font-semibold">Bulan</th>
                                @foreach ($gaya as $nama => $g)
                                    <th scope="col" class="px-1 py-2 text-right font-semibold">{{ $nama }}</th>
                                @endforeach
                                <th scope="col" class="py-2 pl-1 text-right font-semibold">Datang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($semester as $bulanIni)
                                <tr class="border-t border-gray-100">
                                    <th scope="row" class="py-2 pr-2 text-left font-medium">{{ $bulanIni['singkat'] }}</th>
                                    @foreach ($bulanIni['ringkasan'] as $item)
                                        <td class="px-1 py-2 text-right">{{ $item['total'] }}</td>
                                    @endforeach
                                    <td class="py-2 pl-1 text-right font-semibold">{{ $bulanIni['persen'] === null ? '-' : $bulanIni['persen'].'%' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <!-- CATATAN TERAKHIR -->
        <section aria-labelledby="judul-terakhir" class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm lg:col-span-12">
            <div class="flex items-center justify-between gap-3 border-b border-gray-200 py-3 pl-5 pr-3 sm:pl-6">
                <h3 id="judul-terakhir" class="text-lg font-bold text-gray-800">Catatan terakhir</h3>
                <a href="{{ route('murid.riwayat') }}" wire:navigate
                    class="{{ $fokus }} flex min-h-12 items-center rounded-full px-4 text-sm font-semibold text-blue-deep-solid transition hover:bg-blue-50 active:bg-blue-100">Lihat semua</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($terakhir as $absen)
                    <x-murid.catatan :absen="$absen" wire:key="absen-{{ $absen->id }}" />
                @empty
                    <li class="px-5 py-12 text-center text-sm text-gray-600">Belum ada catatan absensi di semester ini.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
