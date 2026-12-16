<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\Guru\AbsenGuru;
use App\Models\Guru\Guru;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use App\Models\Role;
use App\Models\User;
use App\Services\Guru\AkunGuruService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\DataMaster\Livewire\DataGuru\Components\Modal\Hapus as HapusGuru;
use Modules\Laporan\Services\StudentAttendance\StudentAttendanceAccessScope;
use Modules\Manajemen\Livewire\AkunGuru\Components\Modal\GantiPassword;
use Modules\Manajemen\Livewire\AkunGuru\Components\Modal\Hapus;
use Modules\Manajemen\Livewire\AkunGuru\Components\Modal\Kelas;
use Modules\Manajemen\Livewire\AkunGuru\Components\Modal\Registrasi;
use Modules\Manajemen\Livewire\AkunGuru\Manajemen;
use Tests\TestCase;

class KelolaAkunGuruTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->forceCreate(['id' => 1, 'name' => 'Super Admin', 'permissions' => []]);
        Role::query()->forceCreate(['id' => 4, 'name' => 'Wali Kelas', 'permissions' => ['dashboard', 'profil']]);
        $this->admin = $this->staf('admin@example.test', 1);
        $this->actingAs($this->admin);
    }

    private function staf(string $email, int $roleId): User
    {
        return User::create(['name' => 'Staf', 'email' => $email, 'password' => 'password', 'role_id' => $roleId, 'is_active' => true]);
    }

    private function guru(string $nomor = '1', array $data = []): Guru
    {
        return Guru::create([
            'nama' => "Guru {$nomor}", 'jk' => 'L', 'nuptk' => "90000{$nomor}", 'nip' => "80000{$nomor}",
            'email' => "guru{$nomor}@example.test", 'tanggal_lahir' => '1985-01-17', ...$data,
        ]);
    }

    private function rombel(string $tingkat = 'X'): Rombel
    {
        return Rombel::create([
            'tahun_masuk' => '2026',
            'tingkat_id' => Tingkat::firstOrCreate(['nama' => $tingkat])->id,
            'jurusan_id' => Jurusan::firstOrCreate(['nama' => 'RPL'])->id,
        ]);
    }

    private function aturKelas(Guru $guru, ?Rombel $rombel)
    {
        return Livewire::test(Kelas::class)->call('buka', $guru->id)->set('rombel_id', $rombel?->id)->call('simpan');
    }

    private function registrasi(Guru $guru)
    {
        return Livewire::test(Registrasi::class)->call('buka', $guru->id)->call('simpan');
    }

    private function guruTerdaftar(string $nomor = '1', string $tingkat = 'X'): Guru
    {
        $guru = $this->guru($nomor);
        $this->aturKelas($guru, $this->rombel($tingkat))->assertHasNoErrors();
        $this->registrasi($guru)->assertHasNoErrors();

        return $guru->fresh();
    }

    private function bisaMasuk(string $identitas, string $password): bool
    {
        auth('web')->logout();
        Livewire::test(Login::class)->set('identitas', $identitas)->set('password', $password)->call('login');
        $masuk = auth('web')->check();
        $this->actingAs($this->admin);

        return $masuk;
    }

    public function test_halaman_dan_menu_tampil_untuk_admin(): void
    {
        $this->guru();

        $this->get(route('manajemen-akun-guru'))->assertOk()
            ->assertSee(['Akun Guru', 'Guru 1', '900001', 'Belum ada kelas', 'Tambahkan kelas dulu']);
    }

    public function test_registrasi_wajib_punya_kelas_tanggal_lahir_dan_email_yang_belum_dipakai(): void
    {
        $guru = $this->guru('1', ['tanggal_lahir' => null, 'email' => null]);

        $this->registrasi($guru)->assertHasErrors('email');
        $isi = fn (string $email) => Livewire::test(Registrasi::class)->call('buka', $guru->id)->set('email', $email)->call('simpan');

        $isi('baru@example.test')->assertHasErrors('akun')->assertSee('Tambahkan kelas dulu');
        $this->aturKelas($guru, $this->rombel())->assertHasNoErrors();
        $isi('baru@example.test')->assertHasErrors('akun')->assertSee('Tanggal lahir guru belum diisi');
        $guru->update(['tanggal_lahir' => '1985-01-17']);
        $isi('ADMIN@example.test')->assertHasErrors('email')->assertSee('Email sudah dipakai akun lain.');
        $this->assertSame(1, User::count());

        $isi('Baru@example.test')->assertHasNoErrors()->assertSet('showModal', false)->assertDispatched('akun-guru-refresh');
        $this->assertSame('baru@example.test', $guru->fresh()->user->email);

        $isi('lagi@example.test')->assertHasErrors('akun')->assertSee('Guru ini sudah punya akun.');
        $this->assertSame(2, User::count());
    }

    public function test_guru_terdaftar_bisa_masuk_dan_hanya_menjangkau_kelasnya(): void
    {
        $guru = $this->guruTerdaftar();
        $this->rombel('XI');

        foreach (['guru1@example.test', '900001', '800001'] as $identitas) {
            $this->assertTrue($this->bisaMasuk($identitas, '19850117'));
        }

        $this->assertSame(['Wali Kelas'], $guru->user->assignedRoles()->pluck('name')->all());
        $this->assertSame([$guru->guruRombel->id], app(StudentAttendanceAccessScope::class)->accessibleRombelIds($guru->user));
    }

    public function test_satu_guru_satu_kelas_dan_satu_kelas_satu_wali(): void
    {
        $guru = $this->guru();
        $lain = $this->guru('2');
        [$x, $xi] = [$this->rombel('X'), $this->rombel('XI')];

        $this->aturKelas($guru, $x)->assertHasNoErrors();
        $this->aturKelas($lain, $x)->assertHasErrors('rombel_id')->assertSee('Kelas X RPL sudah punya wali kelas: Guru 1.');
        $this->assertSame($guru->id, $x->fresh()->wali_guru_id);

        $this->aturKelas($guru, $xi)->assertHasNoErrors();
        $this->assertSame([null, $guru->id], [$x->fresh()->wali_guru_id, $xi->fresh()->wali_guru_id]);

        $this->aturKelas($guru, null)->assertHasNoErrors();
        $this->assertNull($xi->fresh()->wali_guru_id);

        // Kelas yang walinya sudah dihapus dianggap kosong.
        $this->aturKelas($guru, $x);
        $guru->delete();
        $this->aturKelas($lain, $x)->assertHasNoErrors();
        $this->registrasi($lain)->assertHasNoErrors();
        $this->aturKelas($lain, null)->assertHasErrors('rombel_id');
        $this->assertSame($lain->id, $x->fresh()->wali_guru_id);
    }

    public function test_ganti_dan_reset_password_menutup_sesi_guru(): void
    {
        config(['session.driver' => 'database']);
        $guru = $this->guruTerdaftar();
        $sesi = fn () => DB::table('sessions')->insert(['id' => 'sesi-guru', 'user_id' => $guru->user_id, 'payload' => '', 'last_activity' => time()]);
        $halaman = Livewire::test(Manajemen::class)->assertSee('19850117')->assertDontSee('Sudah diganti');

        $sesi();
        Livewire::test(GantiPassword::class)->call('buka', $guru->id)
            ->set('password', 'pendek')->call('simpan')->assertHasErrors('password')
            ->set('password', 'rahasia-baru')->call('simpan')->assertHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-guru']);
        $this->assertTrue(Hash::check('rahasia-baru', $guru->user->fresh()->password));
        $halaman->call('$refresh')->assertSee('Sudah diganti')->assertDontSee('19850117');

        $sesi();
        $halaman->call('resetPassword', $guru->id)->assertSee('19850117');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-guru']);
        $this->assertTrue(Hash::check('19850117', $guru->user->fresh()->password));
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_dan_sesi_berjalan_dikeluarkan(): void
    {
        $guru = $this->guruTerdaftar();
        $this->actingAs($guru->user);
        $this->get(route('profil'))->assertOk();

        $this->actingAs($this->admin);
        $halaman = Livewire::test(Manajemen::class)->call('aturStatus', $guru->id, false);
        $this->assertFalse($this->bisaMasuk('900001', '19850117'));

        $this->actingAs($guru->user->fresh());
        $this->get(route('profil'))->assertRedirect(route('login-page'));
        $this->assertGuest('web');
        $this->get(route('login-page'))->assertSee('Akun kamu dinonaktifkan');

        $this->actingAs($this->admin);
        $halaman->call('aturStatus', $guru->id, true);
        $this->assertTrue($this->bisaMasuk('900001', '19850117'));
    }

    public function test_hapus_akun_menyisakan_data_guru_dan_bisa_diregistrasi_lagi(): void
    {
        $guru = $this->guruTerdaftar();
        $absen = AbsenGuru::create(['guru_id' => $guru->id, 'tanggal' => '2026-12-15', 'status' => 'Hadir']);
        $kelas = $guru->guruRombel->id;
        $user = $guru->user;

        Livewire::test(Hapus::class)->call('buka', $guru->id)->assertSee('Guru 1')->call('hapus')
            ->assertHasNoErrors()->assertDispatched('akun-guru-refresh');

        $this->assertModelMissing($user);
        $this->assertModelExists($absen);
        $this->assertNull($guru->fresh()->user_id);
        $this->assertSame($kelas, $guru->fresh()->guruRombel->id);
        $this->assertFalse($this->bisaMasuk('900001', '19850117'));

        $this->registrasi($guru)->assertHasNoErrors();
        $this->assertTrue($this->bisaMasuk('900001', '19850117'));
    }

    public function test_hapus_data_guru_ikut_menghapus_akunnya(): void
    {
        $guru = $this->guruTerdaftar();
        $user = $guru->user;

        Livewire::test(HapusGuru::class)->call('loadGuru', $guru->id)->call('destroy');

        $this->assertSoftDeleted($guru);
        $this->assertModelMissing($user);
        $this->assertFalse($this->bisaMasuk('guru1@example.test', '19850117'));
    }

    public function test_akun_super_admin_dan_akun_sendiri_dilindungi(): void
    {
        $superAdmin = $this->guru('1', ['user_id' => $this->staf('super@example.test', 1)->id]);
        $sendiri = $this->guruTerdaftar('2');
        $sendiri->user->role->update(['permissions' => ['manajemen-akun-guru']]);
        $this->actingAs($sendiri->user->fresh());

        $halaman = Livewire::test(Manajemen::class);
        foreach ([$superAdmin, $sendiri] as $guru) {
            $halaman->call('aturStatus', $guru->id, false)->assertDispatched('toastMagic', status: 'warning');
            Livewire::test(Hapus::class)->call('buka', $guru->id)->call('hapus')->assertHasErrors('akun');
            $this->assertTrue((bool) $guru->user->fresh()->is_active);
        }

        $halaman->call('resetPassword', $superAdmin->id);
        Livewire::test(GantiPassword::class)->call('buka', $superAdmin->id)->set('password', 'rahasia-baru')->call('simpan')->assertHasErrors('akun');
        $this->assertTrue(Hash::check('password', $superAdmin->user->fresh()->password));

        Livewire::test(HapusGuru::class)->call('loadGuru', $superAdmin->id)->call('destroy')
            ->assertDispatched('toastMagic', title: 'Guru tidak bisa dihapus');
        $this->assertNotSoftDeleted($superAdmin);
    }

    public function test_filter_dan_pencarian(): void
    {
        $aktif = $this->guruTerdaftar('1', 'X');
        $nonaktif = $this->guruTerdaftar('2', 'XI');
        app(AkunGuruService::class)->aturStatus($nonaktif, false);
        $this->aturKelas($this->guru('3'), $this->rombel('XII'));
        $this->guru('4');

        $hanya = function ($halaman, int $nomor) {
            foreach (range(1, 4) as $i) {
                $i === $nomor ? $halaman->assertSee("Guru {$i}") : $halaman->assertDontSee("Guru {$i}");
            }
        };

        foreach (['aktif' => 1, 'nonaktif' => 2, 'belum-registrasi' => 3, 'tanpa-kelas' => 4] as $status => $nomor) {
            $hanya(Livewire::test(Manajemen::class)->set('filterStatus', $status), $nomor);
        }
        foreach (['Guru 2', '900002', '800002', 'guru2@example'] as $cari) {
            $hanya(Livewire::test(Manajemen::class)->set('search', $cari), 2);
        }
        $hanya(Livewire::test(Manajemen::class)->set('filterTingkat', $aktif->guruRombel->tingkat_id), 1);
    }

    public function test_tanpa_izin_ditolak(): void
    {
        $this->actingAs($this->guruTerdaftar()->user);

        $this->get(route('manajemen-akun-guru'))->assertForbidden();
        foreach ([Manajemen::class, Kelas::class, Registrasi::class, GantiPassword::class, Hapus::class] as $komponen) {
            Livewire::test($komponen)->assertForbidden();
        }
    }
}
