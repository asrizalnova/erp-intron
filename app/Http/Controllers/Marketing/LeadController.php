<?php

declare(strict_types=1);

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\LeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Models\MarketingBatch;
use App\Models\SumberLead;
use App\Services\ActivityLogger;
use App\Support\MarketingOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Calon siswa (Leads) — pengganti Marketing.gs bagian leads.
 */
class LeadController extends Controller
{
    private const MODULE = 'marketing';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
            'status' => $request->string('status')->value(),
            'sumber' => $request->string('sumber')->value(),
            'batch' => $request->string('batch')->value(),
            'program' => $request->string('program')->value(),
        ];

        $leads = Lead::query()
            ->search($filters['search'])
            ->status($filters['status'])
            ->when($filters['sumber'], fn ($q, $v) => $q->where('sumber', $v))
            ->when($filters['batch'], fn ($q, $v) => $q->where('batch', $v))
            ->when($filters['program'], fn ($q, $v) => $q->where('program', $v))
            ->orderByDesc('tanggal_masuk')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Lead $lead): array => LeadResource::make($lead)->resolve());

        return Inertia::render('Marketing/Leads/Index', [
            'leads' => $leads,
            'filters' => $filters,
            'statistik' => $this->statistik(),
            // Kartu pertama: total calon siswa yang terdaftar di sistem (semua status).
            'total' => Lead::query()->count(),
            'opsi' => [
                'status' => MarketingOption::status(),
                'status_manual' => MarketingOption::statusManual(),
                'program' => MarketingOption::program(),
                'skema_pembayaran' => MarketingOption::skemaPembayaran(),
                'skema_default' => MarketingOption::SKEMA_DEFAULT,
                'pendidikan' => MarketingOption::pendidikan(),
                'jenis_kelamin' => MarketingOption::jenisKelamin(),
                'bulan' => MarketingOption::bulan(),
                'batch_min' => MarketingOption::BATCH_NOMOR_MIN,
                'batch_maks' => MarketingOption::BATCH_NOMOR_MAKS,
                // Pilihan batch di form (aktif saja); daftar kelola hanya untuk Superadmin.
                'batch' => MarketingBatch::query()->aktif()->urut()->pluck('nama'),
                'kelola_batch' => $request->user()->isSuperAdmin() ? $this->daftarBatch() : null,
                // Batch berjalan (diatur Superadmin) jadi isian awal batch di form calon siswa baru.
                'batch_berjalan' => MarketingBatch::query()->aktif()->where('berjalan', true)->first(['nomor', 'bulan', 'tahun', 'nama']),
                'sumber' => SumberLead::aktif()->orderBy('nama')->pluck('nama'),
                'batch_terpakai' => Lead::query()
                    ->whereNotNull('batch')->where('batch', '!=', '')
                    ->distinct()->orderByDesc('batch')->pluck('batch'),
            ],
        ]);
    }

    public function store(LeadRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $lead = Lead::create([
            ...$data,
            'tanggal_masuk' => now(),
            'status' => MarketingOption::STATUS_AWAL,
            'pic' => $request->user()->username,
        ]);

        $this->logger->log('created', "Menambah calon siswa {$lead->nama_calon}", self::MODULE, $lead);

        return back()->with('success', __('Calon siswa :nama_calon berhasil ditambahkan.', ['nama_calon' => $lead->nama_calon]));
    }

    public function update(LeadRequest $request, Lead $lead): RedirectResponse
    {
        $data = $request->validated();

        // "Lulus Psikotes" hanya boleh datang dari pencatatan hasil psikotes
        // oleh HR. Dicek di server, bukan cuma disembunyikan di form, supaya
        // tetap aman walau permintaannya tidak lewat UI.
        if (($data['status'] ?? null) === MarketingOption::STATUS_LULUS_PSIKOTES
            && ! $lead->sudahLulusPsikotes()) {
            return back()->with(
                'error',
                __('Status "Lulus Psikotes" hanya bisa ditetapkan HR lewat pencatatan hasil psikotes.'),
            );
        }

        // Status lulus yang sudah terlanjur benar jangan ikut tertimpa.
        if ($lead->sudahLulusPsikotes()) {
            unset($data['status']);
        }

        $lead->update($data);

        $this->logger->log('updated', "Memperbarui calon siswa {$lead->nama_calon}", self::MODULE, $lead);

        return back()->with('success', __('Data :nama_calon berhasil diperbarui.', ['nama_calon' => $lead->nama_calon]));
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $riwayat = $lead->riwayatTerkait();

        if ($riwayat !== []) {
            return back()->with('error', __('Calon siswa ini masih punya riwayat di :riwayat, jadi tidak bisa dihapus permanen. Kalau prosesnya mau dihentikan, ubah statusnya jadi "Tidak Lanjut".', [
                'riwayat' => implode(', ', $riwayat),
            ]));
        }

        $nama = $lead->nama_calon;
        $lead->delete();

        $this->logger->log('deleted', "Menghapus calon siswa {$nama}", self::MODULE, $lead);

        return back()->with('success', __('Calon siswa :nama berhasil dihapus.', ['nama' => $nama]));
    }

    /** Semua batch + jumlah calon siswa yang memakainya (untuk Superadmin). */
    private function daftarBatch(): array
    {
        $dipakai = Lead::query()->whereNotNull('batch')->selectRaw('batch, COUNT(*) AS n')->groupBy('batch')->pluck('n', 'batch');

        return MarketingBatch::query()->urut()->get()->map(fn (MarketingBatch $b): array => [
            'id' => $b->id,
            'nama' => $b->nama,
            'aktif' => $b->status === 'Aktif',
            'berjalan' => $b->berjalan,
            'dipakai' => (int) ($dipakai[$b->nama] ?? 0),
        ])->all();
    }

    /**
     * Jumlah lead per status, dipakai untuk kartu ringkasan di atas tabel.
     *
     * @return array<int, array{status: string, jumlah: int}>
     */
    private function statistik(): array
    {
        $hitung = Lead::query()
            ->selectRaw('status, COUNT(*) AS jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return array_map(
            static fn (string $status): array => [
                'status' => $status,
                'jumlah' => (int) ($hitung[$status] ?? 0),
            ],
            MarketingOption::status(),
        );
    }
}
