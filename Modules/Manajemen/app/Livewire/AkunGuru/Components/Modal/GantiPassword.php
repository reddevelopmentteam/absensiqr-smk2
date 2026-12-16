<?php

namespace Modules\Manajemen\Livewire\AkunGuru\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Guru\Guru;
use App\Services\Guru\AkunGuruService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Manajemen\Livewire\AkunGuru\Concerns\KhususPengelolaAkunGuru;

class GantiPassword extends Component
{
    use KhususPengelolaAkunGuru;

    public bool $showModal = false;

    #[Locked]
    public ?int $guruId = null;

    #[Locked]
    public string $nama = '';

    public string $password = '';

    #[On('buka-ganti-password-guru')]
    public function buka(int $id): void
    {
        $guru = Guru::query()->findOrFail($id);

        $this->resetValidation();
        $this->guruId = $guru->id;
        $this->nama = $guru->nama;
        $this->password = '';
        $this->showModal = true;
    }

    public function simpan(AkunGuruService $akunGuru): void
    {
        $this->validate(['password' => 'required|string|min:8|max:72'], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 72 karakter.',
        ]);

        $akunGuru->gantiPassword(Guru::query()->findOrFail($this->guruId), $this->password);

        ToastMagic::success('Password diganti', "Password {$this->nama} berhasil diperbarui.");
        $this->reset();
        $this->dispatch('akun-guru-refresh');
    }

    public function render()
    {
        return view('manajemen::livewire.akun-guru.components.modal.ganti-password');
    }
}
