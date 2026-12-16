<?php

namespace App\Services\Guru;

use App\Models\Guru\Guru;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Akun guru adalah akun staf biasa (`users`) yang terhubung lewat `guru.user_id`.
 * Akun dibuat manual di Manajemen → Akun Guru, setelah guru menjadi wali kelas.
 * Aturan yang dilanggar dilempar sebagai ValidationException.
 */
class AkunGuruService
{
    private const ROLE_WALI = 'Wali Kelas';

    /** Password bawaan: tanggal lahir dari data guru, format yyyymmdd. Null bila belum diisi. */
    public function passwordBawaan(?Guru $guru): ?string
    {
        return $guru?->tanggal_lahir?->format('Ymd');
    }

    /** Hash sengaja lambat diperiksa, jadi hasilnya disimpan selama password dan tanggal lahir sama. */
    public function masihPasswordBawaan(Guru $guru): bool
    {
        $bawaan = $this->passwordBawaan($guru);

        if (! $guru->user || ! $bawaan) {
            return false;
        }

        return (bool) Cache::remember(
            'akun-guru.password-bawaan:'.hash('sha256', $guru->user->password.'|'.$bawaan),
            now()->addDays(30),
            fn () => (int) Hash::check($bawaan, $guru->user->password),
        );
    }

    /** Cari akun staf dari email, atau dari NUPTK/NIP guru yang terhubung. */
    public function cariUser(string $identitas): ?User
    {
        if (str_contains($identitas, '@')) {
            return User::query()->where('email', Str::lower($identitas))->first();
        }

        // NIP sering ditulis dengan spasi.
        $nomor = preg_replace('/\s+/', '', $identitas);

        if ($nomor === '') {
            return null;
        }

        return Guru::query()
            ->whereNotNull('user_id')
            ->where(fn ($q) => $q->where('nuptk', $nomor)->orWhere('nip', $nomor))
            ->first()
            ?->user;
    }

    public function guruDari(User $user): ?Guru
    {
        return Guru::query()->where('user_id', $user->id)->first();
    }

    /** Satu guru satu kelas: memilih kelas baru melepas kelas lamanya. */
    public function aturKelas(Guru $guru, ?int $rombelId): void
    {
        DB::transaction(function () use ($guru, $rombelId) {
            $guru = Guru::query()->lockForUpdate()->findOrFail($guru->id);

            if (! $rombelId) {
                $this->tolakJika((bool) $guru->user_id, 'rombel_id', 'Guru yang punya akun wajib punya kelas. Hapus akunnya dulu, atau pilih kelas lain.');
                Rombel::query()->where('wali_guru_id', $guru->id)->update(['wali_guru_id' => null]);

                return;
            }

            $rombel = Rombel::query()->lockForUpdate()->find($rombelId);
            $this->tolakJika(! $rombel, 'rombel_id', 'Kelas yang dipilih tidak ditemukan.');

            $wali = $rombel->waliGuru;
            $this->tolakJika(
                $wali && ! $wali->trashed() && $wali->id !== $guru->id,
                'rombel_id',
                "Kelas {$rombel->nama_lengkap} sudah punya wali kelas: {$wali?->nama}.",
            );

            Rombel::query()->where('wali_guru_id', $guru->id)->whereKeyNot($rombel->id)->update(['wali_guru_id' => null]);
            $rombel->update(['wali_guru_id' => $guru->id]);
            $this->beriRoleWali($guru);
        });
    }

    /** Dipakai form Data Kelas; akun tidak pernah dibuat atau diaktifkan dari sana. */
    public function pastikanBelumJadiWali(int $guruId, ?int $kecualiRombelId = null): void
    {
        $kelasLain = Rombel::query()
            ->where('wali_guru_id', $guruId)
            ->when($kecualiRombelId, fn ($q) => $q->whereKeyNot($kecualiRombelId))
            ->first();

        $this->tolakJika((bool) $kelasLain, 'guru_id', "Guru ini sudah menjadi wali kelas {$kelasLain?->nama_lengkap}.");
    }

