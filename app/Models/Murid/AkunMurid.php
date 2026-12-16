<?php

namespace App\Models\Murid;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun login murid (guard `murid`), terpisah dari akun staf di tabel `users`.
 *
 * Barisnya baru dibuat saat murid pertama kali login atau saat admin mengubah
 * akunnya. Murid aktif tanpa baris tetap bisa login dengan password bawaan,
 * sehingga akun yang dihapus admin ditandai `deleted_at`, bukan dibuang barisnya.
 */
class AkunMurid extends Authenticatable
{
    use SoftDeletes;

    protected $table = 'akun_murid';

    // Murid tidak memakai "ingat saya" karena perangkatnya sering dipakai bersama.
    protected $rememberTokenName = '';

    protected $fillable = [
        'murid_id',
        'password',
        'is_active',
        'login_terakhir_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'login_terakhir_at' => 'datetime',
        ];
    }

    /** Murid yang sudah dihapus tidak ikut, sehingga akunnya otomatis tertutup. */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class);
    }

    /** Berubah setiap kali password diganti; dipakai untuk menutup sesi lama. */
    public function sidikPassword(): string
    {
        return hash('sha256', (string) $this->password);
    }
}
