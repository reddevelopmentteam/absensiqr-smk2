@php
    $gaya = \App\Support\StatusAbsenMurid::GAYA;
    $kartu = 'rounded-3xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6';
    $tooltip = 'pointer-events-none absolute z-10 -translate-x-1/2 whitespace-nowrap rounded-xl bg-blue-dark px-3 py-2 text-xs text-white shadow-lg';
@endphp
<div class="space-y-4 sm:space-y-5">
    <!-- Di HP: latar biru yang menyatu dengan bar atas -->
    <div class="max-md:-mx-4 max-md:-mt-4 max-md:mb-0 max-md:bg-gradient-to-b max-md:from-blue-deep max-md:to-blue-main max-md:px-4 max-md:pb-14 max-md:pt-1">
        <x-murid.popup-bulan :label="$labelBulan" :$awal :$tahunPertama />
        <x-murid.korsel-kehadiran wire:key="korsel" class="-mx-4 mt-3 md:hidden" :kartu="$kartuBulan" :bulan="$awal->format('Y-m')" />
    </div>

    <!-- Di HP: lembar putih di atas latar biru -->
    <div wire:key="riwayat-{{ $awal->format('Y-m') }}" wire:loading.delay.class="opacity-60"
        class="space-y-4 transition-opacity max-md:relative max-md:-mx-4 max-md:-mt-8 max-md:rounded-t-[2rem] max-md:bg-gradient-to-b max-md:from-white max-md:to-blue-50 max-md:to-60% max-md:px-4 max-md:pt-6 sm:space-y-5">

        <!-- JUMLAH PER STATUS (HP) -->
        <section aria-labelledby="judul-ringkasan" class="md:hidden">
            <h3 id="judul-ringkasan" class="px-1 text-xl font-bold text-gray-800">Ringkasan</h3>
            <dl class="mt-4 grid grid-cols-2 gap-3">
                @foreach ($ringkasan as $item)
                    @php $g = $gaya[$item['label']]; @endphp
                    <div class="{{ $g['gradasi'] }} relative overflow-hidden rounded-3xl border bg-gradient-to-b to-white p-4 shadow-sm last:col-span-2">
                        <iconify-icon noobserver icon="{{ $g['ikon'] }}" width="96" height="96" class="{{ $g['samar'] }} absolute -right-4 -top-5" aria-hidden="true"></iconify-icon>
                        <span class="{{ $g['isi'] }} relative flex h-12 w-12 items-center justify-center rounded-full text-white" aria-hidden="true">
                            <iconify-icon icon="{{ $g['ikon'] }}" width="24" height="24"></iconify-icon>
                        </span>
                        <dt class="relative mt-5 text-sm text-gray-700">{{ $item['label'] }}</dt>
                        <dd class="relative text-sm text-gray-700"><span class="text-2xl font-bold text-gray-900">{{ $item['total'] }}</span> hari</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <!-- JUMLAH PER STATUS (tablet dan desktop) -->
        <dl class="grid grid-cols-3 gap-2.5 max-md:hidden sm:gap-4 xl:grid-cols-6">
            <div class="flex flex-col-reverse justify-end rounded-3xl border border-blue-deep bg-blue-deep p-4 text-white shadow-sm">
                <dt class="text-xs sm:text-sm">Kehadiran</dt>
                <dd class="text-2xl font-bold sm:text-3xl">{{ $persen === null ? '-' : $persen.'%' }}</dd>
                <span class="mb-2 flex h-8 w-8 items-center justify-center rounded-xl bg-white/20" aria-hidden="true">
                    <iconify-icon icon="solar:chart-2-bold" width="18" height="18"></iconify-icon>
                </span>
            </div>
            @foreach ($ringkasan as $item)
                <div class="flex flex-col-reverse justify-end rounded-3xl border border-gray-200 bg-white p-4 shadow-sm">
                    <dt class="text-xs text-gray-600 sm:text-sm">{{ $item['label'] }}</dt>
                    <dd class="text-2xl font-bold text-gray-800 sm:text-3xl">{{ $item['total'] }}</dd>
                    <span class="{{ $gaya[$item['label']]['lembut'] }} mb-2 flex h-8 w-8 items-center justify-center rounded-xl" aria-hidden="true">
                        <iconify-icon icon="{{ $gaya[$item['label']]['ikon'] }}" width="18" height="18"></iconify-icon>
                    </span>
                </div>
            @endforeach
        </dl>

        <div class="grid items-start gap-4 sm:gap-5 lg:grid-cols-12">

        <!-- GRAFIK JAM DATANG -->
        <section aria-labelledby="judul-jam-datang" class="{{ $kartu }} flex min-w-0 flex-col lg:col-span-5">
            <h3 id="judul-jam-datang" class="text-lg font-bold text-gray-800">Jam datang</h3>

            @if ($jamDatang)
                <p class="mt-1 text-sm text-gray-600">
                    Rata-rata datang pukul <strong class="text-gray-800">{{ $jamDatang['rataRata'] }}</strong> di {{ $labelBulan }}.
                </p>

                <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-gray-700">
                    @foreach (['Hadir', 'Terlambat'] as $nama)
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
                            <span class="{{ \App\Support\StatusAbsenMurid::gaya($titik['kategori'])['isi'] }} absolute h-2.5 w-2.5 -translate-x-1/2 translate-y-1/2 rounded-full ring-2 ring-white transition-transform"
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
        <section aria-labelledby="judul-catatan" class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm lg:col-span-7">
            <div class="border-b border-gray-200 px-5 py-4 sm:px-6">
                <h3 id="judul-catatan" class="text-lg font-bold text-gray-800">Catatan harian</h3>
                <p class="mt-0.5 text-sm text-gray-600">Dari tanggal terbaru.</p>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($absensi as $absen)
                    <x-murid.catatan :absen="$absen" wire:key="absen-{{ $absen->id }}" />
                @empty
                    <li class="flex flex-col items-center gap-2 px-5 py-12 text-center text-sm text-gray-600">
                        <iconify-icon icon="solar:calendar-linear" width="36" height="36" class="text-blue-main"></iconify-icon>
                        Belum ada catatan absensi di {{ $labelBulan }}.
                    </li>
                @endforelse
            </ul>
        </section>
        </div>
    </div>
</div>
