<?php

declare(strict_types=1);

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\SumberLead;
use App\Models\TandaJadi;
use App\Support\MarketingOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard pemantauan Marketing: ringkasan & grafik calon siswa.
 *
 * Semua angka mengikuti filter yang sama (batch, program, rentang tanggal
 * masuk), kecuali tren bulanan yang selalu menampilkan 12 bulan terakhir
 * supaya polanya tetap terlihat walau rentang tanggal dipersempit.
 */
class DashboardController extends Controller
{
    private const KOSONG = 'Belum diisi';

    public function __invoke(Request $request): Response
    {
        $filters = [
            'batch' => $request->string('batch')->value(),
            'program' => $request->string('program')->value(),
            'dari' => $request->string('dari')->value(),
            'sampai' => $request->string('sampai')->value(),
        ];

        $base = fn (): Builder => $this->filtered($filters);

        $total = $base()->count();
        $perStatus = $this->hitung($base(), 'status');
        $lulus = (int) ($perStatus[MarketingOption::STATUS_LULUS_PSIKOTES] ?? 0);

        return Inertia::render('Marketing/Dashboard', [
            'filters' => $filters,

            'ringkasan' => [
                'total' => $total,
                'bulan_ini' => $base()->where('tanggal_masuk', '>=', now()->startOfMonth())->count(),
                'minggu_ini' => $base()->where('tanggal_masuk', '>=', now()->startOfWeek())->count(),
                'konversi' => $total > 0 ? round($lulus / $total * 100, 1) : 0,
            ],

            'status' => $this->urutkan($perStatus, MarketingOption::status()),
            'jenis_kelamin' => $this->urutkan($this->hitung($base(), 'jenis_kelamin'), MarketingOption::jenisKelamin()),
            'program' => $this->urutkan($this->hitung($base(), 'program'), MarketingOption::program()),
            'pendidikan' => $this->urutkan($this->hitung($base(), 'pendidikan_terakhir'), MarketingOption::pendidikan()),
            'sumber' => $this->urutkan(
                $this->hitung($base(), 'sumber'),
                SumberLead::aktif()->orderBy('nama')->pluck('nama')->all(),
                urutJumlah: true,
            ),
            'provinsi' => array_slice(
                array_values(array_filter(
                    $this->urutkan($this->hitung($base(), 'provinsi'), [], urutJumlah: true),
                    fn (array $row): bool => $row['label'] !== self::KOSONG,
                )),
                0,
                10,
            ),
            'tanda_jadi' => $this->tandaJadi($base()),
            'tren' => $this->tren($filters),
            'pic' => $this->kinerjaPic($base()),

            'terbaru' => $base()
                ->orderByDesc('tanggal_masuk')
                ->take(8)
                ->get(['id', 'nama_calon', 'sumber', 'status', 'provinsi', 'pic', 'tanggal_masuk'])
                ->map(fn (Lead $lead): array => [
                    'id' => $lead->id,
                    'nama' => $lead->nama_calon,
                    'sumber' => $lead->sumber,
                    'status' => $lead->status,
                    'provinsi' => $lead->provinsi,
                    'pic' => $lead->pic,
                    'tanggal' => $lead->tanggal_masuk?->format('d/m/Y'),
                ]),

            'opsi' => [
                'batch' => Lead::query()
                    ->whereNotNull('batch')->where('batch', '!=', '')
                    ->distinct()->orderByDesc('batch')->pluck('batch'),
                'program' => MarketingOption::program(),
            ],
        ]);
    }

    /** @param array<string, string> $filters */
    private function filtered(array $filters, bool $pakaiTanggal = true): Builder
    {
        return Lead::query()
            ->when($filters['batch'], fn ($q, $v) => $q->where('batch', $v))
            ->when($filters['program'], fn ($q, $v) => $q->where('program', $v))
            ->when($pakaiTanggal && $this->tanggal($filters['dari']), fn ($q) => $q->where('tanggal_masuk', '>=', $this->tanggal($filters['dari'])->startOfDay()))
            ->when($pakaiTanggal && $this->tanggal($filters['sampai']), fn ($q) => $q->where('tanggal_masuk', '<=', $this->tanggal($filters['sampai'])->endOfDay()));
    }

