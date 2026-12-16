<?php

namespace Modules\Manajemen\Livewire\AkunGuru;

use App\Helpers\ToastMagic;
use App\Models\Guru\Guru;
use App\Services\Guru\AkunGuruService;
use App\Services\Rombel\RombelFilterService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Manajemen\Livewire\AkunGuru\Concerns\KhususPengelolaAkunGuru;

class Manajemen extends Component
{
    use KhususPengelolaAkunGuru, WithPagination;

    public string $search = '';

    public ?int $filterTingkat = null;

    public ?int $filterJurusan = null;

    public ?int $filterIndeks = null;

    /** null | tanpa-kelas | belum-registrasi | aktif | nonaktif */
    public ?string $filterStatus = null;

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    #[On('akun-guru-refresh')]
    public function refreshData(): void {}

    public function resetPassword(int $guruId, AkunGuruService $akunGuru): void
    {
        $guru = Guru::query()->findOrFail($guruId);

        $this->jalankan(
            fn () => $akunGuru->resetPassword($guru),
            'Password direset',
            "Password {$guru->nama} kembali ke tanggal lahir.",
        );
    }

    public function aturStatus(int $guruId, bool $aktif, AkunGuruService $akunGuru): void
    {
        $guru = Guru::query()->findOrFail($guruId);

        $this->jalankan(
            fn () => $akunGuru->aturStatus($guru, $aktif),
            $aktif ? 'Akun diaktifkan' : 'Akun dinonaktifkan',
            $guru->nama,
        );
    }

    private function jalankan(Closure $aksi, string $judul, string $pesan): void
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            ToastMagic::warning($e->getMessage());

            return;
        }

        ToastMagic::success($judul, $pesan);
    }

    private function daftarGuru(RombelFilterService $filter)
    {
        $search = trim($this->search);

        return Guru::query()
            ->with(['user.role', 'user.roles', 'guruRombel.tingkat', 'guruRombel.jurusan', 'guruRombel.indeks'])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('nama', 'like', "%{$search}%")
                ->orWhere('nuptk', 'like', "{$search}%")
                ->orWhere('nip', 'like', "{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $q) => $q->where('email', 'like', "%{$search}%"))))
            ->when($this->filterStatus === 'tanpa-kelas', fn (Builder $q) => $q
                ->whereNull('user_id')->whereDoesntHave('guruRombel'))
            ->when($this->filterStatus === 'belum-registrasi', fn (Builder $q) => $q
                ->whereNull('user_id')->whereHas('guruRombel'))
            ->when(in_array($this->filterStatus, ['aktif', 'nonaktif'], true), fn (Builder $q) => $q
                ->whereHas('user', fn (Builder $q) => $q->where('is_active', $this->filterStatus === 'aktif')))
            ->tap(fn (Builder $q) => $filter->applyRombelFiltersToRelation(
                $q, 'guruRombel', $this->filterTingkat, $this->filterJurusan, $this->filterIndeks, null,
            ))
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(20);
    }

    public function render(RombelFilterService $filter, AkunGuruService $akunGuru)
    {
        return view('manajemen::livewire.akun-guru.manajemen', [
            'listGuru' => $this->daftarGuru($filter),
            'akunGuru' => $akunGuru,
            'listStatus' => [
                ['id' => 'tanpa-kelas', 'nama' => 'Belum ada kelas'],
                ['id' => 'belum-registrasi', 'nama' => 'Belum diregistrasi'],
                ['id' => 'aktif', 'nama' => 'Aktif'],
                ['id' => 'nonaktif', 'nama' => 'Nonaktif'],
            ],
            'listTingkat' => $filter->getRombelList(null, null, null, null)
                ->pluck('tingkat')->filter()->unique('id')->sortBy('nama')->values(),
            'listJurusan' => $filter->getAvailableJurusan($this->filterTingkat, null, $this->filterIndeks, null),
            'listIndeks' => $filter->getAvailableIndeks($this->filterTingkat, $this->filterJurusan, null, null),
        ]);
    }
}
