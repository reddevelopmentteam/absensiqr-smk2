<?php

namespace Modules\Manajemen\Livewire\AkunGuru\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Guru\Guru;
use App\Services\Guru\AkunGuruService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Manajemen\Livewire\AkunGuru\Concerns\KhususPengelolaAkunGuru;

class Hapus extends Component
{
    use KhususPengelolaAkunGuru;

    public bool $showModal = false;

    #[Locked]
    public ?int $guruId = null;

    #[Locked]
    public string $nama = '';

    #[On('buka-hapus-akun-guru')]
    public function buka(int $id): void
    {
        $guru = Guru::query()->findOrFail($id);

        $this->resetValidation();
        $this->guruId = $guru->id;
        $this->nama = $guru->nama;
        $this->showModal = true;
    }

    public function hapus(AkunGuruService $akunGuru): void
    {
        $akunGuru->hapusAkun(Guru::query()->findOrFail($this->guruId));

        ToastMagic::success('Akun dihapus', "{$this->nama} tidak bisa masuk lagi.");
        $this->reset();
        $this->dispatch('akun-guru-refresh');
    }

    public function render()
    {
        return view('manajemen::livewire.akun-guru.components.modal.hapus');
    }
}
