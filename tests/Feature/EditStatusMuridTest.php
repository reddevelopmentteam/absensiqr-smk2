<?php

namespace Tests\Feature;

use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\DataMaster\Livewire\DataMurid\Edit;
use Modules\DataMaster\Livewire\DataMurid\Index;
use Tests\TestCase;

class EditStatusMuridTest extends TestCase
{
    use RefreshDatabase;

    private function murid(string $nama, string $nomor, string $status = 'aktif'): Murid
    {
        $rombel = Rombel::firstOrCreate([
            'tingkat_id' => Tingkat::firstOrCreate(['nama' => 'X'])->id,
            'jurusan_id' => Jurusan::firstOrCreate(['nama' => 'RPL'])->id,
        ], ['tahun_masuk' => '2026']);

        return Murid::create([
            'nama' => $nama,
            'nipd' => $nomor,
            'nisn' => '900'.$nomor,
            'jk' => 'L',
            'tempat_lahir' => 'Banjarmasin',
            'tanggal_lahir' => '2010-01-01',
            'status' => $status,
            'rombel_id' => $status === 'lulus' ? null : $rombel->id,
        ]);
    }

    private function rombel(string $tingkat): Rombel
    {
        return Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::firstOrCreate(['nama' => $tingkat])->id,
            'jurusan_id' => Jurusan::firstOrCreate(['nama' => 'RPL'])->id,
        ]);
    }

    public function test_murid_yang_masih_punya_kelas_tidak_bisa_dinonaktifkan(): void
    {
        $murid = $this->murid('Ahmad', '1');

        foreach (['X', 'XI', 'XII', 'XIII'] as $tingkat) {
            $rombel = $this->rombel($tingkat);
            $murid->update(['rombel_id' => $rombel->id]);

            // Termasuk saat kelasnya dikosongkan bersamaan.
            foreach ([$rombel->id, null] as $rombelId) {
                Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
                    ->set('status', 'nonaktif')
                    ->set('rombel_id', $rombelId)
                    ->call('update')
                    ->assertHasErrors('status')
                    ->assertSee("Murid masih di kelas {$tingkat} dan belum lulus.")
                    ->assertDispatched('toastMagic', fn ($event, $isi) => $isi['status'] === 'warning');

                $this->assertSame(['aktif', $rombel->id], [$murid->fresh()->status, $murid->fresh()->rombel_id]);
            }
        }
    }

    public function test_kelas_murid_aktif_tidak_bisa_dikosongkan_tetapi_bisa_dipindah(): void
    {
        $murid = $this->murid('Ahmad', '1');
        $tujuan = $this->rombel('XI');

        Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
            ->set('rombel_id', null)
            ->call('update')
            ->assertHasErrors('rombel_id')
            ->set('rombel_id', $tujuan->id)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame($tujuan->id, $murid->fresh()->rombel_id);
    }

    public function test_murid_tanpa_kelas_bisa_dinonaktifkan_dan_wajib_punya_kelas_untuk_aktif_lagi(): void
    {
        $murid = $this->murid('Ahmad', '1');
        $rombelId = $murid->rombel_id;
        $murid->update(['rombel_id' => null]);

        Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
            ->set('status', 'nonaktif')
            ->call('update')
            ->assertHasNoErrors();
        $this->assertSame('nonaktif', $murid->fresh()->status);

        Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
            ->set('status', 'aktif')
            ->call('update')
            ->assertHasErrors('rombel_id')
            ->set('rombel_id', $rombelId)
            ->call('update')
            ->assertHasNoErrors();
        $this->assertSame('aktif', $murid->fresh()->status);
    }

    public function test_murid_lulus_tidak_bisa_dimasukkan_ke_kelas_tanpa_diaktifkan(): void
    {
        $murid = $this->murid('Budi', '2', 'lulus');

        Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
            ->set('rombel_id', $this->rombel('X')->id)
            ->call('update')
            ->assertHasErrors('rombel_id')
            ->set('status', 'nonaktif')
            ->call('update')
            ->assertHasErrors('status');

        $this->assertSame(['lulus', null], [$murid->fresh()->status, $murid->fresh()->rombel_id]);
    }

    public function test_data_lama_yang_tidak_sesuai_aturan_tetap_bisa_disimpan(): void
    {
        $nonaktif = $this->murid('Citra', '3', 'nonaktif');
        $tanpaKelas = $this->murid('Doni', '4');
        $tanpaKelas->update(['rombel_id' => null]);

        foreach ([$nonaktif, $tanpaKelas] as $murid) {
            Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
                ->set('nama', 'Nama Baru')
                ->call('update')
                ->assertHasNoErrors();

            $this->assertSame(['Nama Baru', $murid->status], [$murid->fresh()->nama, $murid->fresh()->status]);
        }
    }

    public function test_status_di_luar_pilihan_ditolak(): void
    {
        $murid = $this->murid('Ahmad', '1');

        foreach (['lulus', 'ngawur', ''] as $status) {
            Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
                ->set('status', $status)
                ->call('update');

            $this->assertSame('aktif', $murid->fresh()->status);
        }
    }

    public function test_murid_lulus_tetap_lulus_saat_data_lain_disimpan(): void
    {
        $murid = $this->murid('Budi', '2', 'lulus');

        Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
            ->assertSet('status', 'lulus')
            ->set('nama', 'Budi Baru')
            ->call('update');

        $this->assertSame('Budi Baru', $murid->fresh()->nama);
        $this->assertSame('lulus', $murid->fresh()->status);
    }

    public function test_daftar_murid_menampilkan_yang_tidak_aktif_tanpa_yang_lulus(): void
    {
        $this->murid('Ahmad Aktif', '1');
        $this->murid('Citra Berhenti', '3', 'nonaktif');
        $this->murid('Budi Alumni', '2', 'lulus');

        Livewire::test(Index::class)
            ->assertSee(['Ahmad Aktif', 'Citra Berhenti', 'Tidak Aktif'])
            ->assertDontSee('Budi Alumni');
    }

    public function test_form_edit_menampilkan_pilihan_status(): void
    {
        $murid = $this->murid('Ahmad', '1');

        Livewire::test(Edit::class, ['muriduuid' => $murid->uuid])
            ->assertSeeInOrder(['Status Murid', 'Aktif', 'Tidak Aktif'])
            ->assertDontSee('Lulus');
    }
}
