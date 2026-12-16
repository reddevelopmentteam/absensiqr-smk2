<?php

namespace App\Services\Murid;

use App\Enums\AttendanceStatus;
use App\Models\Murid\AbsenMurid;
use App\Models\Murid\Murid;
use App\Support\StatusAbsenMurid;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Data absensi untuk halaman murid: beranda, kalender, dan riwayat. */
class RiwayatAbsenService
{
    /** Juli atau Januari, sesuai semester dari bulan yang ditampilkan. */
    public function awalSemester(Carbon $awal): Carbon
    {
        return $awal->copy()->month($awal->month >= 7 ? 7 : 1);
    }

    /** Absensi satu bulan, terbaru dulu. */
    public function sebulan(Murid $murid, Carbon $awal): Collection
    {
        return $this->antara($murid, $awal, $awal->copy()->endOfMonth());
    }

    /** Absensi satu semester, terbaru dulu. */
    public function semester(Murid $murid, Carbon $awalSemester): Collection
    {
        return $this->antara($murid, $awalSemester, $awalSemester->copy()->addMonths(5)->endOfMonth());
    }

    /** Awal bulan dari catatan absen pertama, atau bulan ini bila belum ada catatan. */
    public function bulanPertama(Murid $murid): Carbon
    {
        $tanggal = AbsenMurid::query()->where('murid_id', $murid->id)->min('tanggal');

        return ($tanggal ? Carbon::parse($tanggal) : now())->startOfMonth();
    }

    private function antara(Murid $murid, Carbon $dari, Carbon $sampai): Collection
    {
        return AbsenMurid::query()
            ->where('murid_id', $murid->id)
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get(['id', 'tanggal', 'status', 'waktu_masuk', 'waktu_keluar', 'keterangan']);
    }

    /** @return array<int, array{label: string, total: int}> */
    public function ringkasan(Collection $absensi): array
    {
        $jumlah = $absensi->countBy(fn (AbsenMurid $absen): string => StatusAbsenMurid::kategori($absen->status));

        return array_map(fn (AttendanceStatus $status): array => [
            'label' => $status->value,
            'total' => $jumlah->get($status->value, 0),
        ], AttendanceStatus::dashboard());
    }

    /** Murid yang terlambat tetap dihitung datang. Null bila belum ada catatan. */
    public function persenKehadiran(array $ringkasan): ?int
    {
        $total = array_sum(array_column($ringkasan, 'total'));
        $datang = collect($ringkasan)
            ->whereIn('label', [AttendanceStatus::Hadir->value, AttendanceStatus::Terlambat->value])
            ->sum('total');

        return $total > 0 ? (int) round($datang / $total * 100) : null;
    }

    /**
     * Hari datang dan tidak datang per tujuh tanggal: 1-7, 8-14, dan seterusnya.
     *
     * @return array<int, array{label: string, datang: int, tidak: int}>
     */
    public function grafikPekan(Collection $absensi, Carbon $awal): array
    {
        $perPekan = $absensi->groupBy(fn (AbsenMurid $absen): int => intdiv($absen->tanggal->day - 1, 7));

        return array_map(function (int $i) use ($perPekan, $awal): array {
            $jumlah = collect($this->ringkasan($perPekan->get($i, collect())))->pluck('total', 'label');
            $datang = $jumlah[AttendanceStatus::Hadir->value] + $jumlah[AttendanceStatus::Terlambat->value];

            return [
                'label' => ($i * 7 + 1).'-'.min($i * 7 + 7, $awal->daysInMonth),
                'datang' => $datang,
                'tidak' => $jumlah->sum() - $datang,
            ];
        }, range(0, intdiv($awal->daysInMonth - 1, 7)));
    }

