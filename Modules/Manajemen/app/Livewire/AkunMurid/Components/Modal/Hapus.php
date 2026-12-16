<?php

namespace Modules\Manajemen\Livewire\AkunMurid\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Murid\Murid;
use App\Services\Murid\AkunMuridService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Laporan\Services\StudentAttendance\StudentAttendanceAccessScope;

class Hapus extends Component
{
    public bool $showModal = false;

    #[Locked]
    public ?int $muridId = null;

    #[Locked]
    public string $nama = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccess('manajemen-akun-murid'), 403);
    }

    #[On('buka-hapus-akun-murid')]
    public function buka(int $id): void
    {
        $murid = $this->cariMurid($id);

        $this->muridId = $murid->id;
        $this->nama = $murid->nama;
        $this->showModal = true;
    }

    public function hapus(AkunMuridService $akunMurid): void
    {
        $akunMurid->hapusAkun($this->cariMurid((int) $this->muridId));

        ToastMagic::success('Akun dihapus', "{$this->nama} tidak bisa masuk lagi.");
        $this->reset();
        $this->dispatch('akun-murid-refresh');
    }

    private function cariMurid(int $id): Murid
    {
        $rombelIds = app(StudentAttendanceAccessScope::class)->accessibleRombelIds(auth()->user());

        return Murid::query()
            ->aktif()
            ->when($rombelIds !== null, fn ($q) => $q->whereIn('rombel_id', $rombelIds))
            ->findOrFail($id);
    }

    public function render()
    {
        return view('manajemen::livewire.akun-murid.components.modal.hapus');
    }
}
