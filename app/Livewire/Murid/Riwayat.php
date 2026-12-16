<?php

namespace App\Livewire\Murid;

use App\Livewire\Murid\Concerns\MuridLogin;
use App\Livewire\Murid\Concerns\PilihBulan;
use App\Services\Murid\RiwayatAbsenService;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Riwayat extends Component
{
    use MuridLogin;
    use PilihBulan;

    #[Layout('layouts.murid', ['title' => 'Riwayat absen'])]
    public function render(RiwayatAbsenService $riwayat)
    {
        $awal = $this->awalBulan();
        $murid = $this->murid();
        $bulanPertama = $riwayat->bulanPertama($murid);
        $absensi = $riwayat->sebulan($murid, $awal);
        $ringkasan = $riwayat->ringkasan($absensi);

        return view('livewire.murid.riwayat', [
            ...$this->dataBulan($awal),
            'tahunPertama' => $bulanPertama->year,
            'absensi' => $absensi,
            'ringkasan' => $ringkasan,
            'persen' => $riwayat->persenKehadiran($ringkasan),
            'kartuBulan' => $riwayat->kartuBulan($murid, $awal, $bulanPertama),
            'jamDatang' => $riwayat->grafikJamDatang($absensi, $awal),
        ]);
    }
}
