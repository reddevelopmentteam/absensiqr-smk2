@props(['absen'])
@if ($absen->waktu_masuk || $absen->waktu_keluar)
    <p {{ $attributes->class('tabular-nums') }}>
        <span class="whitespace-nowrap">Datang {{ $absen->waktu_masuk ? substr($absen->waktu_masuk, 0, 5) : '-' }},</span>
        <span class="whitespace-nowrap">{{ $absen->waktu_keluar ? 'pulang '.substr($absen->waktu_keluar, 0, 5) : 'belum scan pulang' }}</span>
    </p>
@endif
