<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\PembayaranPelatihan;
use App\Models\TandaJadi;
use App\Services\ActivityLogger;
use App\Services\PembayaranService;
use App\Support\MarketingOption;
use App\Support\PembayaranOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Pembayaran Pelatihan — daftar siswa diambil otomatis dari yang Lulus
 * Psikotes (HR), lengkap dengan tangga tagihan dan sisa per siswa. Finance
 * cukup mencatat uang masuk; alokasi ke tahap tagihan dihitung sistem.
 */
class PembayaranPelatihanController extends Controller
{
    private const MODULE = 'finance';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PembayaranService $pembayaran,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'batch' => $request->string('batch')->value(),
            'status' => $request->string('status')->value(),
        ];

        $setelan = $this->pembayaran->setelan();

        $leads = Lead::query()
            // Siswa yang sudah membayar tetap tampil walau statusnya berubah.
            ->where(fn ($q) => $q->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)->orWhereHas('pembayaran'))
            ->search($filters['cari'])
            ->when($filters['batch'], fn ($q, $v) => $q->where('batch', $v))
            ->with(['pembayaran' => fn ($q) => $q->orderBy('id')])
            ->orderByDesc('batch')
            ->orderBy('nama_calon')
            ->get();

        // Baris ledger yang berasal dari input Tanda Jadi Marketing: dibatalkan
        // lewat Verifikasi Tanda Jadi, bukan dihapus di sini.
        $dariTandaJadi = TandaJadi::query()->whereIn('lead_id', $leads->modelKeys())->get()
            ->flatMap(fn (TandaJadi $t) => $t->pembayaranIds())->flip();

        $baris = $leads->map(function (Lead $l) use ($setelan, $dariTandaJadi): array {
            $ringkas = $this->pembayaran->ringkasan($l, (float) $l->pembayaran->sum('jumlah_bayar'), $setelan);

            return [
                'id' => $l->id,
                'nama_calon' => $l->nama_calon,
                'batch' => (string) ($l->batch ?? ''),
                'skema' => $l->skema_pembayaran,
                'program' => $l->program,
                'biaya_pelatihan' => (float) ($l->biaya_pelatihan ?? 0),
                ...$ringkas,
                'riwayat' => $l->pembayaran->map(fn (PembayaranPelatihan $p): array => [
                    'id' => $p->id,
                    'tanggal' => $p->created_at?->locale('id')->translatedFormat('d M Y H:i'),
                    'jenis' => $p->jenis_pembayaran,
                    'jumlah' => (float) $p->jumlah_bayar,
                    'metode' => $p->metode_bayar,
                    'catatan' => $p->catatan,
                    'pic' => $p->pic,
                    'dari_tanda_jadi' => $dariTandaJadi->has($p->id),
                ])->values(),
            ];
        });

        $tersaring = $baris->filter(fn (array $b): bool => match ($filters['status']) {
            'Lunas' => $b['lunas'],
            'Belum Lunas' => ! $b['lunas'],
            default => true,
        })->values();

        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return Inertia::render('Finance/Pembayaran/Index', [
            'daftar' => new LengthAwarePaginator(
                $tersaring->forPage($halaman, 15)->values(),
                $tersaring->count(),
                15,
                $halaman,
                ['path' => $request->url(), 'query' => $request->query()],
            ),
            'filters' => $filters,
            'ringkasan' => [
                'siswa' => $baris->count(),
                'lunas' => $baris->where('lunas', true)->count(),
                'tagihan' => $baris->sum('total_tagihan'),
                'dibayar' => $baris->sum('dibayar'),
                'sisa' => $baris->sum('sisa'),
            ],
            'opsi' => [
                'batch' => $leads->pluck('batch')->filter()->unique()->sortDesc()->values(),
                'metode' => PembayaranOption::metode(),
                'setelan_belum_lengkap' => $this->pembayaran->setelanBelumLengkap(),
            ],
        ]);
    }

    /** Catat uang masuk; sistem membaginya ke tahap tagihan yang belum lunas. */
    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'metode' => ['required', 'in:'.implode(',', PembayaranOption::metode())],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [], ['jumlah' => 'jumlah bayar', 'metode' => 'metode bayar']);

        try {
            $this->pembayaran->catat($lead, (float) $data['jumlah'], (string) ($data['catatan'] ?? ''), $request->user()->username, $data['metode']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->logger->log('created', "Catat pembayaran {$lead->nama_calon} sebesar ".number_format((float) $data['jumlah'], 0, ',', '.'), self::MODULE, $lead);

        return back()->with('success', __('Pembayaran :nama tercatat.', ['nama' => $lead->nama_calon]));
    }

    public function destroy(PembayaranPelatihan $pembayaran): RedirectResponse
    {
        $dariTandaJadi = TandaJadi::query()->where('lead_id', $pembayaran->lead_id)->get()
            ->contains(fn (TandaJadi $t) => in_array($pembayaran->id, $t->pembayaranIds(), true));

        if ($dariTandaJadi) {
            return back()->with('error', __('Baris ini berasal dari input Tanda Jadi Marketing. Batalkan lewat menu Verifikasi Tanda Jadi (Tolak).'));
        }

        $this->logger->log('deleted', "Hapus pembayaran {$pembayaran->nama_calon} {$pembayaran->jenis_pembayaran} ".number_format((float) $pembayaran->jumlah_bayar, 0, ',', '.'), self::MODULE, $pembayaran);

        $pembayaran->delete();

        return back()->with('success', __('Baris pembayaran dihapus.'));
    }
}