    private function tanggal(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, int> */
    private function hitung(Builder $query, string $kolom): array
    {
        return $query
            ->selectRaw("COALESCE(NULLIF(TRIM({$kolom}), ''), ?) AS label, COUNT(*) AS jumlah", [self::KOSONG])
            ->groupBy('label')
            ->pluck('jumlah', 'label')
            ->map(fn ($v): int => (int) $v)
            ->all();
    }

    /**
     * Gabungkan hasil hitung dengan daftar nilai baku: nilai baku tetap
     * muncul walau nol, nilai di luar daftar ikut di belakang.
     *
     * @param  array<string, int>  $hitung
     * @param  array<int, string>  $baku
     * @return array<int, array{label: string, jumlah: int}>
     */
    private function urutkan(array $hitung, array $baku, bool $urutJumlah = false): array
    {
        $hasil = [];

        foreach ($baku as $label) {
            $hasil[$label] = (int) ($hitung[$label] ?? 0);
        }

        foreach ($hitung as $label => $jumlah) {
            $hasil[$label] ??= $jumlah;
        }

        // "Belum diisi" tidak dimunculkan kalau nol.
        if (($hasil[self::KOSONG] ?? null) === 0) {
            unset($hasil[self::KOSONG]);
        }

        $rows = array_map(
            fn (string $label, int $jumlah): array => ['label' => $label, 'jumlah' => $jumlah],
            array_keys($hasil),
            array_values($hasil),
        );

        if ($urutJumlah) {
            usort($rows, fn (array $a, array $b): int => $b['jumlah'] <=> $a['jumlah']);
        }

        return $rows;
    }

    /**
     * Status tanda jadi untuk calon siswa yang sudah lulus psikotes.
     * Dipakai tanda jadi terbaru per lead; yang belum punya catatan
     * dihitung "Belum Input".
     *
     * @return array<int, array{label: string, jumlah: int}>
     */
    private function tandaJadi(Builder $query): array
    {
        $leadIds = $query
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->pluck('id');

        if ($leadIds->isEmpty()) {
            return [];
        }

        $terbaru = TandaJadi::query()
            ->whereIn('lead_id', $leadIds)
            ->orderBy('id')
            ->get(['lead_id', 'status'])
            ->keyBy('lead_id');

        $hitung = ['Belum Input' => 0];

        foreach ($leadIds as $id) {
            $label = isset($terbaru[$id])
                ? (filled($terbaru[$id]->status) ? $terbaru[$id]->status : 'Menunggu Verifikasi')
                : 'Belum Input';

            $hitung[$label] = ($hitung[$label] ?? 0) + 1;
        }

        return $this->urutkan($hitung, [], urutJumlah: true);
    }

    /**
     * Jumlah lead masuk per bulan, 12 bulan terakhir.
     *
     * @param  array<string, string>  $filters
     * @return array<int, array{bulan: string, label: string, jumlah: int, lulus: int}>
     */
    private function tren(array $filters): array
    {
        $mulai = now()->startOfMonth()->subMonths(11);

        $rows = $this->filtered($filters, pakaiTanggal: false)
            ->where('tanggal_masuk', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(tanggal_masuk, '%Y-%m') AS bulan, COUNT(*) AS jumlah")
            ->selectRaw('SUM(status = ?) AS lulus', [MarketingOption::STATUS_LULUS_PSIKOTES])
            ->groupBy('bulan')
            ->get()
            ->keyBy('bulan');

        $hasil = [];

        for ($i = 0; $i < 12; $i++) {
            $tgl = $mulai->copy()->addMonths($i);
            $key = $tgl->format('Y-m');

            $hasil[] = [
                'bulan' => $key,
                'label' => $tgl->translatedFormat('M y'), // ikut bahasa aktif
                'jumlah' => (int) ($rows[$key]->jumlah ?? 0),
                'lulus' => (int) ($rows[$key]->lulus ?? 0),
            ];
        }

        return $hasil;
    }

    /**
     * Kinerja per PIC: jumlah lead dan berapa yang sudah lulus psikotes.
     *
     * @return array<int, array{pic: string, total: int, lulus: int, konversi: float}>
     */
    private function kinerjaPic(Builder $query): array
    {
        return $query
            ->selectRaw('pic, COUNT(*) AS total')
            ->selectRaw('SUM(status = ?) AS lulus', [MarketingOption::STATUS_LULUS_PSIKOTES])
            ->selectRaw("SUM(status IN ('Tidak Lanjut', 'Tolak')) AS gugur")
            ->groupBy('pic')
            ->orderByDesc('total')
            ->take(10)
            ->get()
            ->map(fn ($row): array => [
                'pic' => $row->pic ?: '-',
                'total' => (int) $row->total,
                'lulus' => (int) $row->lulus,
                'gugur' => (int) $row->gugur,
                'konversi' => $row->total > 0 ? round($row->lulus / $row->total * 100, 1) : 0,
            ])
            ->all();
    }
}
