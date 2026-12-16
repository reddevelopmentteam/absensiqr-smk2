{{-- Tombol bulan yang membuka popup pilih bulan dan tahun.
     Di HP popup naik dari bawah; di tablet dan desktop muncul di tengah. --}}
@props(['label', 'awal', 'tahunPertama'])
@php
    $namaBulan = array_map(fn ($i) => now()->startOfYear()->addMonths($i)->locale('id')->translatedFormat('F'), range(0, 11));
    $gerak = 'transition motion-reduce:transition-none';
    $tersembunyi = 'max-md:translate-y-full md:scale-95 md:opacity-0';
@endphp
<div {{ $attributes->class('flex justify-center md:rounded-3xl md:border md:border-gray-200 md:bg-white md:p-3 md:shadow-sm') }}
    data-bulan="{{ $awal->format('Y-m') }}"
    x-data="{
        terbuka: false,
        tahun: {{ $awal->year }},
        terpilih: @js($awal->format('Y-m')),
        terakhir: @js(now()->format('Y-m')),
        nilai(bulan) { return this.tahun + '-' + String(bulan).padStart(2, '0') },
        buka() {
            this.terpilih = this.$root.dataset.bulan
            this.tahun = Number(this.terpilih.slice(0, 4))
            this.terbuka = true
        },
        pilih(nilai) {
            this.terbuka = false
            if (nilai === this.terpilih) return
            this.terpilih = nilai
            this.$wire.set('bulan', nilai)
        },
    }"
    @keydown.escape.window="terbuka = false">

    <h2 aria-live="polite">
        <button type="button" @click="buka()" aria-haspopup="dialog" :aria-expanded="terbuka.toString()"
            class="flex min-h-12 items-center gap-2 rounded-full bg-white/15 px-5 text-lg font-bold text-white transition hover:bg-white/25 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white active:scale-95 motion-reduce:active:scale-100 md:bg-blue-50 md:text-xl md:text-blue-deep md:hover:bg-blue-100 md:focus-visible:outline-blue-deep-solid">
            <iconify-icon icon="mdi:calendar-month-outline" width="22" height="22"></iconify-icon>
            {{ $label }}
            <iconify-icon icon="mdi:chevron-down" width="22" height="22" class="transition-transform" :class="terbuka && 'rotate-180'"></iconify-icon>
        </button>
    </h2>

    {{-- wire:ignore: pembaruan Livewire tidak boleh memotong animasi menutup. --}}
    <div wire:ignore>
        <div x-show="terbuka" @click="terbuka = false" style="display: none;" aria-hidden="true"
            class="fixed inset-0 z-[60] bg-blue-dark/50"
            x-transition:enter="{{ $gerak }} duration-300 ease-out" x-transition:enter-start="opacity-0"
            x-transition:leave="{{ $gerak }} duration-250 ease-in" x-transition:leave-end="opacity-0"></div>

        <div x-show="terbuka" x-trap.inert.noscroll="terbuka" style="display: none;" data-popup-bulan
            role="dialog" aria-modal="true" aria-labelledby="judul-popup-bulan"
            class="fixed inset-x-0 bottom-0 z-[61] max-h-[90dvh] overflow-y-auto rounded-t-[2rem] bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] text-gray-800 shadow-2xl md:inset-0 md:m-auto md:h-fit md:w-[26rem] md:rounded-3xl md:p-6"
            x-transition:enter="{{ $gerak }} duration-350 ease-[cubic-bezier(0.2,0.9,0.3,1)]" x-transition:enter-start="{{ $tersembunyi }}"
            x-transition:leave="{{ $gerak }} duration-250 ease-in" x-transition:leave-end="{{ $tersembunyi }}">

            <div class="flex items-center justify-between gap-3">
                <h3 id="judul-popup-bulan" class="text-xl font-bold">Pilih bulan</h3>
                <button type="button" @click="terbuka = false" aria-label="Tutup"
                    class="-mr-2 flex h-12 w-12 items-center justify-center rounded-full text-gray-600 transition hover:bg-gray-100 active:bg-gray-200 focus-visible:outline-2 focus-visible:outline-blue-deep-solid">
                    <iconify-icon noobserver icon="lineicons:xmark" width="22" height="22"></iconify-icon>
                </button>
            </div>

            <div role="group" aria-label="Tahun" class="mt-3 flex flex-wrap gap-2">
                @foreach (range(now()->year, min($tahunPertama, $awal->year)) as $tahun)
                    <button type="button" @click="tahun = {{ $tahun }}" :aria-pressed="(tahun === {{ $tahun }}).toString()"
                        class="min-h-12 rounded-full bg-gray-100 px-5 font-semibold tabular-nums text-gray-700 transition hover:bg-gray-200 aria-pressed:bg-blue-deep aria-pressed:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid">{{ $tahun }}</button>
                @endforeach
            </div>

            <div role="group" aria-label="Bulan" class="mt-5 grid grid-cols-3 gap-2">
                @foreach ($namaBulan as $i => $nama)
                    <button type="button" @click="pilih(nilai({{ $i + 1 }}))" :disabled="nilai({{ $i + 1 }}) > terakhir"
                        :aria-pressed="(nilai({{ $i + 1 }}) === terpilih).toString()"
                        class="h-13 rounded-2xl bg-blue-50 text-sm font-semibold text-blue-deep transition hover:bg-blue-100 enabled:active:scale-95 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400 aria-pressed:bg-blue-deep aria-pressed:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid motion-reduce:active:scale-100">{{ $nama }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>
