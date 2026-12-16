<?php

namespace Tests\Feature;

use App\Imports\DataMuridImport;
use App\Models\Murid\AbsenMurid;
use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Indeks;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Manajemen\Livewire\GenerateQR\Generate;
use Modules\ScanQR\Services\AttendanceProcessingService;
use Tests\TestCase;

class CekMuridTest extends TestCase
{
    use RefreshDatabase;

    private function murid(array $isi = []): Murid
    {
        $rombel = Rombel::firstOr(fn () => Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::create(['nama' => 'XI'])->id,
            'jurusan_id' => Jurusan::create(['nama' => 'RPL'])->id,
            'indeks_id' => Indeks::create(['nama' => 'A'])->id,
        ]));

        return Murid::create([
            'nama' => 'Budi Contoh', 'nipd' => '4455', 'nisn' => '0091234567', 'jk' => 'L',
            'tempat_lahir' => 'Martapura', 'tanggal_lahir' => '2009-01-17', 'alamat' => 'Jalan Rahasia 9',
            'hp' => '081234500000', 'nama_ibu' => 'Ibu Rahasia', 'rombel_id' => $rombel->id, ...$isi,
        ]);
    }

    public function test_murid_aktif_hanya_menampilkan_data_seperlunya(): void
    {
        $murid = $this->murid(['image_path' => '/storage/foto.jpg']);

        $halaman = $this->get('/CEK/'.$murid->kode_cek)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee(['Murid aktif', 'Budi Contoh', 'Tingkat', 'XI RPL A', '009****567', '/storage/foto.jpg'])
            ->assertDontSee([$murid->uuid, '0091234567', '4455', 'Martapura', '2009-01-17', 'Januari 2009', 'Rahasia', '0812345']);

        $this->assertStringContainsString('no-store', $halaman->headers->get('Cache-Control'));

        $this->get('/cek/'.strtolower($murid->kode_cek))->assertOk()->assertSee('Murid aktif');
    }

    public function test_murid_tidak_aktif_hanya_menampilkan_nama(): void
    {
        $lulus = $this->murid(['status' => 'lulus', 'rombel_id' => null, 'image_path' => '/storage/foto.jpg']);
        $pindah = $this->murid(['nama' => 'Sari', 'nipd' => '2', 'nisn' => '0092222222', 'status' => 'nonaktif', 'rombel_id' => null]);
        $dihapus = $this->murid(['nama' => 'Tono', 'nipd' => '3', 'nisn' => '0093333333']);
        $dihapus->delete();

        $rahasia = ['Murid aktif', 'XI RPL A', '009****', '/storage/foto.jpg'];
        $this->get('/CEK/'.$lulus->kode_cek)->assertOk()->assertSee(['Tidak aktif, sudah lulus', 'Budi Contoh'])->assertDontSee($rahasia);
        $this->get('/CEK/'.$pindah->kode_cek)->assertOk()->assertSee(['Tidak aktif', 'Sari'])->assertDontSee([...$rahasia, 'lulus']);
        $this->get('/CEK/'.$dihapus->kode_cek)->assertOk()->assertSee(['Tidak aktif', 'Tono'])->assertDontSee($rahasia);
    }

    public function test_status_dicek_bersama_kelas_dan_tingkat(): void
    {
        $murid = $this->murid(['image_path' => '/storage/foto.jpg']);
        $rombel = fn (?string $tingkat) => $tingkat ? Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::firstOrCreate(['nama' => $tingkat])->id,
            'jurusan_id' => Jurusan::first()->id,
        ]) : null;

        foreach ([
            ['aktif', 'X', 'Murid aktif'],
            ['aktif', 'XII', 'Murid aktif'],
            ['aktif', null, 'Belum bisa dipastikan'],
            ['aktif', 'Persiapan', 'Belum bisa dipastikan'],
            ['lulus', 'XII', 'Tidak aktif, sudah lulus'],
            ['lulus', 'X', 'Belum bisa dipastikan'],
            ['nonaktif', 'XI', 'Belum bisa dipastikan'],
            ['nonaktif', null, 'Tidak aktif'],
        ] as [$status, $tingkat, $judul]) {
            $murid->update(['status' => $status, 'rombel_id' => $rombel($tingkat)?->id]);

            $halaman = $this->get('/CEK/'.$murid->kode_cek)->assertOk()->assertSee(">{$judul}</h1>", false)->assertSee('Budi Contoh');

            if ($judul !== 'Murid aktif') {
                $halaman->assertDontSee(['/storage/foto.jpg', '009****', 'RPL']);
            }
        }

        $dihapus = $rombel('XI');
        $murid->update(['status' => 'aktif', 'rombel_id' => $dihapus->id]);
        $dihapus->delete();
        $this->get('/CEK/'.$murid->kode_cek)->assertSee('Belum bisa dipastikan');
    }

    public function test_kode_salah_dan_uuid_tidak_dikenal(): void
    {
        $murid = $this->murid();

        foreach (['SALAH', $murid->uuid, $murid->nipd, (string) $murid->id] as $kode) {
            $this->get('/CEK/'.$kode)->assertNotFound()->assertSee('Kartu tidak dikenal')->assertDontSee('Budi Contoh');
        }
    }

    public function test_pengecekan_dibatasi_per_menit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/CEK/SALAH')->assertNotFound();
        }

        $this->get('/CEK/SALAH')->assertTooManyRequests();
    }

    public function test_alamat_qr_memakai_app_url_dengan_huruf_besar(): void
    {
        config(['app.url' => 'http://absensi-skenda.com/']);
        $murid = $this->murid();

        $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $murid->kode_cek);
        $this->assertSame('HTTP://ABSENSI-SKENDA.COM/CEK/'.$murid->kode_cek, $murid->url_cek);
    }

    public function test_data_kartu_memuat_alamat_qr(): void
    {
        $murid = $this->murid();

        Livewire::test(Generate::class)
            ->call('startGenerate', 'horizontal', 'standar')
            ->assertDispatched('generate-qr', fn ($event, $isi) => $isi['dataMurid'][0]['url_cek'] === $murid->url_cek
                && $isi['dataMurid'][0]['uuid'] === $murid->uuid);

        $this->assertSame($murid->url_cek, $murid->fresh()->load('rombel.jurusan')->toArray()['url_cek']);
    }

    public function test_migrasi_mengisi_murid_lama_termasuk_yang_dihapus(): void
    {
        $murid = $this->murid();
        $dihapus = $this->murid(['nipd' => '2', 'nisn' => '0092222222']);
        $dihapus->delete();
        $migrasi = require database_path('migrations/2026_12_16_000002_add_kode_cek_to_murid_table.php');

        $migrasi->down();
        $migrasi->up();

        $kode = DB::table('murid')->whereIn('id', [$murid->id, $dihapus->id])->pluck('kode_cek');
        $this->assertCount(2, $kode->filter()->unique());
    }

    public function test_impor_mengisi_kode_dan_tidak_menggantinya(): void
    {
        $baris = fn (string $nama) => collect([collect([
            'nama' => $nama, 'nipd' => '77', 'nisn' => '0097777777', 'jk' => 'L',
            'tempat_lahir' => 'Banjarmasin', 'tanggal_lahir' => '2009-05-05',
        ])]);

        (new DataMuridImport)->collection($baris('Nama Lama'));
        $kode = Murid::where('nipd', '77')->value('kode_cek');
        $this->assertNotEmpty($kode);

        (new DataMuridImport)->collection($baris('Nama Baru'));
        $murid = Murid::where('nipd', '77')->sole();
        $this->assertSame(['Nama Baru', $kode], [$murid->nama, $murid->kode_cek]);
    }

    public function test_scanner_absensi_menolak_qr_belakang(): void
    {
        $murid = $this->murid();

        $hasil = app(AttendanceProcessingService::class)->process($murid->url_cek);

        $this->assertStringContainsString('Balik kartu', json_encode($hasil['scanResult']));
        $this->assertSame(0, AbsenMurid::count());
    }
}
