<?php

namespace App\Livewire\Murid;

use App\Helpers\ToastMagic;
use App\Livewire\Murid\Concerns\MuridLogin;
use App\Services\Murid\AkunMuridService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Profil extends Component
{
    use MuridLogin;

    public string $passwordLama = '';

    public string $passwordBaru = '';

    public string $passwordBaru_confirmation = '';

    public function gantiPassword(AkunMuridService $akunMurid): void
    {
        $this->validate([
            'passwordLama' => 'required|string',
            'passwordBaru' => 'required|string|min:8|max:72|confirmed',
        ], [
            'passwordLama.required' => 'Password lama wajib diisi.',
            'passwordBaru.required' => 'Password baru wajib diisi.',
            'passwordBaru.min' => 'Password baru minimal 8 karakter.',
            'passwordBaru.max' => 'Password baru maksimal 72 karakter.',
            'passwordBaru.confirmed' => 'Kedua password baru tidak sama.',
        ]);

        $murid = $this->murid();
        $kunci = 'ganti-password-murid:'.$murid->id;

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
            $this->addError('passwordLama', "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit.");

            return;
        }

        if (! $akunMurid->cekKredensial($murid->nipd, $this->passwordLama)) {
            RateLimiter::hit($kunci, 5 * 60);
            $this->addError('passwordLama', 'Password lama salah.');

            return;
        }

        if ($this->passwordBaru === $akunMurid->passwordBawaan($murid)) {
            $this->addError('passwordBaru', 'Jangan memakai tanggal lahir karena mudah ditebak.');

            return;
        }

        $akunMurid->gantiPasswordSendiri($murid, $this->passwordBaru);
        RateLimiter::clear($kunci);

        $this->reset('passwordLama', 'passwordBaru', 'passwordBaru_confirmation');
        ToastMagic::success('Password diganti', 'Pakai password baru ini saat masuk berikutnya.');
    }

    #[Layout('layouts.murid', ['title' => 'Profil'])]
    public function render()
    {
        return view('livewire.murid.profil', ['murid' => $this->murid()]);
    }
}
