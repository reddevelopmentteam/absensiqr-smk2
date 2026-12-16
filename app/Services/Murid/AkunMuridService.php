<?php

namespace App\Services\Murid;

use App\Models\Murid\AkunMurid;
use App\Models\Murid\Murid;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AkunMuridService
{
    private const SESSION_KEY = 'akun_murid.sidik_password';

    /** Password bawaan: tanggal lahir dengan format yyyymmdd, contoh 20090117. */
    public function passwordBawaan(Murid $murid): string
    {
        return $murid->tanggal_lahir?->format('Ymd') ?? '';
    }

    /** Murid aktif yang cocok dengan NIPD dan password, atau null. */
    public function cekKredensial(string $nipd, string $password): ?Murid
    {
        $murid = Murid::query()->aktif()->with('akun')->where('nipd', $nipd)->first();

        if (! $murid || $password === '' || $murid->akun?->trashed()) {
            return null;
        }

        $hash = $murid->akun?->password;
        $cocok = $hash
            ? Hash::check($password, $hash)
            : hash_equals($this->passwordBawaan($murid), $password);

        return $cocok ? $murid : null;
    }

    public function login(Murid $murid): void
    {
        $akun = $this->akunUntuk($murid);
        $akun->forceFill(['login_terakhir_at' => now()])->save();

        Auth::guard('murid')->login($akun);
        session()->regenerate();
        session()->put(self::SESSION_KEY, $akun->sidikPassword());
    }

    /**
     * Hanya sesi murid yang ditutup; login staf di browser yang sama tetap ada.
     */
    public function logout(): void
    {
        Auth::guard('murid')->logout();

        session()->forget(self::SESSION_KEY);
        session()->regenerate(true);
        session()->regenerateToken();
    }

    /** Sesi gugur bila akun dinonaktifkan, murid tidak aktif, atau password diganti. */
    public function sesiMasihBerlaku(AkunMurid $akun): bool
    {
        return $akun->is_active
            && Murid::query()->aktif()->whereKey($akun->murid_id)->exists()
            && hash_equals($akun->sidikPassword(), (string) session()->get(self::SESSION_KEY));
    }

    public function resetPassword(Murid $murid): void
    {
        $this->akunUntuk($murid)->update(['password' => null]);
    }

    public function gantiPassword(Murid $murid, string $password): void
    {
        $this->akunUntuk($murid)->update(['password' => $password]);
    }

    /** Diganti murid sendiri: perangkat ini tetap masuk, perangkat lain harus login ulang. */
    public function gantiPasswordSendiri(Murid $murid, string $password): void
    {
        $this->gantiPassword($murid, $password);

        $akun = $this->akunUntuk($murid);
        Auth::guard('murid')->setUser($akun);
        // Bukan regenerate(): token CSRF halaman yang sedang terbuka harus tetap berlaku.
        session()->migrate(true);
        session()->put(self::SESSION_KEY, $akun->sidikPassword());
    }

    public function aturStatus(Murid $murid, bool $aktif): void
    {
        $this->akunUntuk($murid)->update(['is_active' => $aktif]);
    }

    /** Menutup akses login; data murid dan absensinya tidak disentuh. */
    public function hapusAkun(Murid $murid): void
    {
        $akun = $this->akunUntuk($murid);
        $akun->fill(['password' => null, 'is_active' => true, 'login_terakhir_at' => null])->save();
        $akun->delete();
    }

    /** Membuka lagi akun yang dihapus, dengan password bawaan. */
    public function buatAkun(Murid $murid): void
    {
        AkunMurid::onlyTrashed()->where('murid_id', $murid->id)->first()?->restore();
    }

    private function akunUntuk(Murid $murid): AkunMurid
    {
        $akun = AkunMurid::withTrashed()->firstOrCreate(['murid_id' => $murid->id]);
        abort_if($akun->trashed(), 409, 'Akun murid ini sudah dihapus.');

        return $akun;
    }
}
