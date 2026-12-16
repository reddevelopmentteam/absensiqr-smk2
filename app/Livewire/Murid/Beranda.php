<?php

namespace App\Livewire\Murid;

use App\Livewire\Murid\Concerns\MuridLogin;
use App\Models\Murid\AbsenMurid;
use App\Services\Murid\RiwayatAbsenService;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Beranda extends Component
{
    use MuridLogin;

    #[Layout('layouts.murid', ['title' => 'Beranda'])]
    public function render(RiwayatAbsenService $riwayat)
    {
        $murid = $this->murid();
        $awal = now()->startOfMonth();
        $awalSemester = $riwayat->awalSemester($awal);
        $absensi = $riwayat->semester($murid, $awalSemester);
        $ringkasan = $riwayat->ringkasan(
            $absensi->filter(fn (AbsenMurid $absen): bool => $absen->tanggal->isSameMonth($awal)),
        );

        return view('livewire.murid.beranda', [
            'murid' => $murid,
            'hariIni' => $absensi->first(fn (AbsenMurid $absen): bool => $absen->tanggal->isToday()),
            'ringkasan' => $ringkasan,
            'persen' => $riwayat->persenKehadiran($ringkasan),
            'semester' => $riwayat->grafikSemester($absensi, $awalSemester, $awal),
            'terakhir' => $absensi->take(5),
            'labelBulan' => $awal->copy()->locale('id')->translatedFormat('F Y'),
        ]);
    }
}
