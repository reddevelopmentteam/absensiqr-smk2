<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Murid\Beranda;
use App\Livewire\Murid\Kalender;
use App\Livewire\Murid\Profil;
use App\Livewire\Murid\Riwayat;
use App\Models\Guru\Guru;
use App\Models\Murid\AbsenMurid;
use App\Models\Murid\AkunMurid;
use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Indeks;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use App\Models\Role;
use App\Models\User;
use App\Services\Murid\AkunMuridService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Manajemen\Livewire\AkunMurid\Components\Modal\GantiPassword;
use Modules\Manajemen\Livewire\AkunMurid\Components\Modal\Hapus;
use Modules\Manajemen\Livewire\AkunMurid\Manajemen;
use Tests\TestCase;

class AkunMuridTest extends TestCase
{
    use RefreshDatabase;

    private function murid(string $nipd = '1001', array $data = []): Murid
    {
        $rombel = Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::firstOrCreate(['nama' => 'X'])->id,
            'jurusan_id' => Jurusan::firstOrCreate(['nama' => 'RPL'])->id,
            'indeks_id' => Indeks::create(['nama' => 'K'.$nipd])->id,
        ]);

        return Murid::create([
            'nama' => 'Murid '.$nipd, 'nipd' => $nipd, 'nisn' => '9'.$nipd, 'jk' => 'L',
            'tempat_lahir' => 'Banjarmasin', 'tanggal_lahir' => '2009-01-17', 'rombel_id' => $rombel->id,
            ...$data,
        ]);
    }

    private function staf(int $id, string $nama, array $permissions = []): User
    {
        $role = Role::query()->find($id)
            ?? Role::query()->forceCreate(['id' => $id, 'name' => $nama, 'permissions' => $permissions]);

        return User::query()->create([
            'name' => $nama, 'email' => "staf{$id}@example.test", 'password' => 'password', 'role_id' => $role->id,
        ]);
    }

    private function masuk(string $nipd, string $password)
    {
        return Livewire::test(Login::class)->set('identitas', $nipd)->set('password', $password)->call('login');
    }

    public function test_murid_login_dengan_nipd_dan_tanggal_lahir(): void
    {
        $murid = $this->murid();

        $this->masuk('1001', '20090117')->assertHasNoErrors()->assertRedirect(route('murid.beranda'));

        $this->assertSame($murid->id, auth('murid')->user()->murid_id);
        $this->assertGuest('web');
        $this->assertNotNull($murid->akun()->first()->login_terakhir_at);
        foreach (['beranda', 'kalender', 'riwayat', 'profil'] as $halaman) {
            $this->get("/murid/{$halaman}")->assertOk()->assertSee('Murid 1001');
        }
        $this->get('/')->assertRedirect(route('murid.beranda'));

        // Sesi murid tidak boleh membuka halaman staf.
        auth()->shouldUse('web');
        $this->get('/mpanel')->assertRedirect(route('login-page'));
    }

    public function test_login_ditolak_untuk_kredensial_salah_dan_murid_tidak_aktif(): void
    {
        $this->murid();
        $this->murid('1002', ['status' => 'nonaktif']);
        $this->murid('1003')->delete();

        $this->masuk('1001', '17012009')->assertDispatched('toastMagic', title: 'Login gagal!');
        $this->masuk('1002', '20090117')->assertDispatched('toastMagic', title: 'Login gagal!');
        $this->masuk('1003', '20090117')->assertDispatched('toastMagic', title: 'Login gagal!');
        $this->assertGuest('murid');
    }

    public function test_staf_yang_sudah_login_diarahkan_ke_panel(): void
    {
        $this->actingAs($this->staf(1, 'Super Admin'))->get('/')->assertRedirect(route('home'));
        $this->get('/murid/login')->assertRedirect('/');
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $this->murid();

        foreach (range(1, 5) as $i) {
            $this->masuk('1001', 'salah');
        }

        $this->masuk('1001', '20090117')->assertDispatched('toastMagic', title: 'Terlalu banyak percobaan login.');
        $this->assertGuest('murid');
    }

    public function test_tamu_dan_staf_tidak_bisa_membuka_halaman_murid(): void
    {
        $halaman = ['beranda', 'kalender', 'riwayat', 'profil'];

        foreach ($halaman as $nama) {
            $this->get("/murid/{$nama}")->assertRedirect(route('login-page'));
        }

        $this->actingAs($this->staf(1, 'Super Admin'));

        foreach ($halaman as $nama) {
            $this->get("/murid/{$nama}")->assertRedirect(route('login-page'));
        }
    }

    public function test_riwayat_hanya_menampilkan_absensi_sendiri_per_bulan(): void
    {
        $this->travelTo('2026-12-16 08:00:00');
        $murid = $this->murid();
        $lain = $this->murid('1002');
        $absen = fn (Murid $m, string $tanggal, string $status, string $ket) => AbsenMurid::create([
            'murid_id' => $m->id, 'tanggal' => $tanggal, 'status' => $status, 'keterangan' => $ket,
        ]);
        $absen($murid, '2026-12-01', 'Hadir', 'awal-desember');
        $absen($murid, '2026-12-15', 'Masuk', 'belum-pulang');
        $absen($murid, '2026-11-30', 'Alpa', 'akhir-november');
        $absen($lain, '2026-12-15', 'Sakit', 'punya-orang-lain');

        $this->masuk('1001', '20090117');

        Livewire::test(Riwayat::class)
            ->assertSee(['awal-desember', 'belum-pulang', 'Desember 2026'])
            ->assertDontSee(['akhir-november', 'punya-orang-lain'])
            ->assertViewHas('ringkasan', fn ($r) => $r[0]['label'] === 'Hadir' && $r[0]['total'] === 2)
            ->set('bulan', '2027-01')
            ->assertSee('Desember 2026')
            ->set('bulan', '2026-11')
            ->assertSee('akhir-november')
            ->assertDontSee('awal-desember')
            ->set('bulan', 'ngawur')
            ->assertSee('Desember 2026');
    }

    public function test_grafik_riwayat_menghitung_kehadiran_dan_jam_datang(): void
    {
        $this->travelTo('2026-12-16 08:00:00');
        $murid = $this->murid();
        foreach ([
            ['2026-06-30', 'Alpa', null],
            ['2026-07-01', 'Sakit', null],
            ['2026-12-01', 'Hadir', '06:50:00'],
            ['2026-12-02', 'Terlambat', '07:30:00'],
            ['2026-12-03', 'Alpa', null],
            ['2026-12-16', 'Masuk', '06:40:00'],
        ] as [$tanggal, $status, $masuk]) {
            AbsenMurid::create(['murid_id' => $murid->id, 'tanggal' => $tanggal, 'status' => $status, 'waktu_masuk' => $masuk]);
        }
        $this->masuk('1001', '20090117');

        Livewire::test(Riwayat::class)
            ->assertViewHas('persen', 75)
            ->assertViewHas('jamDatang', fn ($j) => $j['rataRata'] === '07:00'
                && array_column($j['titik'], 'jam') === ['06:50', '07:30', '06:40'])
            // Bulan tanpa jam datang.
            ->set('bulan', '2026-06')
            ->assertViewHas('persen', 0)
            ->assertViewHas('jamDatang', null)
            ->set('bulan', '2026-05')
            ->assertViewHas('persen', null)
            ->assertSee('Belum ada catatan absensi di Mei 2026.');

        Livewire::test(Beranda::class)
            ->assertViewHas('persen', 75)
            ->assertViewHas('hariIni', fn ($absen) => $absen->status === 'Masuk')
            ->assertViewHas('terakhir', fn ($absen) => $absen->count() === 5)
            ->assertViewHas('semester', fn ($s) => array_column($s, 'nilai') === ['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12']
                && array_column($s, 'total') === [1, 0, 0, 0, 0, 4]);

        // Semester genap, tanpa catatan hari ini.
        $this->travelTo('2026-06-29 08:00:00');
        Livewire::test(Beranda::class)
            ->assertViewHas('hariIni', null)
            ->assertViewHas('semester', fn ($s) => $s[0]['nilai'] === '2026-01' && $s[5]['total'] === 1);
    }

    public function test_riwayat_membandingkan_bulan_lalu_dan_menghitung_per_pekan(): void
    {
        $this->travelTo('2026-04-20 08:00:00');
        $murid = $this->murid();
        $lain = $this->murid('1002');
        foreach ([
            '2026-01-05' => 'Hadir',
            '2026-02-07' => 'Hadir', '2026-02-08' => 'Terlambat', '2026-02-14' => 'Masuk', '2026-02-28' => 'Sakit',
            '2026-03-31' => 'Alpa',
        ] as $tanggal => $status) {
            AbsenMurid::create(['murid_id' => $murid->id, 'tanggal' => $tanggal, 'status' => $status]);
        }
        AbsenMurid::create(['murid_id' => $lain->id, 'tanggal' => '2026-02-15', 'status' => 'Alpa']);
        AbsenMurid::create(['murid_id' => $lain->id, 'tanggal' => '2025-12-15', 'status' => 'Alpa']);
        $this->masuk('1001', '20090117');

        $kartu = fn (string $bulan, string $kunci) => fn (array $semua) => collect($semua)->firstWhere('nilai', $bulan)[$kunci];
        $isi = fn (string $bulan, string $kunci, mixed $harapan) => fn (array $semua) => $kartu($bulan, $kunci)($semua) === $harapan;
        $bulan = fn (string ...$harapan) => fn (array $semua) => array_column($semua, 'nilai') === $harapan;

        Livewire::test(Riwayat::class)
            // Tahun 2025 hanya milik murid lain.
            ->assertViewHas('tahunPertama', 2026)
            ->assertSee(['Pilih bulan', 'September'])
            ->assertDontSee(['Bulan sebelumnya', 'Bulan berikutnya'])
            // Korsel: dari awal tahun catatan pertama sampai bulan ini.
            ->assertViewHas('kartuBulan', $bulan('2026-01', '2026-02', '2026-03', '2026-04'))
            ->set('bulan', '2026-02')
            ->assertViewHas('persen', 75)
            ->assertViewHas('kartuBulan', $isi('2026-02', 'persen', 75))
            ->assertViewHas('kartuBulan', $isi('2026-02', 'persenLalu', 100))
            ->assertSee(['Kehadiran Februari 2026', '-25%', 'dibanding Januari (100%)'])
            ->assertViewHas('kartuBulan', $isi('2026-02', 'pekan', [
                ['label' => '1-7', 'datang' => 1, 'tidak' => 0],
                ['label' => '8-14', 'datang' => 2, 'tidak' => 0],
                ['label' => '15-21', 'datang' => 0, 'tidak' => 0],
                ['label' => '22-28', 'datang' => 0, 'tidak' => 1],
            ]))
            ->assertViewHas('kartuBulan', fn ($k) => $kartu('2026-03', 'pekan')($k)[4] === ['label' => '29-31', 'datang' => 0, 'tidak' => 1])
            // Bulan lalu atau bulan ini tanpa catatan: tidak ada yang dibandingkan.
            ->assertViewHas('kartuBulan', $isi('2026-01', 'persenLalu', null))
            ->assertViewHas('kartuBulan', $isi('2026-04', 'persen', null))
            ->assertDontSee(['dibanding Desember', 'dibanding Maret'])
            // Bulan dari alamat halaman bisa lebih lama daripada pilihan di popup.
            ->set('bulan', '2025-11')
            ->assertViewHas('kartuBulan', $bulan('2025-08', '2025-09', '2025-10', '2025-11', '2025-12', '2026-01', '2026-02'));

        $this->travelTo('2026-12-16 08:00:00');
        Livewire::test(Riwayat::class)
            ->set('bulan', '2026-06')
            ->assertViewHas('kartuBulan', $bulan('2026-03', '2026-04', '2026-05', '2026-06', '2026-07', '2026-08', '2026-09'));

        // Catatan pertama murid lain di Desember 2025: bulan sebelumnya tetap ada setelah ditinggalkan.
        $this->masuk('1002', '20090117');
        Livewire::test(Riwayat::class)
            ->set('bulan', '2025-11')
            ->set('bulan', '2025-12')
            ->assertViewHas('kartuBulan', $bulan('2025-09', '2025-10', '2025-11', '2025-12', '2026-01', '2026-02', '2026-03'));
    }

    public function test_beranda_dan_kalender_hanya_menampilkan_absensi_sendiri(): void
    {
        $this->travelTo('2026-12-16 08:00:00');
        $murid = $this->murid();
        $lain = $this->murid('1002');
        AbsenMurid::create(['murid_id' => $murid->id, 'tanggal' => '2026-12-02', 'status' => 'Izin', 'keterangan' => 'punya-sendiri']);
        AbsenMurid::create(['murid_id' => $lain->id, 'tanggal' => '2026-12-03', 'status' => 'Sakit', 'keterangan' => 'punya-orang-lain']);
        $this->masuk('1001', '20090117');

        Livewire::test(Beranda::class)->assertSee('punya-sendiri')->assertDontSee('punya-orang-lain');
        Livewire::test(Kalender::class)
            ->assertViewHas('perTanggal', fn ($hari) => $hari->keys()->all() === [2])
            ->assertViewHas('tahunPertama', 2026)
            ->assertSee('Pilih bulan')
            ->assertDontSee(['Bulan sebelumnya', 'Bulan berikutnya'])
            ->set('bulan', '2026-11')
            ->assertSee('November 2026')
            ->assertViewHas('perTanggal', fn ($hari) => $hari->isEmpty());
    }

    public function test_murid_mengganti_password_sendiri(): void
    {
        $this->murid();
        $service = app(AkunMuridService::class);
        $this->masuk('1001', '20090117');
        $isi = fn (string $lama, string $baru, ?string $ulang = null) => Livewire::test(Profil::class)
            ->set('passwordLama', $lama)->set('passwordBaru', $baru)->set('passwordBaru_confirmation', $ulang ?? $baru)
            ->call('gantiPassword');

        $isi('20090117', 'pendek')->assertHasErrors('passwordBaru');
        $isi('20090117', 'rahasia-baru', 'lain-sendiri')->assertHasErrors('passwordBaru');
        $isi('20090117', '20090117')->assertHasErrors('passwordBaru');
        $isi('salah', 'rahasia-baru')->assertHasErrors('passwordLama');
        $this->assertNotNull($service->cekKredensial('1001', '20090117'));

        $sidikLama = session('akun_murid.sidik_password');
        $isi('20090117', 'rahasia-baru')->assertHasNoErrors()->assertSet('passwordLama', '');
        $this->assertNull($service->cekKredensial('1001', '20090117'));
        $this->assertNotNull($service->cekKredensial('1001', 'rahasia-baru'));

        // Perangkat ini tetap masuk.
        auth()->forgetGuards();
        $this->get('/murid/profil')->assertOk();

        // Perangkat lain masih memegang sidik password lama.
        auth()->forgetGuards();
        $this->withSession(['akun_murid.sidik_password' => $sidikLama])
            ->get('/murid/profil')->assertRedirect(route('login-page'));
    }

    public function test_percobaan_password_lama_dibatasi(): void
    {
        $this->murid();
        $this->masuk('1001', '20090117');
        $halaman = Livewire::test(Profil::class)
            ->set('passwordBaru', 'rahasia-baru')->set('passwordBaru_confirmation', 'rahasia-baru')
            ->set('passwordLama', 'salah');

        foreach (range(1, 5) as $i) {
            $halaman->call('gantiPassword');
        }

        $halaman->set('passwordLama', '20090117')->call('gantiPassword')->assertSee('Terlalu banyak percobaan.');
        $this->assertNotNull(app(AkunMuridService::class)->cekKredensial('1001', '20090117'));
    }

    public function test_sesi_murid_berakhir_saat_akun_dinonaktifkan_atau_password_diganti(): void
    {
        $murid = $this->murid();
        $service = app(AkunMuridService::class);

        foreach ([
            fn () => $service->aturStatus($murid, false),
            fn () => $service->gantiPassword($murid, 'rahasia-baru'),
        ] as $ubah) {
            AkunMurid::query()->forceDelete();
            $this->masuk('1001', '20090117');
            $this->get('/murid/riwayat')->assertOk();

            $ubah();
            auth()->forgetGuards();

            $this->get('/murid/riwayat')->assertRedirect(route('login-page'));
            $this->assertGuest('murid');
        }
    }

    public function test_logout_murid_tidak_mengeluarkan_staf(): void
    {
        $this->murid();
        $this->actingAs($this->staf(1, 'Super Admin'));
        $this->masuk('1001', '20090117');

        $this->post(route('murid.keluar'))->assertRedirect(route('login-page'));

        $this->assertGuest('murid');
        $this->assertAuthenticated('web');
    }

    public function test_admin_mengelola_akun_murid(): void
    {
        $murid = $this->murid();
        $this->actingAs($this->staf(1, 'Super Admin'));
        $this->get(route('manajemen-akun-murid'))->assertOk()->assertSee(['Murid 1001', '20090117']);

        Livewire::test(GantiPassword::class)
            ->call('buka', $murid->id)
            ->set('password', 'pendek')->call('simpan')->assertHasErrors('password')
            ->set('password', 'rahasia-baru')->call('simpan')->assertHasNoErrors()->assertSet('showModal', false);

        $service = app(AkunMuridService::class);
        $this->assertNull($service->cekKredensial('1001', '20090117'));
        $this->assertNotNull($service->cekKredensial('1001', 'rahasia-baru'));
        $this->assertNotSame('rahasia-baru', $murid->akun()->first()->password);

        $halaman = Livewire::test(Manajemen::class)->call('resetPassword', $murid->id);
        $this->assertNotNull($service->cekKredensial('1001', '20090117'));

        $halaman->call('aturStatus', $murid->id, false)
            ->set('filterStatus', 'aktif')->assertDontSee('Murid 1001')
            ->set('filterStatus', 'nonaktif')->assertSee('Murid 1001');
        $this->masuk('1001', '20090117')->assertDispatched('toastMagic', title: 'Akun dinonaktifkan');

        $halaman->call('aturStatus', $murid->id, true);
        $this->masuk('1001', '20090117')->assertHasNoErrors();
    }

    public function test_admin_menghapus_dan_membuat_lagi_akun_murid(): void
    {
        $murid = $this->murid();
        $lain = $this->murid('1002');
        $service = app(AkunMuridService::class);
        $absen = AbsenMurid::create(['murid_id' => $murid->id, 'tanggal' => '2026-12-15', 'status' => 'Hadir']);
        $service->gantiPassword($murid, 'rahasia-baru');
        $this->masuk('1001', 'rahasia-baru');
        $this->get('/murid/riwayat')->assertOk();

        $admin = $this->staf(1, 'Super Admin');
        $this->actingAs($admin);
        Livewire::test(Hapus::class)->call('buka', $murid->id)->assertSee('Murid 1001')
            ->call('hapus')->assertSet('showModal', false)->assertDispatched('akun-murid-refresh');
        // Murid yang belum pernah login (belum punya baris akun) juga bisa dihapus akunnya.
        Livewire::test(Hapus::class)->call('buka', $lain->id)->call('hapus');

        foreach (['1001' => 'rahasia-baru', '1002' => '20090117'] as $nipd => $password) {
            $this->assertNull($service->cekKredensial((string) $nipd, $password));
            $this->assertNull($service->cekKredensial((string) $nipd, '20090117'));
        }
        auth()->forgetGuards();
        $this->get('/murid/riwayat')->assertRedirect(route('login-page'));
        $this->assertModelExists($murid);
        $this->assertModelExists($absen);

        $this->actingAs($admin, 'web');
        $halaman = Livewire::test(Manajemen::class)->assertSee(['Murid 1001', 'Buat akun lagi']);
        foreach (['aktif', 'nonaktif', 'belum-login'] as $status) {
            $halaman->set('filterStatus', $status)->assertDontSee('Murid 1001');
        }
        $halaman->set('filterStatus', 'dihapus')->assertSee(['Murid 1001', 'Murid 1002'])
            ->call('buatAkun', $murid->id)->assertDontSee('Murid 1001');

        $this->assertNull($service->cekKredensial('1001', 'rahasia-baru'));
        $this->assertNotNull($service->cekKredensial('1001', '20090117'));
    }

    public function test_staf_tanpa_izin_ditolak(): void
    {
        $this->actingAs($this->staf(9, 'Guru', ['dashboard', 'manajemen-murid']));

        $this->get(route('manajemen-akun-murid'))->assertForbidden();
        Livewire::test(Manajemen::class)->assertForbidden();
        Livewire::test(GantiPassword::class)->assertForbidden();
        Livewire::test(Hapus::class)->assertForbidden();
    }

    public function test_wali_kelas_hanya_mengelola_murid_di_rombelnya(): void
    {
        $sendiri = $this->murid();
        $lain = $this->murid('1002');
        $wali = $this->staf(4, 'Wali Kelas', ['manajemen-akun-murid']);
        $guru = Guru::create(['user_id' => $wali->id, 'nama' => 'Wali', 'jk' => 'L', 'nip' => '1987654321']);
        $sendiri->rombel->update(['wali_guru_id' => $guru->id]);
        $this->actingAs($wali);

        Livewire::test(Manajemen::class)->assertSee('Murid 1001')->assertDontSee('Murid 1002');

        $this->expectException(ModelNotFoundException::class);
        Livewire::test(Manajemen::class)->call('aturStatus', $lain->id, false);
    }
}
