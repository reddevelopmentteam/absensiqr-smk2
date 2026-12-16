<?php

namespace App\Livewire\Murid\Concerns;

use App\Models\Murid\Murid;

trait MuridLogin
{
    /** Selalu dari sesi login, tidak pernah dari input browser. */
    protected function murid(): Murid
    {
        $akun = auth('murid')->user();
        abort_unless($akun !== null, 403);

        return $akun->loadMissing(['murid.rombel.tingkat', 'murid.rombel.jurusan', 'murid.rombel.indeks'])->murid;
    }
}
