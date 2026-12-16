@php
    // Nama kelas ditulis utuh supaya terbaca Tailwind.
    $gaya = [
        'Hadir' => ['ikon' => 'solar:check-circle-bold', 'isi' => 'bg-emerald-600', 'garis' => 'stroke-emerald-600', 'lembut' => 'bg-emerald-100 text-emerald-800'],
        'Terlambat' => ['ikon' => 'solar:clock-circle-bold', 'isi' => 'bg-orange-600', 'garis' => 'stroke-orange-600', 'lembut' => 'bg-orange-100 text-orange-800'],
        'Izin' => ['ikon' => 'solar:document-text-bold', 'isi' => 'bg-blue-600', 'garis' => 'stroke-blue-600', 'lembut' => 'bg-blue-100 text-blue-800'],
        'Sakit' => ['ikon' => 'solar:health-bold', 'isi' => 'bg-amber-500', 'garis' => 'stroke-amber-500', 'lembut' => 'bg-amber-100 text-amber-800'],
        'Alpa' => ['ikon' => 'solar:close-circle-bold', 'isi' => 'bg-rose-600', 'garis' => 'stroke-rose-600', 'lembut' => 'bg-rose-100 text-rose-800'],
    ];
    $gayaLain = ['ikon' => 'solar:question-circle-bold', 'isi' => 'bg-gray-500', 'garis' => 'stroke-gray-500', 'lembut' => 'bg-gray-100 text-gray-700'];
    $jam = fn (?string $waktu) => $waktu ? substr($waktu, 0, 5) : '-';

    $kunciBulan = $awal->format('Y-m');
    $totalBulan = array_sum(array_column($ringkasan, 'total'));
    $totalDatang = $ringkasan[0]['total'] + $ringkasan[1]['total'];

    // Yang terbaru didahulukan bila ada dua catatan di tanggal yang sama.
    $perTanggal = $absensi->unique(fn ($absen) => $absen->tanggal->day)->keyBy(fn ($absen) => $absen->tanggal->day);
    $rincianHari = $perTanggal->map(fn ($absen) => [
        'tanggal' => $absen->tanggal->locale('id')->translatedFormat('l, j F'),
        'status' => ucfirst($absen->status),
        'jam' => $absen->waktu_masuk || $absen->waktu_keluar
            ? 'Datang '.$jam($absen->waktu_masuk).', '.($absen->waktu_keluar ? 'pulang '.$jam($absen->waktu_keluar) : 'belum scan pulang')
            : '',
        'keterangan' => (string) $absen->keterangan,
        'ikon' => ($gaya[$kategori($absen)] ?? $gayaLain)['ikon'],
        'lembut' => ($gaya[$kategori($absen)] ?? $gayaLain)['lembut'],
    ]);

    // Batas atas grafik semester: kelipatan 5 atau 10 hari.
    $terbanyak = max(array_column($semester, 'total'));
    $langkah = $terbanyak > 15 ? 10 : 5;
    $atas = max($langkah, (int) ceil($terbanyak / $langkah) * $langkah);

    $kartu = 'rounded-3xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6';
    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid';
    $tooltip = 'pointer-events-none absolute z-10 -translate-x-1/2 whitespace-nowrap rounded-xl bg-blue-dark px-3 py-2 text-xs text-white shadow-lg';
