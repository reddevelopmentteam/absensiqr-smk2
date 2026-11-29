<?php

namespace Tests\Feature;

use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Indeks;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Manajemen\Livewire\MuridFoto\Create;
use Modules\Manajemen\Livewire\MuridFoto\Edit;
use Tests\TestCase;

class MuridFotoUploadTest extends TestCase
{
    use RefreshDatabase;

    private Rombel $rombel;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->rombel = Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::create(['nama' => 'X'])->id,
            'jurusan_id' => Jurusan::create(['nama' => 'RPL'])->id,
            'indeks_id' => Indeks::create(['nama' => 'A'])->id,
        ]);
    }

    private function makeMurid(?string $imagePath = null): Murid
    {
        $this->sequence++;

        return Murid::create([
            'nama' => 'Murid Uji '.$this->sequence,
            'nipd' => '100'.$this->sequence,
            'nisn' => '200'.$this->sequence,
            'jk' => 'L',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2010-01-01',
            'rombel_id' => $this->rombel->id,
            'image_path' => $imagePath,
        ]);
    }

    private function diskPath(string $imagePath): string
    {
        return ltrim(str_replace('/storage/', '', $imagePath), '/');
    }

    public function test_admin_dapat_menambahkan_foto_murid(): void
    {
        $murid = $this->makeMurid();

        Livewire::test(Create::class)
            ->set('murid_id', $murid->id)
            ->set('image', UploadedFile::fake()->image('foto-murid.jpg', 400, 600))
            ->call('store')
            ->assertHasNoErrors();

        $murid->refresh();

        $this->assertNotNull($murid->image_path);
        $this->assertStringContainsString('/storage/murid/', $murid->image_path);
        $this->assertStringEndsWith('.jpg', $murid->image_path);
        Storage::disk('public')->assertExists($this->diskPath($murid->image_path));
    }

    public function test_foto_webp_hasil_kompresi_tersimpan_dengan_ekstensi_webp(): void
    {
        $murid = $this->makeMurid();

        Livewire::test(Create::class)
            ->set('murid_id', $murid->id)
            ->set('image', UploadedFile::fake()->image('foto-murid.webp', 400, 600)->mimeType('image/webp'))
            ->call('store')
            ->assertHasNoErrors();

        $murid->refresh();

        $this->assertStringEndsWith('.webp', $murid->image_path);
        Storage::disk('public')->assertExists($this->diskPath($murid->image_path));
    }

    public function test_edit_menampilkan_foto_lama_dan_mempertahankannya_tanpa_upload_baru(): void
    {
        Storage::disk('public')->put('murid/x-a/foto-lama.jpg', 'isi-foto-lama');

        $murid = $this->makeMurid('/storage/murid/x-a/foto-lama.jpg');

        Livewire::test(Edit::class)
            ->set('murid_id', $murid->id)
            ->assertSet('selectedImagePath', '/storage/murid/x-a/foto-lama.jpg');

        $this->assertSame('/storage/murid/x-a/foto-lama.jpg', $murid->fresh()->image_path);
        Storage::disk('public')->assertExists('murid/x-a/foto-lama.jpg');
    }

    public function test_ganti_foto_menyimpan_path_baru_dan_menghapus_foto_lama(): void
    {
        Storage::disk('public')->put('murid/x-a/foto-lama.jpg', 'isi-foto-lama');

        $murid = $this->makeMurid('/storage/murid/x-a/foto-lama.jpg');

        Livewire::test(Edit::class)
            ->set('murid_id', $murid->id)
            ->set('image', UploadedFile::fake()->image('foto-baru.jpg', 400, 600))
            ->call('store')
            ->assertHasNoErrors();

        $murid->refresh();

        $this->assertNotSame('/storage/murid/x-a/foto-lama.jpg', $murid->image_path);
        Storage::disk('public')->assertExists($this->diskPath($murid->image_path));
        Storage::disk('public')->assertMissing('murid/x-a/foto-lama.jpg');
    }

    public function test_foto_murid_lain_tidak_tertimpa_atau_terhapus(): void
    {
        Storage::disk('public')->put('murid/x-a/foto-lama.jpg', 'isi-foto-lama');
        Storage::disk('public')->put('murid/x-a/foto-murid-lain.jpg', 'isi-murid-lain');

        $murid = $this->makeMurid('/storage/murid/x-a/foto-lama.jpg');
        $muridLain = $this->makeMurid('/storage/murid/x-a/foto-murid-lain.jpg');

        Livewire::test(Edit::class)
            ->set('murid_id', $murid->id)
            ->set('image', UploadedFile::fake()->image('foto-baru.jpg', 400, 600))
            ->call('store')
            ->assertHasNoErrors();

        $this->assertSame('/storage/murid/x-a/foto-murid-lain.jpg', $muridLain->fresh()->image_path);
        Storage::disk('public')->assertExists('murid/x-a/foto-murid-lain.jpg');
    }

    public function test_form_tambah_dan_edit_menyediakan_area_drag_and_drop(): void
    {
        $murid = $this->makeMurid();

        Livewire::test(Create::class)
            ->assertSeeHtml('@drop.prevent="handleDrop($event)"')
            ->assertSeeHtml('@dragenter.prevent')
            ->assertSee('Pilih / Tarik Gambar Murid')
            ->assertSee('Lepaskan foto di sini');

        Livewire::test(Edit::class)
            ->set('murid_id', $murid->id)
            ->assertSeeHtml('@drop.prevent="handleDrop($event)"')
            ->assertSeeHtml('@dragenter.prevent')
            ->assertSee('Pilih / Tarik Gambar Murid')
            ->assertSee('Lepaskan foto di sini');
    }

    public function test_halaman_edit_memilih_murid_dari_query_string(): void
    {
        Storage::disk('public')->put('murid/x-a/foto-lama.jpg', 'isi-foto-lama');

        $murid = $this->makeMurid('/storage/murid/x-a/foto-lama.jpg');

        Livewire::withQueryParams(['murid' => $murid->uuid])
            ->test(Edit::class)
            ->assertSet('murid_id', $murid->id)
            ->assertSet('selectedImagePath', '/storage/murid/x-a/foto-lama.jpg');
    }

    public function test_validasi_gambar_tetap_aktif(): void
    {
        $murid = $this->makeMurid();

        Livewire::test(Create::class)
            ->set('murid_id', $murid->id)
            ->set('image', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('store')
            ->assertDispatched('toastMagic');

        $this->assertNull($murid->fresh()->image_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