    /** Wali kelas yang sudah punya akun, misalnya operator, ikut mendapat role Wali Kelas. */
    public function beriRoleWali(Guru $guru): void
    {
        if ($guru->user) {
            $guru->user->roles()->syncWithoutDetaching([$this->roleWaliId()]);
        }
    }

    public function registrasi(Guru $guru, string $email): User
    {
        return DB::transaction(function () use ($guru, $email) {
            $guru = Guru::query()->lockForUpdate()->findOrFail($guru->id);
            $password = $this->passwordBawaan($guru);
            $email = Str::lower(trim($email));

            $this->tolakJika((bool) $guru->user_id, 'akun', 'Guru ini sudah punya akun.');
            $this->tolakJika(! $guru->guruRombel()->exists(), 'akun', 'Tambahkan kelas dulu sebelum registrasi akun.');
            $this->tolakJika(! $password, 'akun', 'Tanggal lahir guru belum diisi. Isi dulu di Data Guru karena dipakai sebagai password awal.');
            $this->tolakJika(User::query()->where('email', $email)->exists(), 'email', 'Email sudah dipakai akun lain.');

            $user = User::create([
                'name' => $guru->nama,
                'email' => $email,
                'password' => $password,
                'role_id' => $this->roleWaliId(),
                'is_active' => true,
            ]);
            $user->roles()->sync([$user->role_id]);
            $guru->update(['user_id' => $user->id]);

            return $user;
        });
    }

    public function resetPassword(Guru $guru): void
    {
        $password = $this->passwordBawaan($guru);
        $this->tolakJika(! $password, 'akun', 'Tanggal lahir guru belum diisi. Isi dulu di Data Guru.');

        $this->gantiPassword($guru, $password);
    }

    public function gantiPassword(Guru $guru, string $password): void
    {
        $user = $this->akunYangBolehDiubah($guru);
        $user->update(['password' => $password]);
        $this->tutupSesi($user);
    }

    public function aturStatus(Guru $guru, bool $aktif): void
    {
        $user = $this->akunYangBolehDiubah($guru);
        $this->tolakAkunSendiri($user);
        $user->update(['is_active' => $aktif]);

        if (! $aktif) {
            $this->tutupSesi($user);
        }
    }

    /** Hanya akun login yang dihapus; data guru, absensi, dan kelasnya tetap ada. */
    public function hapusAkun(Guru $guru): void
    {
        $user = $this->akunYangBolehDiubah($guru);
        $this->tolakAkunSendiri($user);

        DB::transaction(function () use ($guru, $user) {
            $this->tutupSesi($user);
            $guru->update(['user_id' => null]);
            $user->delete();
        });
    }

    /** Akun ikut dihapus, karena tanpa data guru akun itu masih bisa dipakai login dengan email. */
    public function hapusGuru(Guru $guru): void
    {
        DB::transaction(function () use ($guru) {
            if ($guru->user) {
                $this->hapusAkun($guru);
            }

            $guru->delete();
        });
    }

    /** Akun Super Admin hanya dikelola di Manajemen → User. */
    public function dilindungi(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    private function akunYangBolehDiubah(Guru $guru): User
    {
        $user = $guru->user;
        $this->tolakJika(! $user, 'akun', 'Guru ini belum punya akun.');
        $this->tolakJika($this->dilindungi($user), 'akun', 'Akun Super Admin hanya bisa diubah di Manajemen User.');

        return $user;
    }

    private function tolakAkunSendiri(User $user): void
    {
        $this->tolakJika($user->id === Auth::guard('web')->id(), 'akun', 'Akun yang sedang kamu pakai tidak bisa dinonaktifkan atau dihapus.');
    }

    /** Keluarkan akun dari semua perangkat, kecuali sesi yang sedang dipakai mengelola. */
    private function tutupSesi(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', session()->getId())
                ->delete();
        }
    }

    private function roleWaliId(): int
    {
        $id = Role::query()->where('name', self::ROLE_WALI)->value('id');
        $this->tolakJika(! $id, 'akun', 'Role Wali Kelas belum tersedia. Buat dulu di Role Akses.');

        return $id;
    }

    private function tolakJika(bool $ditolak, string $kolom, string $pesan): void
    {
        if ($ditolak) {
            throw ValidationException::withMessages([$kolom => $pesan]);
        }
    }
}
