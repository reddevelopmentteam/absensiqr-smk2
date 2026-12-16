<?php

namespace Modules\DataMaster\Livewire\DataGuru\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Guru\Guru;
use App\Services\Guru\AkunGuruService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Hapus extends Component
{
    public ?Guru $guru = null;

    public function loadGuru(int $id): void
    {
        $this->guru = Guru::findOrFail($id);
    }

    public function destroy(AkunGuruService $akunGuru): void
    {
        if (!$this->guru) {
            return;
        }

        $nama = $this->guru->nama;

        try {
            $akunGuru->hapusGuru($this->guru);
        } catch (ValidationException $e) {
            ToastMagic::warning('Guru tidak bisa dihapus', $e->getMessage());

            return;
        }

        ToastMagic::success('Guru berhasil dihapus', "Data guru {$nama} berhasil dihapus.");

        $this->dispatch('close-modal');
    }

    public function render()
    {
        return view('datamaster::livewire.data-guru.components.modal.hapus');
    }
}
