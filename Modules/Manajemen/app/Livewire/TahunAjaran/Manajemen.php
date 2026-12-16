<?php

namespace Modules\Manajemen\Livewire\TahunAjaran;

use App\Helpers\ToastMagic;
use App\Models\Murid\Murid;
use App\Models\Murid\Rombel\Rombel;
use App\Models\Murid\Rombel\Tingkat;
use App\Models\Setting;
use App\Services\Murid\StatusMuridService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Component;

class Manajemen extends Component
{
    public string $currentAcademicYearLabel = '';

    public string $nextAcademicYearLabel = '';

    public ?string $lastProcessedAt = null;

    public array $levelStats = [];

    public function mount(): void
    {
        $this->refreshSummary();
    }

    private function getAcademicYearStart(?Carbon $date = null): int
    {
        $date ??= now();

        return $date->month >= 7 ? (int) $date->year : (int) $date->year - 1;
    }

    private function formatAcademicYear(int $startYear): string
    {
        return $startYear . ' / ' . ($startYear + 1);
    }

    private function getTingkatOrder(string $nama): int
    {
        return match (strtoupper(trim($nama))) {
            'X' => 1,
            'XI' => 2,
            'XII' => 3,
            default => 99,
        };
    }

    private function getTingkatModel(string $nama): ?Tingkat
    {
        return Tingkat::query()->where('nama', strtoupper(trim($nama)))->first();
    }

    private function getTargetTahunMasukForTingkat(string $tingkat, int $academicYearStart): int
    {
        return match (strtoupper(trim($tingkat))) {
            'X' => $academicYearStart,
            'XI' => $academicYearStart - 1,
            'XII' => $academicYearStart - 2,
            default => $academicYearStart,
        };
    }

    private function refreshSummary(): void
    {
        $currentStart = $this->getAcademicYearStart();

        $this->currentAcademicYearLabel = $this->formatAcademicYear($currentStart);
        $this->nextAcademicYearLabel = $this->formatAcademicYear($currentStart + 1);
        $this->lastProcessedAt = Setting::query()
            ->where('key', 'tahun_ajaran_terakhir_diproses')
            ->value('value');

        $this->levelStats = collect(['X', 'XI', 'XII'])
            ->mapWithKeys(function ($level) {
                $count = Murid::query()
                    ->aktif()
                    ->whereHas('rombel.tingkat', function ($query) use ($level) {
                        $query->where('nama', $level);
                    })
                    ->count();

                return [$level => $count];
            })
            ->all();

        $this->levelStats['Lulus'] = $this->hasMuridStatusColumn()
            ? Murid::query()->where('status', 'lulus')->count()
            : Murid::query()->whereNull('rombel_id')->count();
    }

    private function hasMuridStatusColumn(): bool
    {
        static $hasStatusColumn = null;

        return $hasStatusColumn ??= Schema::hasColumn('murid', 'status');
    }

    /**
     * Kenaikan ke tahun ajaran yang sama tidak boleh dua kali: murid akan naik dua tingkat.
     * Batas 10 bulan menjaga agar proses di bulan Juli tidak menahan proses Juni tahun depannya.
     */
    private function sudahDiproses(string $tahunTujuan): bool
    {
        Setting::firstOrCreate(['key' => 'tahun_ajaran_aktif'], ['value' => '']);

        // Baris dikunci sampai transaksi selesai, jadi klik ganda menunggu lalu ditolak.
        $setting = Setting::query()
            ->whereIn('key', ['tahun_ajaran_aktif', 'tahun_ajaran_terakhir_diproses'])
            ->lockForUpdate()
            ->pluck('value', 'key');

        $terakhir = $setting['tahun_ajaran_terakhir_diproses'] ?? null;

        return $setting['tahun_ajaran_aktif'] === $tahunTujuan
            && $terakhir
            && Carbon::parse($terakhir)->gt(now()->subMonths(10));
    }

