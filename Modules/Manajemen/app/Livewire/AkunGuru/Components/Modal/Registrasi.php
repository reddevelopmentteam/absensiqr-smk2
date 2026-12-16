<?php

namespace Modules\Manajemen\Livewire\AkunGuru\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Guru\Guru;
use App\Services\Guru\AkunGuruService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Manajemen\Livewire\AkunGuru\Concerns\KhususPengelolaAkunGuru;

class Registrasi extends Component
{
    use KhususPengelolaAkunGuru;

    public bool $showModal = false;

    #[Locked]
    public ?int $guruId = null;

    #[Locked]
    public string $nama = '';

    #[Locked]
    public string $kelas = '';

    #[Locked]
    public string $passwordAwal = '';

    public string $email = '';

    #[On('buka-registrasi-guru')]
    public function buka(int $id): void
    {
        $guru = Guru::query()->findOrFail($id);

        $this->resetValidation();
        $this->guruId = $guru->id;
        $this->nama = $guru->nama;
        $this->kelas = $guru->guruRombel?->nama_lengkap ?? '';
        $this->passwordAwal = app(AkunGuruService::class)->passwordBawaan($guru) ?? '';
        $this->email = $guru->email ?? '';
        $this->showModal = true;
    }

    public function simpan(AkunGuruService $akunGuru): void
    {
        $this->validate(['email' => 'required|email|max:191'], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 191 karakter.',
        ]);

        $akunGuru->registrasi(Guru::query()->findOrFail($this->guruId), $this->email);

        ToastMagic::success('Akun diregistrasi', "{$this->nama} bisa masuk dengan password tanggal lahir.");
        $this->reset();
        $this->dispatch('akun-guru-refresh');
    }

    public function render()
    {
        return view('manajemen::livewire.akun-guru.components.modal.registrasi');
    }
}
