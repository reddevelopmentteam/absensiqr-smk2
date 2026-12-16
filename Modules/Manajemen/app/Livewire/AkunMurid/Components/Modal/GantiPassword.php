<?php

namespace Modules\Manajemen\Livewire\AkunMurid\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Murid\Murid;
use App\Services\Murid\AkunMuridService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Laporan\Services\StudentAttendance\StudentAttendanceAccessScope;

class GantiPassword extends Component
{
    public bool $showModal = false;

    #[Locked]
    public ?int $muridId = null;

    #[Locked]
    public string $nama = '';

    public string $password = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccess('manajemen-akun-murid'), 403);
    }

    #[On('buka-ganti-password-murid')]
    public function buka(int $id): void
    {
        $murid = $this->cariMurid($id);

        $this->resetValidation();
        $this->muridId = $murid->id;
        $this->nama = $murid->nama;
        $this->password = '';
        $this->showModal = true;
    }

    public function simpan(AkunMuridService $akunMurid): void
    {
        $this->validate(['password' => 'required|string|min:8|max:72'], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 72 karakter.',
        ]);

        $akunMurid->gantiPassword($this->cariMurid((int) $this->muridId), $this->password);

        ToastMagic::success('Password diganti', "Password {$this->nama} berhasil diperbarui.");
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
        return view('manajemen::livewire.akun-murid.components.modal.ganti-password');
    }
}