    #[On('proses-kenaikan-kelas')]
    public function prosesKenaikanKelas(StatusMuridService $aturan): void
    {
        $currentStart = $this->getAcademicYearStart();
        $nextStart = $currentStart + 1;

        $result = DB::transaction(function () use ($nextStart, $aturan) {
            if ($this->sudahDiproses($this->formatAcademicYear($nextStart))) {
                return null;
            }

            $totalAktif = Murid::query()->aktif()->count();

            $rombels = Rombel::query()
                ->with([
                    'tingkat',
                    'jurusan',
                    'indeks',
                ])
                ->get()
                ->sortByDesc(fn ($rombel) => $this->getTingkatOrder($rombel->tingkat?->nama ?? ''))
                ->values();

            $promotedCount = 0;
            $graduatedCount = 0;

            foreach ($rombels as $rombel) {
                $tingkat = $aturan->tingkat($rombel);
                $nextTingkat = $aturan->tingkatBerikutnya($tingkat);

                if ($aturan->bolehLulus($tingkat)) {
                    $graduatePayload = [
                        'rombel_id' => null,
                    ];

                    if ($this->hasMuridStatusColumn()) {
                        $graduatePayload['status'] = 'lulus';
                    }

                    $graduatedCount += Murid::query()
                        ->aktif()
                        ->where('rombel_id', $rombel->id)
                        ->update($graduatePayload);

                    continue;
                }

                // Tingkat kosong atau tidak dikenal: jangan dinaikkan, apalagi diluluskan.
                if (!$nextTingkat) {
                    continue;
                }

                $nextTingkatModel = Tingkat::firstOrCreate(
                    [
                        'nama' => $nextTingkat,
                    ]
                );

                $targetRombel = Rombel::firstOrCreate(
                    [
                        'tingkat_id' => $nextTingkatModel->id,
                        'jurusan_id' => $rombel->jurusan_id,
                        'indeks_id'  => $rombel->indeks_id, // Bisa null
                    ],
                    [
                        'tahun_masuk' => $this->getTargetTahunMasukForTingkat(
                            $nextTingkat,
                            $nextStart
                        ),
                    ],
                );

                $targetTahunMasuk = $this->getTargetTahunMasukForTingkat(
                    $nextTingkat,
                    $nextStart
                );

                if (
                    !$targetRombel->tahun_masuk ||
                    (int) $targetRombel->tahun_masuk !== $targetTahunMasuk
                ) {
                    $targetRombel->update([
                        'tahun_masuk' => $targetTahunMasuk,
                    ]);
                }

                $promotedCount += Murid::query()
                    ->aktif()
                    ->where('rombel_id', $rombel->id)
                    ->update([
                        'rombel_id' => $targetRombel->id,
                    ]);
            }

            Setting::updateOrCreate(
                [
                    'key' => 'tahun_ajaran_terakhir_diproses',
                ],
                [
                    'value' => now()->format('Y-m-d H:i:s'),
                ],
            );

            Setting::updateOrCreate(
                [
                    'key' => 'tahun_ajaran_aktif',
                ],
                [
                    'value' => $this->formatAcademicYear($nextStart),
                ],
            );

            return [
                $promotedCount,
                $graduatedCount,
                $totalAktif - $promotedCount - $graduatedCount,
            ];
        });

        if (!$result) {
            ToastMagic::warning(
                'Kenaikan kelas ditolak',
                'Kenaikan ke tahun ajaran ' . $this->formatAcademicYear($nextStart) . ' sudah pernah diproses.'
            );

            return;
        }

        ToastMagic::success(
            'Kenaikan kelas selesai',
            'Berhasil dipromosikan: ' . $result[0] . ' murid. Lulus: ' . $result[1] . ' murid.'
                . ($result[2] ? ' Dilewati: ' . $result[2] . ' murid karena kelas atau tingkatnya belum benar.' : '')
        );

        $this->refreshSummary();
    }

    public function render()
    {
        return view('manajemen::livewire.tahun-ajaran.manajemen', [
            'currentAcademicYearLabel' => $this->currentAcademicYearLabel,
            'nextAcademicYearLabel' => $this->nextAcademicYearLabel,
            'lastProcessedAt' => $this->lastProcessedAt,
            'levelStats' => $this->levelStats,
        ]);
    }
}
