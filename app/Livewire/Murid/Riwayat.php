<?php

namespace App\Livewire\Murid;

use App\Enums\AttendanceStatus;
use App\Models\Murid\AbsenMurid;
use App\Models\Murid\Murid;
use App\Services\Murid\AkunMuridService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

class Riwayat extends Component
{
    /** Bulan yang ditampilkan, format Y-m. */
    #[Url]
    public string $bulan = '';

    public function bulanSebelumnya(): void
    {
        $this->bulan = $this->awalBulan()->subMonth()->format('Y-m');
    }

    public function bulanBerikutnya(): void
    {
        $this->bulan = $this->awalBulan()->addMonth()->format('Y-m');
    }

    public function logout(AkunMuridService $akunMurid): void
    {
        $akunMurid->logout();

        $this->redirectRoute('login-page');
    }

    /** Nilai bulan berasal dari URL: yang rusak atau di masa depan kembali ke bulan ini. */
    private function awalBulan(): Carbon
    {
        $bulanIni = now()->startOfMonth();

        if (! preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $this->bulan)) {
            return $bulanIni;
        }

        return Carbon::createFromFormat('!Y-m', $this->bulan)->min($bulanIni);
    }

    /** Selalu dari sesi login, tidak pernah dari input browser. */
    private function murid(): Murid
    {
        return auth('murid')->user()->murid()
            ->with(['rombel.tingkat', 'rombel.jurusan', 'rombel.indeks'])
            ->firstOrFail();
    }

    /** Juli atau Januari, sesuai semester dari bulan yang ditampilkan. */
    private function awalSemester(Carbon $awal): Carbon
    {
        return $awal->copy()->month($awal->month >= 7 ? 7 : 1);
    }

    /** Absensi satu semester; bulan yang ditampilkan selalu ada di dalamnya. */
    private function absensiSemester(Murid $murid, Carbon $awalSemester): Collection
    {
        return AbsenMurid::query()
            ->where('murid_id', $murid->id)
            ->whereBetween('tanggal', [
                $awalSemester->toDateString(),
                $awalSemester->copy()->addMonths(5)->endOfMonth()->toDateString(),
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get(['id', 'tanggal', 'status', 'waktu_masuk', 'waktu_keluar', 'keterangan']);
    }

    /** "Masuk" berarti sudah scan datang tetapi belum scan pulang: tetap hadir. */
    private function kategori(AbsenMurid $absen): string
    {
        $status = AttendanceStatus::fromCode($absen->status);

        return ($status === AttendanceStatus::Masuk ? AttendanceStatus::Hadir : $status)?->value ?? '';
    }

    /** @return array<int, array{label: string, total: int}> */
    private function ringkasan(Collection $absensi): array
    {
        $jumlah = $absensi->countBy($this->kategori(...));

        return array_map(fn (AttendanceStatus $status): array => [
            'label' => $status->value,
            'total' => $jumlah->get($status->value, 0),
        ], AttendanceStatus::dashboard());
    }

    /** Murid yang terlambat tetap dihitung datang. Null bila belum ada catatan. */
    private function persenKehadiran(array $ringkasan): ?int
    {
        $total = array_sum(array_column($ringkasan, 'total'));
        $datang = collect($ringkasan)
            ->whereIn('label', [AttendanceStatus::Hadir->value, AttendanceStatus::Terlambat->value])
            ->sum('total');

        return $total > 0 ? (int) round($datang / $total * 100) : null;
    }

    /** @return array<int, array<string, mixed>> enam bulan, dari awal semester */
    private function grafikSemester(Collection $absensi, Carbon $awalSemester, Carbon $awal): array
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
    private function grafikJamDatang(Collection $absensi, Carbon $awal): ?array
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
                'kategori' => $this->kategori($absen),
            ])->all(),
        ];
    }

    #[Layout('layouts.murid', ['title' => 'Riwayat Absensi'])]
    public function render()
    {
        $murid = $this->murid();
        $awal = $this->awalBulan();
        $awalSemester = $this->awalSemester($awal);
        $semester = $this->absensiSemester($murid, $awalSemester);
        $absensi = $semester->filter(fn (AbsenMurid $absen): bool => $absen->tanggal->isSameMonth($awal))->values();
        $ringkasan = $this->ringkasan($absensi);

        return view('livewire.murid.riwayat', [
            'murid' => $murid,
            'absensi' => $absensi,
            'ringkasan' => $ringkasan,
            'persen' => $this->persenKehadiran($ringkasan),
            'semester' => $this->grafikSemester($semester, $awalSemester, $awal),
            'jamDatang' => $this->grafikJamDatang($absensi, $awal),
            'kategori' => $this->kategori(...),
            'awal' => $awal,
            'labelBulan' => $awal->copy()->locale('id')->translatedFormat('F Y'),
            'bisaMaju' => $awal->lt(now()->startOfMonth()),
        ]);
    }
}
