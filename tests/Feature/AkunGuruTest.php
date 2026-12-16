<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\Guru\Guru;
use App\Models\Murid\Rombel\Jurusan;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\DataMaster\Livewire\DataKelas\Create as CreateKelas;
use Modules\Manajemen\Livewire\User\Create as CreateUser;
use Modules\Manajemen\Livewire\User\Edit as EditUser;
use Tests\TestCase;

class AkunGuruTest extends TestCase
{
    use RefreshDatabase;

    private const NUPTK = '1234567890123456';

    private const NIP = '198501172010011001';

    private function role(string $nama = 'Wali Kelas'): Role
    {
        Role::query()->firstOrCreate(['name' => 'Super Admin'], ['permissions' => []]);

        return Role::query()->firstOrCreate(['name' => $nama], ['permissions' => ['dashboard', 'profil']]);
    }

    private function guru(array $data = []): Guru
    {
        return Guru::create([
            'nama' => 'Guru Uji', 'jk' => 'L', 'nuptk' => self::NUPTK, 'nip' => self::NIP,
            'email' => 'guru@example.test', 'tanggal_lahir' => '1985-01-17', ...$data,
        ]);
    }

    private function guruDenganAkun(string $password = '19850117', bool $aktif = true): Guru
    {
        $guru = $this->guru();
        $user = User::create([
            'name' => $guru->nama, 'email' => $guru->email, 'password' => $password,
            'role_id' => $this->role()->id, 'is_active' => $aktif,
        ]);
        $guru->update(['user_id' => $user->id]);

        return $guru;
    }

    private function masuk(string $identitas, string $password)
    {
        return Livewire::test(Login::class)->set('identitas', $identitas)->set('password', $password)->call('login');
    }

    public function test_guru_bisa_login_dengan_email_nuptk_atau_nip(): void
    {
        $guru = $this->guruDenganAkun();

        foreach (['guru@example.test', 'GURU@example.test', self::NUPTK, self::NIP, '19850117 201001 1 001'] as $identitas) {
            $this->masuk($identitas, '19850117')
                ->assertRedirect(route('dashboard'));
            $this->get(route('dashboard'))->assertSee('Segera ganti password');
            $this->assertSame($guru->user_id, auth('web')->id());
            auth('web')->logout();
        }
    }

    public function test_password_guru_yang_sudah_diganti_menggantikan_tanggal_lahir(): void
    {
        $this->guruDenganAkun('password-baru');

        $this->masuk(self::NUPTK, '19850117')->assertDispatched('toastMagic', title: 'Login gagal!');
        $this->assertGuest('web');
        $this->masuk(self::NUPTK, 'password-baru');
        $this->assertAuthenticated('web');
        $this->get(route('dashboard'))->assertSee('Login berhasil!')->assertDontSee('Segera ganti password');
    }

    public function test_guru_nonaktif_terhapus_atau_tanpa_akun_tidak_bisa_login_dengan_nuptk(): void
    {
        $guru = $this->guruDenganAkun(aktif: false);
        $this->masuk(self::NUPTK, '19850117');
        $this->assertGuest('web');

        $guru->user->update(['is_active' => true]);
        $guru->update(['user_id' => null]);
        $this->masuk(self::NUPTK, '19850117');
        $this->assertGuest('web');

        $guru->update(['user_id' => User::query()->value('id')]);
        $guru->delete();
        $this->masuk(self::NUPTK, '19850117');
        $this->assertGuest('web');
    }

    public function test_batas_percobaan_berlaku_bersama_untuk_email_dan_nuptk(): void
    {
        $this->guruDenganAkun();

        foreach ([self::NUPTK, self::NIP, 'guru@example.test', self::NUPTK, self::NIP] as $identitas) {
            $this->masuk($identitas, 'salah');
        }

        $this->masuk('guru@example.test', '19850117')
            ->assertDispatched('toastMagic', title: 'Terlalu banyak percobaan login.');
        $this->assertGuest('web');
    }

    public function test_akun_wali_kelas_baru_memakai_tanggal_lahir(): void
    {
        $this->role();
        $guru = $this->guru(['tanggal_lahir' => null]);
        Tingkat::create(['nama' => 'X']);
        $buat = fn () => Livewire::test(CreateKelas::class)
            ->set('tingkat_id', 'X')
            ->set('jurusan_id', Jurusan::firstOrCreate(['nama' => 'RPL'])->id)
            ->set('tahun_masuk', 2026)
            ->set('guru_id', $guru->id)
            ->call('store');

        $buat()->assertDispatched('toastMagic', title: 'Tanggal lahir guru kosong');
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Rombel::query()->count());

        $guru->update(['tanggal_lahir' => '1985-01-17']);
        $buat();
        $this->assertTrue(Hash::check('19850117', $guru->fresh()->user->password));
    }

    public function test_admin_membuat_dan_mereset_akun_guru(): void
    {
        $role = $this->role();
        $guru = $this->guru();

        Livewire::test(CreateUser::class)
            ->set('guruId', $guru->id)
            ->assertSet('name', 'Guru Uji')
            ->assertSet('email', 'guru@example.test')
            ->set('roleIds', [$role->id])
            ->call('create')
            ->assertHasNoErrors();

        $user = $guru->fresh()->user;
        $this->assertTrue(Hash::check('19850117', $user->password));

        Livewire::test(EditUser::class, ['userId' => $user->id])
            ->assertSee('Reset ke tanggal lahir')
            ->set('password', 'password-baru')->set('password_confirmation', 'password-baru')
            ->call('update');
        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));

        Livewire::test(EditUser::class, ['userId' => $user->id])->call('resetPasswordGuru');
        $this->assertTrue(Hash::check('19850117', $user->fresh()->password));
    }

    public function test_password_tetap_wajib_untuk_akun_bukan_guru(): void
    {
        Livewire::test(CreateUser::class)
            ->set('name', 'Admin')->set('email', 'admin@example.test')->set('roleIds', [$this->role()->id])
            ->call('create');

        $this->assertSame(0, User::query()->count());
    }
}
