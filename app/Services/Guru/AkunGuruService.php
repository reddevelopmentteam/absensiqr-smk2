<?php

namespace App\Services\Guru;

use App\Models\Guru\Guru;
use App\Models\User;
use Illuminate\Support\Str;

/** Akun guru adalah akun staf biasa (`users`) yang terhubung lewat `guru.user_id`. */
class AkunGuruService
{
    /** Password bawaan: tanggal lahir dari data guru, format yyyymmdd. Null bila belum diisi. */
    public function passwordBawaan(?Guru $guru): ?string
    {
        return $guru?->tanggal_lahir?->format('Ymd');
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
}
