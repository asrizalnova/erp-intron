<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Concerns\FilterLaporanFinance;
use App\Http\Requests\Finance\RfaKeputusanRequest;
use App\Http\Resources\RfaResource;
use App\Models\RfaPengajuan;
use App\Services\ActivityLogger;
use App\Services\RfaNotifier;
use App\Support\RfaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * RFA Persetujuan Direktur — tahap kedua, pengganti sisi Direktur di RFA.gs.
 *
 * Di portal lama "Direktur" berarti siapa pun yang login sebagai Superadmin,
 * tanpa field penugasan. Di sini wewenangnya dipasang pada hak approve menu
 * ini. Superadmin tetap otomatis mendapatkannya lewat bypass hak akses, jadi
 * perilakunya sama, tapi nanti bisa diberikan ke role Direktur tersendiri
 * tanpa mengubah kode.
 *
 * Daftarnya sengaja HANYA memuat pengajuan yang sudah lewat Finance.
 * Pengajuan yang masih diperiksa Finance atau sudah ditolak Finance bukan
 * urusan Direktur, dan menampilkannya cuma menambah kebisingan.
 */
class RfaDirekturController extends Controller
{
    use FilterLaporanFinance;

    private const MODULE = 'rfa-direktur';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly RfaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $pengajuan = $this->saring(RfaPengajuan::query(), $filters)
            ->with(['item' => fn ($q) => $q->orderBy('id'), 'lpj:id,rfa_pengajuan_id,status'])
            ->whereNotIn('status', [RfaOption::MENUNGGU_FINANCE, RfaOption::DITOLAK_FINANCE])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (RfaPengajuan $r): array => RfaResource::make($r)->resolve());

        return Inertia::render('Finance/Rfa/Direktur', [
            'pengajuan' => $pengajuan,
            'filters' => $filters,

            'menunggu' => RfaPengajuan::query()->where('status', RfaOption::MENUNGGU_DIREKTUR)->count(),

            'opsi' => [
                // Status Menunggu Finance dan Ditolak Finance sengaja tidak
                // ditawarkan: tidak akan pernah ada hasilnya di halaman ini.
                'status' => array_values(array_diff(
                    RfaOption::status(),
                    [RfaOption::MENUNGGU_FINANCE, RfaOption::DITOLAK_FINANCE],
                )),
                'warna_status' => RfaOption::warnaStatus(),
                'penjelasan_status' => RfaOption::penjelasanStatus(),
                'divisi' => RfaPengajuan::query()->distinct()->orderBy('divisi')
                    ->pluck('divisi')->filter()->values(),
                ...$this->opsiTanggal(RfaPengajuan::query()),
            ],
        ]);
    }

    /**
     * Setujui. Catatan opsional. Setelah ini Finance yang mentransfer.
     */
    public function setuju(RfaKeputusanRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        if ($rfa->status !== RfaOption::MENUNGGU_DIREKTUR) {
            return back()->with('error', $this->salahTahap($rfa));
        }

        $rfa->update([
            'status' => RfaOption::DISETUJUI,
            'tanggal_direktur_diproses' => now(),
            'direktur_diproses_oleh' => $request->user()->username,
            'catatan_direktur' => $request->validated('catatan'),
        ]);

        $this->notifier->disetujuiDirektur($rfa);

        $this->logger->log('approved', "Setujui RFA \"{$rfa->nama_proyek}\" ({$rfa->form_no})", self::MODULE, $rfa);

        return back()->with('success', __('RFA ":nama_proyek" disetujui, menunggu Finance mencairkan dana.', ['nama_proyek' => $rfa->nama_proyek]));
    }

    /**
     * Tolak di tahap Direktur. Alasan wajib dan keputusannya final.
     */
    public function tolak(RfaKeputusanRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        if ($rfa->status !== RfaOption::MENUNGGU_DIREKTUR) {
            return back()->with('error', $this->salahTahap($rfa));
        }

        $rfa->update([
            'status' => RfaOption::DITOLAK_DIREKTUR,
            'tanggal_direktur_diproses' => now(),
            'direktur_diproses_oleh' => $request->user()->username,
            'catatan_direktur' => $request->validated('catatan'),
        ]);

        $this->logger->log('rejected', "Tolak RFA \"{$rfa->nama_proyek}\" ({$rfa->form_no})", self::MODULE, $rfa);

        return back()->with('success', __('RFA ":nama_proyek" ditolak.', ['nama_proyek' => $rfa->nama_proyek]));
    }

    private function salahTahap(RfaPengajuan $rfa): string
    {
        return __('Pengajuan ini sudah bukan di tahap :tahap (status sekarang: :status). Muat ulang halaman untuk melihat yang terbaru.', [
            'tahap' => __(RfaOption::MENUNGGU_DIREKTUR),
            'status' => __($rfa->status),
        ]);
    }
}