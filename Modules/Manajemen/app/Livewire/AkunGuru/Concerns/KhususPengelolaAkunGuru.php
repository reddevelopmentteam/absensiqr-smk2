<?php

namespace Modules\Manajemen\Livewire\AkunGuru\Concerns;

trait KhususPengelolaAkunGuru
{
    /** Middleware `access` tidak ikut berjalan pada request Livewire berikutnya. */
    public function bootKhususPengelolaAkunGuru(): void
    {
        abort_unless(auth()->user()?->canAccess('manajemen-akun-guru'), 403);
    }
}