    /**
     * Kartu kehadiran bulan terpilih beserta tiga bulan di kiri dan kanannya,
     * dari Januari di tahun catatan pertama (sama dengan pilihan di popup) sampai bulan ini.
     * Batasnya tidak boleh ikut bulan terpilih: kartu yang baru ditinggalkan akan hilang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function kartuBulan(Murid $murid, Carbon $awal, Carbon $bulanPertama): array
    {
        $batas = $bulanPertama->copy()->startOfYear();
        $dari = $awal->copy()->subMonths(3);
        if ($awal->gte($batas)) {
            $dari = $dari->max($batas);
        }
        $sampai = $awal->copy()->addMonths(3)->min(now()->startOfMonth());

        // Mulai sebulan lebih awal untuk pembanding kartu pertama.
        $perBulan = $this->antara($murid, $dari->copy()->subMonth(), $sampai->copy()->endOfMonth())
            ->groupBy(fn (AbsenMurid $absen): string => $absen->tanggal->format('Y-m'));
        $absensi = fn (Carbon $bulan): Collection => $perBulan->get($bulan->format('Y-m'), collect());
        $persen = fn (Carbon $bulan): ?int => $this->persenKehadiran($this->ringkasan($absensi($bulan)));

        $kartu = [];
        for ($bulan = $dari->copy()->locale('id'); $bulan->lte($sampai); $bulan = $bulan->copy()->addMonth()) {
            $bulanLalu = $bulan->copy()->subMonth();
            $kartu[] = [
                'nilai' => $bulan->format('Y-m'),
                'nama' => $bulan->translatedFormat('F Y'),
                'persen' => $persen($bulan),
                'persenLalu' => $persen($bulanLalu),
                'namaBulanLalu' => $bulanLalu->translatedFormat('F'),
                'pekan' => $this->grafikPekan($absensi($bulan), $bulan),
            ];
        }

        return $kartu;
    }

    /** @return array<int, array<string, mixed>> enam bulan, dari awal semester */
    public function grafikSemester(Collection $absensi, Carbon $awalSemester, Carbon $awal): array
    {
        $perBulan = $absensi->groupBy(fn (AbsenMurid $absen): string => $absen->tanggal->format('Y-m'));

        return array_map(function (int $i) use ($perBulan, $awalSemester, $awal): array {
            $bulan = $awalSemester->copy()->addMonths($i)->locale('id');
            $ringkasan = $this->ringkasan($perBulan->get($bulan->format('Y-m'), collect()));

            return [
                'nilai' => $bulan->format('Y-m'),
                'singkat' => $bulan->translatedFormat('M'),
                'nama' => $bulan->translatedFormat('F Y'),
                'ringkasan' => $ringkasan,
                'total' => array_sum(array_column($ringkasan, 'total')),
                'persen' => $this->persenKehadiran($ringkasan),
                'terpilih' => $bulan->isSameMonth($awal),
                'bisaDipilih' => $bulan->lte(now()),
            ];
        }, range(0, 5));
    }

    /** Titik jam datang dalam persen bidang grafik, atau null bila belum ada scan datang. */
    public function grafikJamDatang(Collection $absensi, Carbon $awal): ?array
    {
        $datang = $absensi->filter(fn (AbsenMurid $absen): bool => filled($absen->waktu_masuk))->reverse()->values();

        if ($datang->isEmpty()) {
            return null;
        }

        $menit = fn (string $jam): int => (int) substr($jam, 0, 2) * 60 + (int) substr($jam, 3, 2);
        $jam = fn (int|float $menit): string => sprintf('%02d:%02d', intdiv((int) $menit, 60), (int) $menit % 60);
        $semua = $datang->map(fn (AbsenMurid $absen): int => $menit($absen->waktu_masuk));

        // Jarak garis bantu membesar bila jam datangnya sangat beragam.
        foreach ([15, 30, 60, 120, 240, 480] as $langkah) {
            $bawah = intdiv($semua->min(), $langkah) * $langkah;
            $atas = max((int) ceil($semua->max() / $langkah) * $langkah, $bawah + $langkah);

            if ($atas - $bawah <= $langkah * 4) {
                break;
            }
        }

        $posisi = fn (int $nilai): float => round(($nilai - $bawah) / ($atas - $bawah) * 100, 2);

        return [
            'rataRata' => $jam(round($semua->avg())),
            'garis' => array_map(
                fn (int $nilai): array => ['jam' => $jam($nilai), 'y' => $posisi($nilai)],
                range($bawah, $atas, $langkah),
            ),
            'titik' => $datang->map(fn (AbsenMurid $absen, int $i): array => [
                'x' => round(($absen->tanggal->day - 0.5) / $awal->daysInMonth * 100, 2),
                'y' => $posisi($semua[$i]),
                'jam' => $jam($semua[$i]),
                'tanggal' => $absen->tanggal->locale('id')->translatedFormat('l, j F'),
                'kategori' => StatusAbsenMurid::kategori($absen->status),
            ])->all(),
        ];
    }
}
