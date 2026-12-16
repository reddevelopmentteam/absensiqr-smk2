<?php

namespace App\Models\Murid;

use App\Enums\StudentStatus;
use App\Models\Biometric\BiometricConsent;
use App\Models\Biometric\BiometricEvaluation;
use App\Models\Biometric\BiometricTemplate;
use App\Models\Murid\Rombel\Rombel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Murid extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'murid';

    protected $fillable = [
        'uuid',
        'nama',
        'nipd',
        'jk',
        'nisn',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'kode_pos',
        'hp',
        'email',
        'nama_ayah',
        'nama_ibu',
        'nama_wali',
        'image_path',
        'rombel_id',
        'status',
    ];

    /** Ikut di setiap data murid yang dikirim ke pembuat kartu (generateCard.js). */
    protected $appends = ['url_cek'];

    protected $casts = [
        'tanggal_lahir' => 'date:Y-m-d',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (! $model->uuid) {
                $model->uuid = (string) Str::uuid();
            }

            $model->kode_cek ??= self::buatKodeCek();

            if (Schema::hasColumn($model->getTable(), 'status') && ! $model->status) {
                $model->status = StudentStatus::Aktif->value;
            }
        });
    }

    public static function buatKodeCek(): string
    {
        return Str::upper(Str::random(12));
    }

    /**
     * Isi QR di belakang kartu pelajar. Memakai kode sendiri, bukan UUID: UUID adalah kunci absen.
     * Huruf besar semua supaya QR-nya lebih renggang dan mudah dipindai pada ukuran kecil.
     */
    protected function urlCek(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! ($this->attributes['kode_cek'] ?? null)) {
                return null;
            }

            $alamat = preg_replace_callback('#^[a-z]+://[^/]+#i', fn ($cocok) => Str::upper($cocok[0]), config('app.url'));

            return rtrim($alamat, '/').'/CEK/'.$this->attributes['kode_cek'];
        });
    }

    public function scopeAktif($query)
    {
        static $hasStatusColumn = null;

        $hasStatusColumn ??= Schema::hasColumn($this->getTable(), 'status');

        if ($hasStatusColumn) {
            return $query->where('status', StudentStatus::Aktif->value);
        }

        return $query->whereNotNull('rombel_id');
    }

    /**
     * Relasi ke Rombel
     */
    public function rombel()
    {
        return $this->belongsTo(Rombel::class)->withTrashed();
    }

    /** Akun login murid; belum tentu ada, dan ikut memuat yang sudah dihapus. Lihat AkunMurid. */
    public function akun()
    {
        return $this->hasOne(AkunMurid::class)->withTrashed();
    }

    /**
     * Relasi ke status absen
     */
    public function statusAbsen()
    {
        return $this->hasMany(AbsenMurid::class)->withTrashed();
    }

    /**
     * Relasi ke data izin murid.
     */
    public function izinMurid()
    {
        return $this->hasMany(IzinMurid::class)->withTrashed();
    }

    public function biometricConsent()
    {
        return $this->hasOne(BiometricConsent::class);
    }

    public function biometricTemplate()
    {
        return $this->hasOne(BiometricTemplate::class)->withTrashed();
    }

    public function biometricEvaluations()
    {
        return $this->hasMany(BiometricEvaluation::class);
    }

    public function latestBiometricEvaluation()
    {
        return $this->hasOne(BiometricEvaluation::class)->latestOfMany('id');
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
}
