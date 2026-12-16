<?php

namespace Modules\Manajemen\Livewire\AkunGuru\Components\Modal;

use App\Helpers\ToastMagic;
use App\Models\Guru\Guru;
use App\Models\Murid\Rombel\Rombel;
use App\Services\Guru\AkunGuruService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Manajemen\Livewire\AkunGuru\Concerns\KhususPengelolaAkunGuru;

class Kelas extends Component
{
    use KhususPengelolaAkunGuru;

    public bool $showModal = false;

    #[Locked]
    public ?int $guruId = null;

    #[Locked]
    public string $nama = '';

    public ?int $rombel_id = null;

    #[On('buka-kelas-guru')]
    public function buka(int $id): void
    {
        $guru = Guru::query()->findOrFail($id);

        $this->resetValidation();
        $this->guruId = $guru->id;
        $this->nama = $guru->nama;
        $this->rombel_id = $guru->guruRombel?->id;
        $this->showModal = true;
    }

    public function simpan(AkunGuruService $akunGuru): void
    {
        $akunGuru->aturKelas(Guru::query()->findOrFail($this->guruId), $this->rombel_id);

        ToastMagic::success('Kelas disimpan', $this->rombel_id
            ? "{$this->nama} sekarang wali kelas ".Rombel::query()->find($this->rombel_id)?->nama_lengkap.'.'
            : "{$this->nama} tidak lagi menjadi wali kelas.");
        $this->reset();
        $this->dispatch('akun-guru-refresh');
    }

    /** Kelas yang sudah punya wali lain tetap ditampilkan beserta nama walinya. */
    private function listRombel(): array
    {
        return Rombel::query()
            ->with(['tingkat', 'jurusan', 'indeks', 'waliGuru'])
            ->get()
            ->map(function (Rombel $rombel) {
                $wali = $rombel->waliGuru;
                $terisi = $wali && ! $wali->trashed() && $wali->id !== $this->guruId;

                return ['id' => $rombel->id, 'nama' => $rombel->nama_lengkap.($terisi ? " (wali: {$wali->nama})" : '')];
            })
            ->sortBy('nama', SORT_NATURAL)
            ->values()
            ->all();
    }

    public function render()
    {
        return view('manajemen::livewire.akun-guru.components.modal.kelas', [
            'listRombel' => $this->showModal ? $this->listRombel() : [],
        ]);
    }
}
