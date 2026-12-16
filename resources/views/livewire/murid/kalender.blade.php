@php
    $gaya = \App\Support\StatusAbsenMurid::GAYA;
    $jam = fn (?string $waktu) => $waktu ? substr($waktu, 0, 5) : '-';
    $rincianHari = $perTanggal->map(fn ($absen) => [
        'tanggal' => $absen->tanggal->locale('id')->translatedFormat('l, j F'),
        'status' => ucfirst($absen->status),
        'datang' => $jam($absen->waktu_masuk),
        'pulang' => $jam($absen->waktu_keluar),
        'keterangan' => (string) $absen->keterangan,
        ...\App\Support\StatusAbsenMurid::gaya($absen->status),
    ]);

    $kartu = 'rounded-3xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6';
    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid';
@endphp
<div class="space-y-4 sm:space-y-5">
    <!-- Di HP: latar biru yang menyatu dengan bar atas -->
    <div class="max-md:-mx-4 max-md:-mt-4 max-md:rounded-b-[2rem] max-md:bg-gradient-to-b max-md:from-blue-deep max-md:to-blue-deep-solid max-md:px-4 max-md:pb-5 max-md:pt-1">
        <x-murid.popup-bulan :label="$labelBulan" :$awal :$tahunPertama />
    </div>

    <div wire:key="kalender-{{ $awal->format('Y-m') }}" wire:loading.delay.class="opacity-60"
        class="grid items-start gap-4 transition-opacity sm:gap-5 lg:grid-cols-12"
        x-data="{ hari: @js((object) $rincianHari->all()), pilih: @js($perTanggal->keys()->first()) }">

        <!-- KALENDER -->
        <section aria-labelledby="judul-kalender" class="{{ $kartu }} lg:col-span-8">
            <h3 id="judul-kalender" class="text-lg font-bold text-gray-800">Kalender absensi</h3>
            <p class="mt-1 text-sm text-gray-600">{{ $perTanggal->isNotEmpty() ? 'Pilih tanggal berwarna untuk melihat rinciannya.' : 'Belum ada tanggal yang tercatat.' }}</p>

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
                        @php $g = \App\Support\StatusAbsenMurid::gaya($absen->status); @endphp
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
        </section>

        <div class="space-y-4 sm:space-y-5 lg:col-span-4">
            <!-- RINCIAN TANGGAL TERPILIH -->
            @if ($perTanggal->isNotEmpty())
                <section aria-labelledby="judul-rincian" aria-live="polite" class="{{ $kartu }}">
                    <div class="flex items-center gap-4">
                        <span :class="hari[pilih].lembut" class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl">
                            <iconify-icon noobserver :icon="hari[pilih].ikon" width="30" height="30"></iconify-icon>
                        </span>
                        <div class="min-w-0">
                            <h3 id="judul-rincian" class="text-sm text-gray-600" x-text="hari[pilih].tanggal"></h3>
                            <p class="text-2xl font-bold text-gray-800" x-text="hari[pilih].status"></p>
                        </div>
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-blue-50 p-4">
                            <dt class="text-sm text-gray-600">Datang</dt>
                            <dd class="mt-1 text-xl font-bold text-gray-800" x-text="hari[pilih].datang"></dd>
                        </div>
                        <div class="rounded-2xl bg-blue-50 p-4">
                            <dt class="text-sm text-gray-600">Pulang</dt>
                            <dd class="mt-1 text-xl font-bold text-gray-800" x-text="hari[pilih].pulang"></dd>
                        </div>
                        <div class="col-span-2 rounded-2xl bg-blue-50 p-4" x-show="hari[pilih].keterangan">
                            <dt class="text-sm text-gray-600">Keterangan</dt>
                            <dd class="mt-1 break-words text-gray-800" x-text="hari[pilih].keterangan"></dd>
                        </div>
                    </dl>
                </section>
            @endif

            <!-- ARTI WARNA -->
            <section aria-labelledby="judul-warna" class="{{ $kartu }}">
                <h3 id="judul-warna" class="text-lg font-bold text-gray-800">Arti warna</h3>
                <ul class="mt-3 grid grid-cols-2 gap-3 text-sm text-gray-700 sm:grid-cols-3 lg:grid-cols-2">
                    @foreach ($gaya as $nama => $g)
                        <li class="flex items-center gap-2">
                            <span class="{{ $g['lembut'] }} flex h-8 w-8 items-center justify-center rounded-xl">
                                <iconify-icon icon="{{ $g['ikon'] }}" width="18" height="18"></iconify-icon>
                            </span>
                            {{ $nama }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</div>
