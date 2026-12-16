<?php

namespace App\Support;

use App\Enums\AttendanceStatus;

/** Pengelompokan, warna, dan ikon status absen di halaman murid. */
class StatusAbsenMurid
{
    // Nama kelas ditulis utuh supaya terbaca Tailwind.
    public const GAYA = [
        'Hadir' => ['ikon' => 'solar:check-circle-bold', 'isi' => 'bg-emerald-600', 'garis' => 'stroke-emerald-600', 'lembut' => 'bg-emerald-100 text-emerald-800', 'gradasi' => 'from-emerald-100 border-emerald-100', 'samar' => 'text-emerald-600/20'],
        'Terlambat' => ['ikon' => 'solar:clock-circle-bold', 'isi' => 'bg-orange-600', 'garis' => 'stroke-orange-600', 'lembut' => 'bg-orange-100 text-orange-800', 'gradasi' => 'from-orange-100 border-orange-100', 'samar' => 'text-orange-600/20'],
        'Izin' => ['ikon' => 'solar:document-text-bold', 'isi' => 'bg-blue-600', 'garis' => 'stroke-blue-600', 'lembut' => 'bg-blue-100 text-blue-800', 'gradasi' => 'from-blue-100 border-blue-100', 'samar' => 'text-blue-600/20'],
        'Sakit' => ['ikon' => 'solar:health-bold', 'isi' => 'bg-amber-500', 'garis' => 'stroke-amber-500', 'lembut' => 'bg-amber-100 text-amber-800', 'gradasi' => 'from-amber-100 border-amber-100', 'samar' => 'text-amber-600/20'],
        'Alpa' => ['ikon' => 'solar:close-circle-bold', 'isi' => 'bg-rose-600', 'garis' => 'stroke-rose-600', 'lembut' => 'bg-rose-100 text-rose-800', 'gradasi' => 'from-rose-100 border-rose-100', 'samar' => 'text-rose-600/20'],
    ];

    private const GAYA_LAIN = ['ikon' => 'solar:question-circle-bold', 'isi' => 'bg-gray-500', 'garis' => 'stroke-gray-500', 'lembut' => 'bg-gray-100 text-gray-700', 'gradasi' => 'from-gray-100 border-gray-100', 'samar' => 'text-gray-600/20'];

    /** "Masuk" berarti sudah scan datang tetapi belum scan pulang: tetap hadir. */
    public static function kategori(string $status): string
    {
        $kategori = AttendanceStatus::fromCode($status);

        return ($kategori === AttendanceStatus::Masuk ? AttendanceStatus::Hadir : $kategori)?->value ?? '';
    }

    /** @return array{ikon: string, isi: string, garis: string, lembut: string, gradasi: string, samar: string} */
    public static function gaya(string $status): array
    {
        return self::GAYA[self::kategori($status)] ?? self::GAYA_LAIN;
    }
}
