<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\VerifikasiTandaJadiRequest;
use App\Http\Resources\TandaJadiResource;
use App\Models\TandaJadi;
use App\Services\ActivityLogger;
use App\Services\CalonSiswaNotifier;
use App\Services\PembayaranService;
use App\Support\PembayaranOption;
use App\Support\TandaJadiOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Verifikasi Tanda Jadi (Finance) — pengganti sisi Finance di TandaJadi.gs.
 *
 * Finance memeriksa nominal dan bukti transfer yang diinput Marketing, lalu
 * menyetujui, mengoreksi nominalnya, atau menolak.
 *
 * Tiga aksi, tiga akibat berbeda pada ledger:
 *
 *   setuju  : ledger dibiarkan apa adanya, catatannya saja yang diperbarui.
 *   koreksi : baris ledger lama dibatalkan, lalu uangnya dialokasikan ulang
 *             dengan nominal yang benar. Tidak bisa sekadar mengubah angka
 *             di baris lama, karena nominal baru bisa jatuh ke tahap tagihan
 *             yang berbeda.
 *   tolak   : baris ledger dibatalkan seluruhnya, siswa kembali terbaca
 *             belum membayar.
 */
class VerifikasiTandaJadiController extends Controller
{
    private const MODULE = 'finance-tanda-jadi';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PembayaranService $pembayaran,
        private readonly CalonSiswaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
        ];

        $daftar = TandaJadi::query()
            ->with('lead')
            ->cari($filters['cari'])
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))

            // Yang menunggu selalu di atas, sisanya terbaru dulu. Finance
            // membuka halaman ini untuk mengerjakan antrean, bukan membaca
            // riwayat.
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [TandaJadiOption::MENUNGGU])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (TandaJadi $t): array => TandaJadiResource::make($t)->resolve());

        $setelan = $this->pembayaran->setelan();

        return Inertia::render('Finance/TandaJadi/Verifikasi', [
            'daftar' => $daftar,
            'filters' => $filters,

            'ringkasan' => [
                'menunggu' => TandaJadi::query()->menunggu()->count(),
                'nominal_tanda_jadi' => $setelan[PembayaranOption::KUNCI_TANDA_JADI],
            ],

            'opsi' => [
                'status' => TandaJadiOption::statusBaris(),
                'warna_status' => TandaJadiOption::warnaStatus(),
                'setelan_belum_lengkap' => $this->pembayaran->setelanBelumLengkap(),
            ],
        ]);
    }

    /**
     * Proses satu input Tanda Jadi.
     *
     * Seluruh perubahan ledger dan baris tanda jadi dibungkus satu transaksi,
     * supaya tidak pernah ada keadaan di mana ledgernya sudah dibatalkan tapi
     * statusnya masih menunggu, atau sebaliknya.
     */
    public function verifikasi(VerifikasiTandaJadiRequest $request, TandaJadi $tandaJadi): RedirectResponse
    {
        if (! $tandaJadi->menunggu()) {
            return back()->with(
                'error',
                "Input ini sudah diproses (status sekarang: {$tandaJadi->status}). "
                .'Mungkin ada orang lain yang memverifikasinya lebih dulu. Muat ulang halaman.',
            );
        }

        $data = $request->validated();
        $aksi = $data['aksi'];
        $catatan = $data['catatan'] ?? null;

        try {
            DB::transaction(function () use ($tandaJadi, $aksi, $data, $catatan, $request): void {
                match ($aksi) {
                    TandaJadiOption::AKSI_SETUJU => $this->setujui($tandaJadi),
                    TandaJadiOption::AKSI_KOREKSI => $this->koreksi($tandaJadi, (float) $data['jumlah'], $request->user()->username),
                    TandaJadiOption::AKSI_TOLAK => $this->tolak($tandaJadi),
                };

                $tandaJadi->update([
                    'status' => $aksi === TandaJadiOption::AKSI_TOLAK
                        ? TandaJadiOption::DITOLAK
                        : TandaJadiOption::TERVERIFIKASI,
                    'verif_oleh' => $request->user()->username,
                    'verif_nama' => $request->user()->name,
                    'tanggal_verif' => now(),
                    'catatan_finance' => $catatan,
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifier->tandaJadiDiverifikasi($tandaJadi->fresh(), $aksi);

        $this->logger->log(
            $aksi === TandaJadiOption::AKSI_TOLAK ? 'rejected' : 'approved',
            "Verifikasi Tanda Jadi ({$aksi}) {$tandaJadi->nama_calon} sebesar ".number_format((float) $tandaJadi->jumlah, 0, ',', '.'),
            self::MODULE,
            $tandaJadi,
        );

        return back()->with('success', match ($aksi) {
            TandaJadiOption::AKSI_TOLAK => 'Ditolak. Pembayarannya otomatis dibatalkan dan siswa kembali terbaca belum membayar.',
            TandaJadiOption::AKSI_KOREKSI => 'Terverifikasi dengan nominal koreksi, alokasi pembayarannya sudah disesuaikan.',
            default => 'Terverifikasi.',
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    private function setujui(TandaJadi $tandaJadi): void
    {
        $this->pembayaran->ubahCatatan(
            $tandaJadi->pembayaranIds(),
            'Diinput Marketing, diverifikasi Finance',
        );
    }

    /**
     * Koreksi nominal.
     *
     * Baris ledger lama DIBATALKAN lalu uangnya dialokasikan ulang, bukan
     * angkanya yang diubah di tempat. Nominal yang berbeda bisa jatuh ke
     * tahap tagihan yang berbeda, dan mengubah angka saja akan meninggalkan
     * jenis pembayaran yang tidak lagi cocok dengan nominalnya.
     */
    private function koreksi(TandaJadi $tandaJadi, float $nominal, string $pic): void
    {
        if (abs($nominal - (float) $tandaJadi->jumlah) < 0.01) {
            $this->setujui($tandaJadi);

            return;
        }

        $lead = $tandaJadi->lead;

        if ($lead === null) {
            throw new RuntimeException('Data siswa untuk input ini sudah tidak ada, jadi nominalnya tidak bisa dikoreksi.');
        }

        $this->pembayaran->batalkan($tandaJadi->pembayaranIds());

        $ids = $this->pembayaran->catat(
            $lead,
            $nominal,
            'Diinput Marketing, nominal dikoreksi dan diverifikasi Finance',
            $pic,
        );

        $tandaJadi->setPembayaranIds($ids);
        $tandaJadi->jumlah = $nominal;
    }

    private function tolak(TandaJadi $tandaJadi): void
    {
        $this->pembayaran->batalkan($tandaJadi->pembayaranIds());

        $tandaJadi->setPembayaranIds([]);
    }
}