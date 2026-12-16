<?php

namespace App\Http\Controllers;

use App\Models\Murid\Murid;
use App\Services\Murid\StatusMuridService;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Halaman publik dari QR di belakang kartu pelajar: apakah murid ini masih aktif? */
class CekMuridController extends Controller
{
    public function __construct(private StatusMuridService $aturan) {}

    public function __invoke(string $kode): Response
    {
        $murid = Murid::withTrashed()->with('rombel.tingkat')->where('kode_cek', Str::upper($kode))->first();

        return response()
            ->view('cek-murid', ['hasil' => $this->hasil($murid)], $murid ? 200 : 404)
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'X-Robots-Tag' => 'noindex, nofollow',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }

    /**
     * Halaman ini terbuka untuk umum, jadi hanya data di sini yang boleh sampai ke view.
     *
     * @return array<string, ?string>
     */
    private function hasil(?Murid $murid): array
    {
        if (! $murid) {
            return ['keadaan' => 'tidak-dikenal'];
        }

        $keadaan = $this->aturan->keadaan($murid);

        if ($keadaan !== 'aktif') {
            return ['keadaan' => $keadaan, 'nama' => $murid->nama];
        }

        return [
            'keadaan' => $keadaan,
            'nama' => $murid->nama,
            'kelas' => $murid->rombel->nama_lengkap,
            'tingkat' => $this->aturan->tingkat($murid->rombel),
            'nisn' => $this->samarkan((string) $murid->nisn),
            'foto' => $murid->image_path,
        ];
    }

    private function samarkan(string $nisn): string
    {
        return strlen($nisn) >= 9
            ? substr($nisn, 0, 3).str_repeat('*', strlen($nisn) - 6).substr($nisn, -3)
            : str_repeat('*', strlen($nisn));
    }
}
