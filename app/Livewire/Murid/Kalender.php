<?php

namespace App\Livewire\Murid;

use App\Livewire\Murid\Concerns\MuridLogin;
use App\Livewire\Murid\Concerns\PilihBulan;
use App\Models\Murid\AbsenMurid;
use App\Services\Murid\RiwayatAbsenService;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Kalender extends Component
{
    use MuridLogin;
    use PilihBulan;

    #[Layout('layouts.murid', ['title' => 'Kalender'])]
    public function render(RiwayatAbsenService $riwayat)
    {
        $awal = $this->awalBulan();

        return view('livewire.murid.kalender', [
            ...$this->dataBulan($awal),
            // Yang terbaru didahulukan bila ada dua catatan di tanggal yang sama.
            'perTanggal' => $riwayat->sebulan($this->murid(), $awal)
                ->unique(fn (AbsenMurid $absen): int => $absen->tanggal->day)
                ->keyBy(fn (AbsenMurid $absen): int => $absen->tanggal->day),
        ]);
    }
}