@endphp
<main class="mx-auto max-w-6xl space-y-4 p-4 sm:space-y-5 sm:p-6 lg:py-8">

    <!-- PROFIL -->
    <header class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-main to-blue-deep p-5 text-white shadow-lg sm:p-6">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-16 left-1/3 h-40 w-40 rounded-full bg-white/5"></div>

        <div class="relative flex items-center gap-4">
            <x-murid-avatar :murid="$murid"
                class="h-14 w-14 rounded-2xl border border-white/20 bg-white/20 text-xl font-bold sm:h-20 sm:w-20 sm:text-3xl" />
            <div class="min-w-0 flex-1">
                <h1 class="break-words text-lg font-bold capitalize leading-snug sm:text-2xl">{{ $murid->nama }}</h1>
                <p class="mt-1 text-sm text-blue-50">
                    {{ $murid->rombel?->nama_lengkap ?: 'Belum ada kelas' }}<span class="mx-2 opacity-60" aria-hidden="true">|</span><span class="whitespace-nowrap">NIPD {{ $murid->nipd }}</span>
                </p>
            </div>
            <button type="button" wire:click="logout" aria-label="Keluar"
                class="flex h-11 min-w-11 shrink-0 items-center justify-center gap-2 self-start rounded-2xl border border-white/20 bg-white/15 text-sm font-semibold transition hover:bg-white/25 focus-visible:outline-2 focus-visible:outline-white sm:self-center sm:px-4">
                <iconify-icon icon="solar:logout-2-bold" width="20" height="20"></iconify-icon>
                <span class="hidden sm:inline">Keluar</span>
            </button>
        </div>
    </header>

    <!-- PILIH BULAN -->
    <nav aria-label="Pilih bulan" class="flex items-center justify-between gap-3 rounded-3xl border border-gray-200 bg-white p-3 shadow-sm">
        <button type="button" wire:click="bulanSebelumnya" aria-label="Bulan sebelumnya"
            class="{{ $fokus }} flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-50 text-blue-deep transition hover:bg-blue-100">
            <iconify-icon icon="mdi:chevron-left" width="24" height="24"></iconify-icon>
        </button>
        <h2 class="text-lg font-bold text-gray-800 sm:text-xl" aria-live="polite">{{ $labelBulan }}</h2>
        <button type="button" wire:click="bulanBerikutnya" aria-label="Bulan berikutnya" @disabled(! $bisaMaju)
            class="{{ $fokus }} flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-50 text-blue-deep transition hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-40">
            <iconify-icon icon="mdi:chevron-right" width="24" height="24"></iconify-icon>
        </button>
    </nav>

    <div class="grid gap-4 transition-opacity sm:gap-5 lg:grid-cols-12" wire:loading.delay.class="opacity-60">

        <!-- KEHADIRAN SEBULAN -->
        <section wire:key="kehadiran-{{ $kunciBulan }}" aria-labelledby="judul-kehadiran" class="{{ $kartu }} lg:col-span-5">
            <h3 id="judul-kehadiran" class="text-lg font-bold text-gray-800">Kehadiran</h3>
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

        <!-- KALENDER -->
        <section wire:key="kalender-{{ $kunciBulan }}" aria-labelledby="judul-kalender" class="{{ $kartu }} lg:col-span-7"
            x-data="{ hari: @js((object) $rincianHari->all()), pilih: @js($perTanggal->keys()->first()) }">
            <h3 id="judul-kalender" class="text-lg font-bold text-gray-800">Kalender absensi</h3>
            <p class="mt-1 text-sm text-gray-600">{{ $absensi->isNotEmpty() ? 'Pilih tanggal berwarna untuk melihat rinciannya.' : 'Belum ada tanggal yang tercatat.' }}</p>

            <div class="mt-5 grid grid-cols-7 gap-1 sm:gap-2">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $namaHari)
                    <div class="pb-1 text-center text-xs font-semibold text-gray-600" aria-hidden="true">{{ $namaHari }}</div>
                @endforeach

                @for ($kosong = 1; $kosong < $awal->dayOfWeekIso; $kosong++)
                    <div aria-hidden="true"></div>
                @endfor

                @for ($tanggal = 1; $tanggal <= $awal->daysInMonth; $tanggal++)
                    @php
                        $absen = $perTanggal->get($tanggal);
                        $hariIni = $awal->copy()->day($tanggal)->isToday();
                    @endphp
                    @if ($absen)
                        @php $g = $gaya[$kategori($absen)] ?? $gayaLain; @endphp
                        <button type="button" @click="pilih = {{ $tanggal }}" :aria-pressed="(pilih === {{ $tanggal }}).toString()"
                            aria-label="{{ $rincianHari[$tanggal]['tanggal'] }}: {{ $rincianHari[$tanggal]['status'] }}"
                            :class="pilih === {{ $tanggal }} && 'ring-2 ring-blue-deep ring-offset-2'"
                            class="{{ $g['lembut'] }} {{ $fokus }} flex h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-sm font-bold tabular-nums transition hover:brightness-95 sm:h-14 sm:rounded-2xl">
                            <span class="{{ $hariIni ? 'underline decoration-2 underline-offset-2' : '' }} leading-none">{{ $tanggal }}</span>
                            <iconify-icon icon="{{ $g['ikon'] }}" width="16" height="16"></iconify-icon>
                        </button>
                    @else
                        <div class="{{ $hariIni ? 'border border-blue-main font-bold text-blue-deep' : 'text-gray-500' }} flex h-12 items-center justify-center rounded-xl text-sm tabular-nums sm:h-14 sm:rounded-2xl">
                            {{ $tanggal }}
                        </div>
                    @endif
                @endfor
            </div>

            <!-- keterangan warna -->
            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-700">
                @foreach ($gaya as $nama => $g)
                    <li class="flex items-center gap-1.5">
                        <span class="{{ $g['lembut'] }} flex h-5 w-5 items-center justify-center rounded-md">
                            <iconify-icon icon="{{ $g['ikon'] }}" width="13" height="13"></iconify-icon>
                        </span>
                        {{ $nama }}
                    </li>
                @endforeach
            </ul>

            <!-- rincian tanggal terpilih -->
            @if ($absensi->isNotEmpty())
                <div aria-live="polite" class="mt-4 flex items-start gap-3 rounded-2xl bg-blue-50 p-4">
                    <span :class="hari[pilih].lembut" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl">
                        <iconify-icon noobserver :icon="hari[pilih].ikon" width="24" height="24"></iconify-icon>
                    </span>
                    <div class="min-w-0 text-sm text-gray-700">
                        <p class="font-semibold text-gray-800"><span x-text="hari[pilih].tanggal"></span>: <span x-text="hari[pilih].status"></span></p>
                        <p class="mt-0.5 tabular-nums" x-show="hari[pilih].jam" x-text="hari[pilih].jam"></p>
                        <p class="mt-0.5 break-words" x-show="hari[pilih].keterangan" x-text="hari[pilih].keterangan"></p>
                    </div>
                </div>
            @endif
        </section>

        <!-- GRAFIK SEMESTER -->
        <section wire:key="semester-{{ $semester[0]['nilai'] }}" aria-labelledby="judul-semester" class="{{ $kartu }} min-w-0 lg:col-span-6">
            <h3 id="judul-semester" class="text-lg font-bold text-gray-800">Absensi per bulan</h3>
            <p class="mt-1 text-sm text-gray-600">
                Jumlah hari, {{ $semester[0]['nama'] }} sampai {{ $semester[5]['nama'] }}. Pilih batang untuk membuka bulannya.
            </p>

            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-gray-700">
                @foreach ($gaya as $nama => $g)
                    <li class="flex items-center gap-1.5"><span class="{{ $g['isi'] }} h-2.5 w-2.5 rounded-sm"></span>{{ $nama }}</li>
                @endforeach
            </ul>

            <div class="relative mt-5 h-60 pl-7">
                <div class="relative h-52">
                    @for ($nilai = 0; $nilai <= $atas; $nilai += $langkah)
                        <div class="absolute inset-x-0 border-t border-gray-200" style="bottom: {{ $nilai / $atas * 100 }}%">
                            <span class="absolute -left-7 w-5 -translate-y-1/2 text-right text-xs tabular-nums text-gray-600">{{ $nilai }}</span>
                        </div>
                    @endfor

                    <div class="absolute inset-x-0 top-0 -bottom-8 grid grid-cols-6">
                        @foreach ($semester as $i => $bulanIni)
                            <button type="button" wire:key="batang-{{ $bulanIni['nilai'] }}" wire:click="$set('bulan', '{{ $bulanIni['nilai'] }}')"
                                @disabled(! $bulanIni['bisaDipilih']) @if ($bulanIni['terpilih']) aria-current="true" @endif
                                aria-label="{{ $bulanIni['nama'] }}: {{ $bulanIni['total'] ? collect($bulanIni['ringkasan'])->where('total', '>', 0)->map(fn ($r) => $r['label'].' '.$r['total'])->implode(', ') : 'belum ada catatan' }}"
                                class="{{ $fokus }} group flex flex-col rounded-xl transition enabled:hover:bg-blue-50/70">
                                <span class="flex h-52 w-full flex-col-reverse items-center">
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
                            </button>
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

        <!-- GRAFIK JAM DATANG -->
        <section wire:key="jam-datang-{{ $kunciBulan }}" aria-labelledby="judul-jam-datang" class="{{ $kartu }} flex min-w-0 flex-col lg:col-span-6">
            <h3 id="judul-jam-datang" class="text-lg font-bold text-gray-800">Jam datang</h3>

            @if ($jamDatang)
                <p class="mt-1 text-sm text-gray-600">
                    Rata-rata datang pukul <strong class="text-gray-800">{{ $jamDatang['rataRata'] }}</strong> di {{ $labelBulan }}.
                </p>

                <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-gray-700">
                    @foreach (['Hadir' => 'Hadir', 'Terlambat' => 'Terlambat'] as $nama)
                        <li class="flex items-center gap-1.5"><span class="{{ $gaya[$nama]['isi'] }} h-2.5 w-2.5 rounded-full"></span>{{ $nama }}</li>
                    @endforeach
                </ul>

                <div class="mt-5 flex min-h-60 flex-1 flex-col pb-2 pl-11"
                    x-data="{
                        titik: @js($jamDatang['titik']),
                        aktif: null,
                        dekat(e) {
                            const kotak = this.$refs.bidang.getBoundingClientRect()
                            const x = (e.clientX - kotak.left) / kotak.width * 100
                            this.aktif = this.titik.reduce((a, t, i) => Math.abs(t.x - x) < Math.abs(this.titik[a].x - x) ? i : a, 0)
                        },
                    }">
                    <div x-ref="bidang" role="img" class="relative min-h-52 flex-1 touch-pan-y"
                        aria-label="Grafik jam datang {{ $labelBulan }}. Rinciannya ada di catatan harian di bawah."
                        @pointermove="dekat($event)" @pointerdown="dekat($event)" @pointerleave="aktif = null">

                        @foreach ($jamDatang['garis'] as $garis)
                            <div class="absolute inset-x-0 border-t border-gray-200" style="bottom: {{ $garis['y'] }}%">
                                <span class="absolute -left-11 -translate-y-1/2 text-xs tabular-nums text-gray-600">{{ $garis['jam'] }}</span>
                            </div>
                        @endforeach

                        <div x-show="aktif !== null" style="display: none" class="absolute inset-y-0 w-px bg-gray-400"
                            :style="aktif !== null && { left: titik[aktif].x + '%' }"></div>

                        <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" class="absolute inset-0 h-full w-full overflow-visible">
                            <polyline fill="none" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"
                                class="stroke-blue-soft"
                                points="{{ collect($jamDatang['titik'])->map(fn ($t) => $t['x'].','.(100 - $t['y']))->implode(' ') }}" />
                        </svg>

                        @foreach ($jamDatang['titik'] as $i => $titik)
                            <span class="{{ ($gaya[$titik['kategori']] ?? $gayaLain)['isi'] }} absolute h-2.5 w-2.5 -translate-x-1/2 translate-y-1/2 rounded-full ring-2 ring-white transition-transform"
                                :class="aktif === {{ $i }} && 'scale-150'"
                                style="left: {{ $titik['x'] }}%; bottom: {{ $titik['y'] }}%"></span>
                        @endforeach

                        <div x-show="aktif !== null" style="display: none" class="{{ $tooltip }} -top-3" aria-hidden="true"
                            :style="aktif !== null && { left: `clamp(4.5rem, ${titik[aktif].x}%, calc(100% - 4.5rem))` }">
                            <strong class="block text-sm" x-text="aktif !== null && titik[aktif].jam"></strong>
                            <span x-text="aktif !== null && titik[aktif].tanggal + (titik[aktif].kategori === 'Terlambat' ? ', terlambat' : '')"></span>
                        </div>
                    </div>

                    <div class="relative mt-2 h-5 text-xs tabular-nums text-gray-600" aria-hidden="true">
                        @foreach ([1, 8, 15, 22, 29] as $tanggal)
                            @continue($tanggal > $awal->daysInMonth)
                            <span class="absolute -translate-x-1/2" style="left: {{ round(($tanggal - 0.5) / $awal->daysInMonth * 100, 2) }}%">{{ $tanggal }}</span>
                        @endforeach
                    </div>
                    <p class="text-center text-xs text-gray-600">Tanggal</p>
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center gap-2 py-12 text-center text-sm text-gray-600">
                    <iconify-icon icon="solar:clock-circle-linear" width="36" height="36" class="text-blue-main"></iconify-icon>
                    Belum ada jam datang di {{ $labelBulan }}.
                </div>
            @endif
        </section>

        <!-- CATATAN HARIAN -->
        <section wire:key="catatan-{{ $kunciBulan }}" aria-labelledby="judul-catatan"
            class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm lg:col-span-12">
            <div class="border-b border-gray-200 px-5 py-5 sm:px-6">
                <h3 id="judul-catatan" class="text-lg font-bold text-gray-800">Catatan harian</h3>
                <p class="mt-1 text-sm text-gray-600">Dari tanggal terbaru.</p>
            </div>

            <ul class="divide-y divide-gray-100">
                @forelse ($absensi as $absen)
                    @php $g = $gaya[$kategori($absen)] ?? $gayaLain; @endphp
                    <li wire:key="absen-{{ $absen->id }}" class="flex items-center gap-4 px-5 py-4 transition hover:bg-gray-50 sm:px-6">
                        <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-lg font-bold tabular-nums text-blue-deep sm:flex" aria-hidden="true">
                            {{ $absen->tanggal->day }}
                        </span>
                        <div class="min-w-0 flex-1 md:grid md:grid-cols-3 md:items-center md:gap-4">
                            <p class="font-semibold text-gray-800">{{ $absen->tanggal->locale('id')->translatedFormat('l, j F') }}</p>
                            <p class="mt-0.5 text-sm tabular-nums text-gray-600 md:mt-0">
                                @if ($absen->waktu_masuk || $absen->waktu_keluar)
                                    <span class="whitespace-nowrap">Datang {{ $jam($absen->waktu_masuk) }},</span>
                                    <span class="whitespace-nowrap">{{ $absen->waktu_keluar ? 'pulang '.$jam($absen->waktu_keluar) : 'belum scan pulang' }}</span>
                                @endif
                            </p>
                            <p class="mt-0.5 break-words text-sm text-gray-600 md:mt-0">{{ $absen->keterangan }}</p>
                        </div>
                        <span class="{{ $g['lembut'] }} flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold capitalize">
                            <iconify-icon icon="{{ $g['ikon'] }}" width="15" height="15"></iconify-icon>
                            {{ $absen->status }}
                        </span>
                    </li>
                @empty
                    <li class="flex flex-col items-center gap-2 px-5 py-12 text-center text-sm text-gray-600">
                        <iconify-icon icon="solar:calendar-linear" width="36" height="36" class="text-blue-main"></iconify-icon>
                        Belum ada catatan absensi di {{ $labelBulan }}.
                    </li>
                @endforelse
            </ul>
        </section>
    </div>
</main>
