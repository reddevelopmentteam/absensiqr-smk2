{{-- Korsel kartu kehadiran per bulan di halaman Riwayat (HP). Gerakannya di resources/js/korsel-bulan.js. --}}
@props(['kartu', 'bulan'])
<div {{ $attributes->class('group touch-pan-y touch-pinch-zoom select-none overflow-x-clip outline-none') }}
    role="group" aria-roledescription="korsel" aria-label="Kehadiran per bulan. Geser atau tekan panah kiri dan kanan untuk ganti bulan." tabindex="0"
    data-bulan="{{ $bulan }}" x-data="korselBulan"
    @pointerdown="tekan($event)" @pointermove="gerak($event)" @pointerup="lepas($event)" @pointercancel="lepas($event)"
    @click.capture="saring($event)" @dragstart.prevent
    @keydown.left.prevent="pilih(tujuan - 1)" @keydown.right.prevent="pilih(tujuan + 1)">
    <ul x-ref="daftar" class="grid grid-cols-1 justify-items-center">
        @foreach ($kartu as $item)
            {{-- wire:ignore: letak kartu diatur JavaScript, dan kartu yang sudah ada tidak perlu dibandingkan ulang
                 setiap ganti bulan (berat di HP lambat). Bila datanya berubah, wire:key ikut berubah. --}}
            <li wire:key="kartu-{{ $item['nilai'] }}-{{ crc32(json_encode($item)) }}" wire:ignore data-nilai="{{ $item['nilai'] }}" class="contents" @if ($item['nilai'] !== $bulan) inert @endif>
                <x-murid.panel-kehadiran class="col-start-1 row-start-1 w-[82%] outline-offset-2 outline-white [.group:focus-visible_li:not([inert])>&]:outline-2" :kartu="$item"
                    :style="$item['nilai'] === $bulan ? 'z-index: 20' : 'opacity: 0'" />
                <span aria-hidden="true" @class(['col-start-1 row-start-2 mt-4 h-2 w-2 rounded-full bg-white', 'invisible' => count($kartu) === 1])
                    @if ($item['nilai'] !== $bulan) style="opacity: 0" @endif></span>
            </li>
        @endforeach
    </ul>
</div>
