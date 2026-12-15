<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\GaArea;
use App\Models\GaAset;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Aset & Penyusutan (Finance) — nilai perolehan, penyusutan garis lurus per
 * bulan, dan nilai buku aset. Datanya satu tabel dengan master aset GA
 * (`ga_master_aset`), jadi aset yang dicatat di sini juga dikenali GA.
 */
class AsetController extends Controller
{
    private const MODULE = 'finance-aset';

    /** Umur ekonomis umum (kelompok harta berwujud fiskal) dalam bulan. */
    private const UMUR = [
        ['label' => 'Kelompok 1 – 4 tahun (elektronik, komputer, perabot ringan)', 'bulan' => 48],
        ['label' => 'Kelompok 2 – 8 tahun (kendaraan, mesin kantor, mebel)', 'bulan' => 96],
        ['label' => 'Kelompok 3 – 16 tahun (mesin berat)', 'bulan' => 192],
        ['label' => 'Bangunan – 20 tahun', 'bulan' => 240],
    ];

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'area' => $request->string('area')->value(),
            'status' => $request->string('status')->value(),
        ];

        $semua = GaAset::query()->with('area')->withExists('ga_pemantauan_aset')->orderBy('nama_aset')->get();

        $baris = $semua->map(fn (GaAset $a): array => [
            'id' => $a->id,
            'nama_aset' => $a->nama_aset,
            'area_id' => $a->area_id,
            'area' => $a->area?->nama_area ?? 'Tanpa area',
            'status' => $a->status ?: 'Aktif',
            'tanggal_perolehan' => $a->tanggal_perolehan?->format('Y-m-d'),
            'tanggal_label' => $a->tanggal_perolehan?->locale('id')->translatedFormat('d M Y'),
            'harga_perolehan' => (float) $a->harga_perolehan,
            'umur_ekonomis_bulan' => (int) $a->umur_ekonomis_bulan,
            ...$a->penyusutan(),
            'jadwal' => $a->jadwalTahunan(),
            'dipantau' => (bool) $a->ga_pemantauan_aset_exists,
        ]);

        $aktif = $baris->where('status', 'Aktif');

        $tersaring = $baris
            ->filter(fn ($b) => ! $filters['cari'] || str_contains(mb_strtolower($b['nama_aset'].' '.$b['area']), mb_strtolower($filters['cari'])))
            ->filter(fn ($b) => ! $filters['area'] || (string) $b['area_id'] === $filters['area'])
            ->filter(fn ($b) => ! $filters['status'] || $b['status'] === $filters['status'])
            ->values();

        return Inertia::render('Finance/Aset/Index', [
            'daftar' => $tersaring,
            'filters' => $filters,
            'ringkasan' => [
                'jumlah' => $aktif->count(),
                'perolehan' => $aktif->sum('harga_perolehan'),
                'akumulasi' => $aktif->sum('akumulasi'),
                'nilai_buku' => $aktif->sum('nilai_buku'),
                'per_bulan' => $aktif->where('habis', false)->sum('per_bulan'),
            ],
            'per_area' => $aktif->groupBy('area')
                ->map(fn ($g, $k) => ['label' => (string) $k, 'jumlah' => $g->sum('nilai_buku')])
                ->sortByDesc('jumlah')->values(),
            'opsi' => [
                'area' => GaArea::query()->orderBy('nama_area')->get(['id', 'nama_area'])
                    ->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_area]),
                'umur' => self::UMUR,
                'hari_ini' => now()->format('Y-m-d'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $aset = GaAset::create([...$this->validasi($request), 'status' => 'Aktif']);

        $this->logger->log('created', "Tambah aset {$aset->nama_aset} ".$this->rp((float) $aset->harga_perolehan), self::MODULE, $aset);

        return back()->with('success', __('Aset :nama ditambahkan.', ['nama' => $aset->nama_aset]));
    }

    public function update(Request $request, GaAset $aset): RedirectResponse
    {
        $aset->update($this->validasi($request));

        $this->logger->log('updated', "Ubah aset {$aset->nama_aset}", self::MODULE, $aset);

        return back()->with('success', __('Aset :nama diperbarui.', ['nama' => $aset->nama_aset]));
    }

    /** Aktif <-> Nonaktif (mis. dijual, rusak, atau hilang). Aset nonaktif tidak dihitung di ringkasan. */
    public function status(GaAset $aset): RedirectResponse
    {
        $aset->update(['status' => ($aset->status ?: 'Aktif') === 'Aktif' ? 'Nonaktif' : 'Aktif']);

        $this->logger->log('updated', "Aset {$aset->nama_aset} jadi {$aset->status}", self::MODULE, $aset);

        return back()->with('success', __('Aset :nama sekarang :status.', ['nama' => $aset->nama_aset, 'status' => __($aset->status)]));
    }

    public function destroy(GaAset $aset): RedirectResponse
    {
        if ($aset->ga_pemantauan_aset()->exists()) {
            return back()->with('error', __('Aset ini sudah punya riwayat pemantauan GA, jadi tidak bisa dihapus. Nonaktifkan saja.'));
        }

        $nama = $aset->nama_aset;
        $this->logger->log('deleted', "Hapus aset {$nama}", self::MODULE, $aset);
        $aset->delete();

        return back()->with('success', __('Aset :nama dihapus.', ['nama' => $nama]));
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        // PHP server 32-bit: aturan before_or_equal:today meledak untuk tahun > 2038,
        // jadi dibandingkan sebagai teks Y-m-d.
        $data = $request->validate([
            'nama_aset' => ['required', 'string', 'max:150'],
            'area_id' => ['nullable', 'integer', 'exists:ga_master_area,id'],
            'tanggal_perolehan' => ['required', 'date_format:Y-m-d', function ($attr, $value, $gagal): void {
                if ((string) $value > now()->toDateString()) {
                    $gagal(__('Tanggal perolehan tidak boleh di masa depan.'));
                }
            }],
            'harga_perolehan' => ['required', 'numeric', 'min:1', 'max:99999999999'],
            'umur_ekonomis_bulan' => ['required', 'integer', 'min:1', 'max:600'],
        ], [], [
            'nama_aset' => 'nama aset', 'area_id' => 'area', 'tanggal_perolehan' => 'tanggal perolehan',
            'harga_perolehan' => 'harga perolehan', 'umur_ekonomis_bulan' => 'umur ekonomis',
        ]);

        return [...$data, 'area_id' => ($data['area_id'] ?? null) ?: null];
    }

    private function rp(float $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }
}
