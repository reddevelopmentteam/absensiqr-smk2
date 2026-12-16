<?php

namespace Modules\DataMaster\Livewire\DataMurid;

use App\Enums\StudentStatus;
use App\Helpers\ToastMagic;
use App\Helpers\ValidateMagic;
use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Rombel;
use App\Services\Murid\StatusMuridService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Edit extends Component
{
    public Murid $murid;
    public string $nama = "";
    public string $nipd = "";
    public string $jk = "";
    public string $nisn = "";
    public string $tempat_lahir = "";
    public ?string $tanggal_lahir = null;

    public ?string $agama = null;
    public ?string $alamat = null;
    public ?string $rt = null;
    public ?string $rw = null;
    public ?string $kelurahan = null;
    public ?string $kecamatan = null;
    public ?string $hp = null;
    public ?string $email = null;

    public ?string $nama_ayah = null;
    public ?string $nama_ibu = null;
    public ?string $nama_wali = null;

    public ?int $rombel_id = null;

    public string $status = "";

    public $rombel = [];

    public function mount($muriduuid): void
    {
        $this->murid = Murid::query()->where('uuid', $muriduuid)->firstOrFail();

        $this->rombel = Rombel::query()
            ->with(["tingkat", "jurusan", "indeks"])
            ->get()
            ->sortBy(fn($r) => $r->nama)
            ->values();
        
        $this->fill([
            "nama" => $this->murid->nama ?? "",
            "nipd" => $this->murid->nipd ?? "",
            "jk" => $this->murid->jk ?? "",
            "nisn" => $this->murid->nisn ?? "",
            "tempat_lahir" => $this->murid->tempat_lahir ?? "",
            "tanggal_lahir" => $this->murid->tanggal_lahir?->format('Y-m-d'),
            "agama" => $this->murid->agama,
            "alamat" => $this->murid->alamat,
            "rt" => $this->murid->rt,
            "rw" => $this->murid->rw,
            "kelurahan" => $this->murid->kelurahan,
            "kecamatan" => $this->murid->kecamatan,
            "hp" => $this->murid->hp,
            "email" => $this->murid->email,

            "nama_ayah" => $this->murid->nama_ayah,
            "nama_ibu" => $this->murid->nama_ibu,
            "nama_wali" => $this->murid->nama_wali,

            "rombel_id" => $this->murid->rombel_id,
            "status" => (StudentStatus::tryFrom((string) $this->murid->status) ?? StudentStatus::Nonaktif)->value,
        ]);
    }

    /**
     * Lulus hanya ditawarkan bila murid memang sudah lulus, supaya statusnya tidak
     * berubah saat data lain disimpan. Meluluskan murid lewat kenaikan tahun ajaran.
     *
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return collect(StudentStatus::cases())
            ->reject(fn (StudentStatus $status) => $status === StudentStatus::Lulus
                && $this->murid->status !== StudentStatus::Lulus->value)
            ->mapWithKeys(fn (StudentStatus $status) => [$status->value => $status->label()])
            ->all();
    }

    public function update()
    {
        $validate = ValidateMagic::run(
            [
                "nama" => "required",

                "nipd" => "required|unique:murid,nipd," . $this->murid->id,
                "jk" => "required|in:L,P",
                "nisn" => "required|unique:murid,nisn," . $this->murid->id,

                "tempat_lahir" => "required",
                "tanggal_lahir" => "required|date",

                "agama" => "nullable",
                "alamat" => "nullable",
                "rt" => "nullable",
                "rw" => "nullable",
                "kelurahan" => "nullable",
                "kecamatan" => "nullable",
                "hp" => "nullable",

                "email" => "nullable|unique:murid,email," . $this->murid->id,

                "nama_ayah" => "nullable",
                "nama_ibu" => "nullable",
                "nama_wali" => "nullable",

                "rombel_id" => "nullable|exists:rombel,id",
                "status" => ["required", Rule::in(array_keys($this->statusOptions()))],
            ],
            [
                "nama.required" => "Nama wajib diisi.",

                "nipd.unique" => "NIPD sudah digunakan.",
                "nipd.required" => "NIPD wajib diisi.",

                "jk.in" => "Jenis kelamin harus L atau P.",
                "jk.required" => "Jenis kelamin wajib diisi.",

                "nisn.unique" => "NISN sudah digunakan.",
                "nisn.required" => "NISN wajib diisi.",

                "tempat_lahir.required" => "Tempat lahir wajib diisi.",

                "tanggal_lahir.date" =>
                    "Tanggal lahir harus berupa tanggal yang valid.",
                "tanggal_lahir.required" => "Tanggal lahir wajib diisi.",

                "email.unique" => "Email sudah digunakan.",

                "rombel_id.exists" => "Rombel yang dipilih tidak valid.",

                "status.required" => "Status murid wajib dipilih.",
                "status.in" => "Status murid tidak valid.",
            ],
        );

        if (!$validate) {
            return;
        }

        $ditolak = app(StatusMuridService::class)
            ->alasanDitolak($this->murid, StudentStatus::from($this->status), $this->rombel_id);

        if ($ditolak) {
            foreach ($ditolak as $kolom => $pesan) {
                $this->addError($kolom, $pesan);
                ToastMagic::warning($pesan);
            }

            return;
        }

        $this->murid->update([
            "nama" => $this->nama,
            "nipd" => $this->nipd,
            "jk" => $this->jk,
            "nisn" => $this->nisn,
            "tempat_lahir" => $this->tempat_lahir,
            "tanggal_lahir" => $this->tanggal_lahir,

            "agama" => $this->agama,
            "alamat" => $this->alamat,
            "rt" => $this->rt,
            "rw" => $this->rw,
            "kelurahan" => $this->kelurahan,
            "kecamatan" => $this->kecamatan,
            "hp" => $this->hp,
            "email" => $this->email,

            "nama_ayah" => $this->nama_ayah,
            "nama_ibu" => $this->nama_ibu,
            "nama_wali" => $this->nama_wali,

            "rombel_id" => $this->rombel_id,
            "status" => $this->status,
        ]);

        ToastMagic::success("Data murid berhasil diperbarui.");
    }

    public function render()
    {
        return view("datamaster::livewire.data-murid.edit", [
            "listStatus" => $this->statusOptions(),
        ]);
    }
}
