<?php

namespace Modules\Manajemen\Livewire\AkunMurid;

use App\Helpers\ToastMagic;
use App\Models\Murid\Murid;
use App\Services\Murid\AkunMuridService;
use App\Services\Rombel\RombelFilterService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Laporan\Services\StudentAttendance\StudentAttendanceAccessScope;

class Manajemen extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $filterTingkat = null;

    public ?int $filterJurusan = null;

    public ?int $filterIndeks = null;

    /** null | aktif | nonaktif | belum-login | dihapus */
    public ?string $filterStatus = null;

    /** Middleware `access` tidak ikut berjalan pada request Livewire berikutnya. */
    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccess('manajemen-akun-murid'), 403);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    #[On('akun-murid-refresh')]
    public function refreshData(): void {}

    public function resetPassword(int $muridId, AkunMuridService $akunMurid): void
    {
        $murid = $this->muridTerjangkau()->findOrFail($muridId);
        $akunMurid->resetPassword($murid);

        ToastMagic::success('Password direset', "Password {$murid->nama} kembali ke tanggal lahir.");
    }

    public function aturStatus(int $muridId, bool $aktif, AkunMuridService $akunMurid): void
    {
        $murid = $this->muridTerjangkau()->findOrFail($muridId);
        $akunMurid->aturStatus($murid, $aktif);

        ToastMagic::success($aktif ? 'Akun diaktifkan' : 'Akun dinonaktifkan', $murid->nama);
    }

    public function buatAkun(int $muridId, AkunMuridService $akunMurid): void
    {
        $murid = $this->muridTerjangkau()->findOrFail($muridId);
        $akunMurid->buatAkun($murid);

        ToastMagic::success('Akun dibuat', "{$murid->nama} bisa masuk dengan password tanggal lahir.");
    }

    private function rombelIds(): ?array
    {
        return app(StudentAttendanceAccessScope::class)->accessibleRombelIds(auth()->user());
    }

    /** Wali kelas hanya menjangkau murid di rombelnya sendiri. */
    private function muridTerjangkau(): Builder
    {
        $rombelIds = $this->rombelIds();

        return Murid::query()
            ->aktif()
            ->when($rombelIds !== null, fn (Builder $q) => $q->whereIn('rombel_id', $rombelIds));
    }

    private function daftarMurid(RombelFilterService $filter)
    {
        $search = trim($this->search);

        return $this->muridTerjangkau()
            ->with(['akun', 'rombel.tingkat', 'rombel.jurusan', 'rombel.indeks'])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('nama', 'like', "%{$search}%")
                ->orWhere('nipd', 'like', "{$search}%")))
            ->when($this->filterStatus === 'dihapus', fn (Builder $q) => $q
                ->whereHas('akun', fn (Builder $q) => $q->whereNotNull('deleted_at')))
            ->when(in_array($this->filterStatus, ['aktif', 'nonaktif', 'belum-login'], true), fn (Builder $q) => $q
                ->whereDoesntHave('akun', fn (Builder $q) => $q->whereNotNull('deleted_at')))
            ->when($this->filterStatus === 'aktif', fn (Builder $q) => $q
                ->whereDoesntHave('akun', fn (Builder $q) => $q->where('is_active', false)))
            ->when($this->filterStatus === 'nonaktif', fn (Builder $q) => $q
                ->whereHas('akun', fn (Builder $q) => $q->where('is_active', false)))
            ->when($this->filterStatus === 'belum-login', fn (Builder $q) => $q
                ->whereDoesntHave('akun', fn (Builder $q) => $q->whereNotNull('login_terakhir_at')))
            ->tap(fn (Builder $q) => $filter->applyRombelFiltersToRelation(
                $q, 'rombel', $this->filterTingkat, $this->filterJurusan, $this->filterIndeks, null,
            ))
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(20);
    }

    public function render(RombelFilterService $filter, AkunMuridService $akunMurid)
    {
        $rombelIds = $this->rombelIds();

        return view('manajemen::livewire.akun-murid.manajemen', [
            'listMurid' => $this->daftarMurid($filter),
            'akunMurid' => $akunMurid,
            'listStatus' => [
                ['id' => 'aktif', 'nama' => 'Aktif'],
                ['id' => 'nonaktif', 'nama' => 'Nonaktif'],
                ['id' => 'belum-login', 'nama' => 'Belum pernah login'],
                ['id' => 'dihapus', 'nama' => 'Dihapus'],
            ],
            'listTingkat' => $filter->getRombelList(null, null, null, $rombelIds)
                ->pluck('tingkat')->filter()->unique('id')->sortBy('nama')->values(),
            'listJurusan' => $filter->getAvailableJurusan($this->filterTingkat, null, $this->filterIndeks, $rombelIds),
            'listIndeks' => $filter->getAvailableIndeks($this->filterTingkat, $this->filterJurusan, null, $rombelIds),
        ]);
    }
}
