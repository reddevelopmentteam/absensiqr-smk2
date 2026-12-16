<?php

namespace App\Livewire\Murid\Concerns;

use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

trait PilihBulan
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

    /** Nilai bulan berasal dari URL: yang rusak atau di masa depan kembali ke bulan ini. */
    protected function awalBulan(): Carbon
    {
        $bulanIni = now()->startOfMonth();

        if (! preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $this->bulan)) {
            return $bulanIni;
        }

        return Carbon::createFromFormat('!Y-m', $this->bulan)->min($bulanIni);
    }

    /** @return array{awal: Carbon, labelBulan: string, bisaMaju: bool} */
    protected function dataBulan(Carbon $awal): array
    {
        return [
            'awal' => $awal,
            'labelBulan' => $awal->copy()->locale('id')->translatedFormat('F Y'),
            'bisaMaju' => $awal->lt(now()->startOfMonth()),
        ];
    }
}
