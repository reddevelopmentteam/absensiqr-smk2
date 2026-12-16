@props(['absen'])
@php $g = \App\Support\StatusAbsenMurid::gaya($absen->status); @endphp
<li {{ $attributes->class('flex items-center gap-3 px-4 py-3.5 sm:gap-4 sm:px-6') }}>
    <span class="{{ $g['lembut'] }} flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl">
        <iconify-icon icon="{{ $g['ikon'] }}" width="24" height="24"></iconify-icon>
    </span>
    <div class="min-w-0 flex-1">
        <p class="font-semibold text-gray-800">{{ $absen->tanggal->locale('id')->translatedFormat('l, j F') }}</p>
        <x-murid.jam-absen :absen="$absen" class="mt-0.5 text-sm text-gray-600" />
        @if ($absen->keterangan)
            <p class="mt-0.5 break-words text-sm text-gray-600">{{ $absen->keterangan }}</p>
        @endif
    </div>
    <span class="{{ $g['lembut'] }} shrink-0 rounded-full px-2.5 py-1.5 sm:px-3 text-xs font-semibold capitalize">{{ $absen->status }}</span>
</li>
