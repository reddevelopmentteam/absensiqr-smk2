<?php

namespace App\Services\Murid;

use App\Enums\StudentStatus;
use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Rombel;

/** Satu tempat untuk aturan status murid terhadap kelas dan tingkatnya. */
class StatusMuridService
{
    private const NAIK_KE = ['X' => 'XI', 'XI' => 'XII'];

    private const TINGKAT_AKHIR = ['XII', 'XIII'];

    /** Nama tingkat yang dikenal (X, XI, XII, XIII), atau null. */
    public function tingkat(?Rombel $rombel): ?string
    {
        $nama = strtoupper(trim((string) $rombel?->tingkat?->nama));

        return isset(self::NAIK_KE[$nama]) || in_array($nama, self::TINGKAT_AKHIR, true) ? $nama : null;
    }

    public function tingkatBerikutnya(?string $tingkat): ?string
    {
        return self::NAIK_KE[$tingkat] ?? null;
    }

    /** Hanya murid di tingkat akhir yang boleh diluluskan. */
    public function bolehLulus(?string $tingkat): bool
    {
        return in_array($tingkat, self::TINGKAT_AKHIR, true);
    }

    /**
     * Alasan perubahan status atau kelas ditolak, dengan kunci nama kolomnya; kosong bila boleh.
     * Kelas lama ikut dicek supaya aturan tidak lolos dengan mengosongkan kelas bersamaan.
     *
     * @return array<string, string>
     */
    public function alasanDitolak(Murid $murid, StudentStatus $statusBaru, ?int $rombelIdBaru): array
    {
        $statusLama = StudentStatus::tryFrom((string) $murid->status) ?? StudentStatus::Nonaktif;
        $rombelIdLama = $murid->rombel_id;

        if ($statusBaru === $statusLama && $rombelIdBaru === $rombelIdLama) {
            return [];
        }

        if ($statusBaru === StudentStatus::Nonaktif) {
            $rombelId = ($statusLama === StudentStatus::Aktif ? $rombelIdLama : null) ?? $rombelIdBaru;

            if (! $rombelId) {
                return [];
            }

            $kelas = trim('kelas '.$this->tingkat(Rombel::withTrashed()->with('tingkat')->find($rombelId)));

            return ['status' => "Murid masih di {$kelas} dan belum lulus. Jika pindah atau keluar, gunakan tombol Hapus di data murid."];
        }

        if ($statusBaru === StudentStatus::Lulus) {
            return $rombelIdBaru && $rombelIdBaru !== $rombelIdLama
                ? ['rombel_id' => 'Murid yang sudah lulus tidak bisa dimasukkan ke kelas. Ubah dulu statusnya menjadi Aktif.']
                : [];
        }

        return $rombelIdBaru ? [] : ['rombel_id' => 'Murid aktif wajib punya kelas.'];
    }

    /**
     * Keadaan untuk halaman cek QR. Status yang bertentangan dengan kelasnya tidak dipastikan.
     *
     * @return 'aktif'|'lulus'|'tidak-aktif'|'belum-pasti'
     */
    public function keadaan(Murid $murid): string
    {
        if ($murid->trashed()) {
            return 'tidak-aktif';
        }

        $rombel = $murid->rombel;
        $tingkat = $rombel?->trashed() ? null : $this->tingkat($rombel);

        return match (StudentStatus::tryFrom((string) $murid->status)) {
            StudentStatus::Aktif => $tingkat ? 'aktif' : 'belum-pasti',
            StudentStatus::Lulus => ! $rombel || $this->bolehLulus($this->tingkat($rombel)) ? 'lulus' : 'belum-pasti',
            default => $rombel ? 'belum-pasti' : 'tidak-aktif',
        };
    }
}
