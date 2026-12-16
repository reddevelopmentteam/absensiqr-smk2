<?php

namespace Tests\Feature;

use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Manajemen\Livewire\TahunAjaran\Manajemen;
use Tests\TestCase;

class KenaikanTahunAjaranTest extends TestCase
{
    use RefreshDatabase;

    private function murid(string $tingkat, string $nomor): Murid
    {
        $rombel = Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::firstOrCreate(['nama' => $tingkat])->id,
            'jurusan_id' => Jurusan::firstOrCreate(['nama' => 'RPL'])->id,
        ]);

        return Murid::create([
            'nama' => 'Murid '.$tingkat,
            'nipd' => $nomor,
            'nisn' => '900'.$nomor,
            'jk' => 'L',
            'tempat_lahir' => 'Banjarmasin',
            'tanggal_lahir' => '2010-01-01',
            'rombel_id' => $rombel->id,
        ]);
    }

    public function test_kelas_xii_lulus_dan_tidak_naik_ke_xiii(): void
    {
        $x = $this->murid('X', '1');
        $xi = $this->murid('XI', '2');
        $xii = $this->murid('XII', '3');

        Livewire::test(Manajemen::class)->call('prosesKenaikanKelas');

        $this->assertSame('XI', $x->fresh()->rombel->tingkat->nama);
        $this->assertSame('XII', $xi->fresh()->rombel->tingkat->nama);
        $this->assertNull($xii->fresh()->rombel_id);
        $this->assertSame('lulus', $xii->fresh()->status);
        $this->assertDatabaseMissing('tingkat', ['nama' => 'XIII']);
    }

    public function test_murid_yang_terlanjur_di_xiii_ikut_diluluskan(): void
    {
        $xiii = $this->murid('XIII', '4');

        Livewire::test(Manajemen::class)->call('prosesKenaikanKelas');

        $this->assertNull($xiii->fresh()->rombel_id);
        $this->assertSame('lulus', $xiii->fresh()->status);
    }

    public function test_murid_dengan_tingkat_tidak_dikenal_dilewati(): void
    {
        $x = $this->murid('X', '1');
        $aneh = $this->murid('Persiapan', '5');
        $tanpaKelas = $this->murid('X', '6');
        $tanpaKelas->update(['rombel_id' => null]);
        $rombelAneh = $aneh->rombel_id;

        Livewire::test(Manajemen::class)->call('prosesKenaikanKelas')
            ->assertDispatched('toastMagic', fn ($event, $isi) => str_contains($isi['message'], 'dipromosikan: 1 murid. Lulus: 0 murid. Dilewati: 2 murid'));

        $this->assertSame('XI', $x->fresh()->rombel->tingkat->nama);
        $this->assertSame(['aktif', $rombelAneh], [$aneh->fresh()->status, $aneh->fresh()->rombel_id]);
        $this->assertSame('aktif', $tanpaKelas->fresh()->status);
    }

    public function test_tahun_ajaran_yang_sama_tidak_bisa_diproses_dua_kali(): void
    {
        $this->travelTo('2026-12-16 14:00:00');
        $murid = $this->murid('X', '1');
        $proses = fn () => Livewire::test(Manajemen::class)->call('prosesKenaikanKelas');
        $tingkat = fn () => $murid->fresh()->rombel->tingkat->nama;

        $proses();
        $this->assertSame('XI', $tingkat());

        $proses()->assertDispatched('toastMagic', fn ($event, $isi) => $isi['title'] === 'Kenaikan kelas ditolak');
        $this->travelTo('2027-06-30 10:00:00');
        $proses();
        $this->assertSame('XI', $tingkat());

        $this->travelTo('2027-07-01 10:00:00');
        $proses();
        $this->assertSame('XII', $tingkat());

        // Diproses Juli, lalu tahun berikutnya Juni: labelnya sama, tetapi ini proses yang sah.
        $this->travelTo('2028-06-20 10:00:00');
        $proses();
        $this->assertSame('lulus', $murid->fresh()->status);
    }
}
