<?php

namespace App\Livewire\Auth;

use App\Helpers\ToastMagic;
use App\Helpers\ValidateMagic;
use App\Models\User;
use App\Services\Guru\AkunGuruService;
use App\Services\Murid\AkunMuridService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Satu pintu login untuk semua: staf memakai email, guru juga bisa memakai
 * NUPTK atau NIP, dan murid memakai NIPD.
 */
class Login extends Component
{
    public string $identitas = '';

    public string $password = '';

    public bool $remember = false;

    public function login(AkunMuridService $akunMurid, AkunGuruService $akunGuru): void
    {
        $this->identitas = trim($this->identitas);
        $denganEmail = str_contains($this->identitas, '@');

        $validated = ValidateMagic::run(
            [
                'identitas' => ['required', 'string', 'max:191', ...($denganEmail ? ['email'] : [])],
                'password' => 'required|string',
            ],
            [
                'identitas.required' => 'Email, NUPTK/NIP, atau NIPD wajib diisi.',
                'identitas.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        if (! $validated) {
            return;
        }

        $user = $akunGuru->cariUser($this->identitas);

        if ($denganEmail || $user) {
            $this->loginStaf($user?->email ?? Str::lower($this->identitas), $user, $akunGuru);
        } else {
            $this->loginMurid($akunMurid);
        }
    }

    private function loginStaf(string $email, ?User $user, AkunGuruService $akunGuru): void
    {
        $batas = [Str::transliterate($email.'|'.request()->ip()) => [5, 60]];
        $guru = $user ? $akunGuru->guruDari($user) : null;

        // Password bawaan guru mudah ditebak, jadi ada batas tambahan per akun.
        if ($guru) {
            $batas['login-guru:'.$user->id] = [20, 60 * 60];
        }

        if ($this->terlaluBanyakPercobaan($batas)) {
            return;
        }

        if (! Auth::guard('web')->attempt([
            'email' => $email,
            'password' => $this->password,
            'is_active' => true,
        ], $this->remember)) {
            $this->catatGagal($batas);

            return;
        }

        $this->hapusCatatan($batas);
        session()->regenerate();

        $user = Auth::guard('web')->user();

        if ($this->password === $akunGuru->passwordBawaan($guru) && $user->canAccess('profil')) {
            ToastMagic::warning('Segera ganti password', 'Kamu masih memakai password awal (tanggal lahir). Ganti di menu Profil.', useSessionFlash: true);
        } else {
            ToastMagic::success('Login berhasil!', 'Selamat datang kembali.', useSessionFlash: true);
        }

        $this->redirectRoute($user->defaultRouteName(), navigate: true);
    }

    private function loginMurid(AkunMuridService $akunMurid): void
    {
        // Password bawaan mudah ditebak, jadi selain batas per perangkat ada
        // batas per NIPD yang tetap berlaku walau penebak berganti jaringan.
        $nipdKey = 'login-murid:'.Str::lower($this->identitas);
        $batas = [
            $nipdKey.'|'.request()->ip() => [5, 5 * 60],
            $nipdKey => [20, 60 * 60],
        ];

        if ($this->terlaluBanyakPercobaan($batas)) {
            return;
        }

        $murid = $akunMurid->cekKredensial($this->identitas, $this->password);

        if (! $murid) {
            $this->catatGagal($batas);

            return;
        }

        if ($murid->akun && ! $murid->akun->is_active) {
            ToastMagic::error('Akun dinonaktifkan', 'Hubungi admin sekolah untuk mengaktifkannya kembali.');

            return;
        }

        $this->hapusCatatan($batas);
        $akunMurid->login($murid);

        $this->redirectRoute('murid.riwayat');
    }

    /** @param array<string, array{0: int, 1: int}> $batas kunci => [maksimal percobaan, durasi detik] */
    private function terlaluBanyakPercobaan(array $batas): bool
    {
        foreach ($batas as $key => [$maksimal]) {
            if (RateLimiter::tooManyAttempts($key, $maksimal)) {
                $detik = RateLimiter::availableIn($key);
                $tunggu = $detik > 60 ? ceil($detik / 60).' menit' : "{$detik} detik";

                ToastMagic::warning('Terlalu banyak percobaan login.', "Silakan coba lagi dalam {$tunggu}.");

                return true;
            }
        }

        return false;
    }

    private function catatGagal(array $batas): void
    {
        foreach ($batas as $key => [, $durasi]) {
            RateLimiter::hit($key, $durasi);
        }

        ToastMagic::error('Login gagal!', 'Pastikan data login dan password benar.');
    }

    private function hapusCatatan(array $batas): void
    {
        array_map(RateLimiter::clear(...), array_keys($batas));
    }

    #[Layout('layouts.auth')]
    public function render()
    {
        return view('livewire.auth.login');
    }
}
