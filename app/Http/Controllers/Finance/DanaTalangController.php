<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\DanaTalang;
use App\Models\Lead;
use App\Services\ActivityLogger;
use App\Support\MarketingOption;
use App\Support\PembayaranOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dana Talang — daftar siswa diambil otomatis dari yang Lulus Psikotes (HR).
 * Finance mencatat manual dana yang ditalangi LPK dan pelunasannya; saldo
 * per siswa = total talangan - total pelunasan.
 */
class DanaTalangController extends Controller
{
    private const MODULE = 'finance-dana-talang';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'batch' => $request->string('batch')->value(),
            'skema' => $request->string('skema')->value(),
        ];

        $dasar = Lead::query()
            ->where(fn ($q) => $q->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)->orWhereHas('danaTalang'));

        $daftar = (clone $dasar)
            ->search($filters['cari'])
            ->when($filters['batch'], fn ($q, $v) => $q->where('batch', $v))
            ->when($filters['skema'], fn ($q, $v) => $q->where('skema_pembayaran', $v))
            ->with(['danaTalang' => fn ($q) => $q->orderBy('id')])
            ->orderByDesc('batch')
            ->orderBy('nama_calon')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Lead $l): array {
                $talangan = (float) $l->danaTalang->where('tipe', DanaTalang::TALANGAN)->sum('jumlah');
                $pelunasan = (float) $l->danaTalang->where('tipe', DanaTalang::PELUNASAN)->sum('jumlah');

                return [
                    'id' => $l->id,
                    'nama_calon' => $l->nama_calon,
                    'batch' => (string) ($l->batch ?? ''),
                    'skema' => $l->skema_pembayaran,
                    'talangan' => $talangan,
                    'pelunasan' => $pelunasan,
                    'saldo' => $talangan - $pelunasan,
                    'riwayat' => $l->danaTalang->map(fn (DanaTalang $d): array => [
                        'id' => $d->id,
                        'tanggal' => $d->created_at?->locale('id')->translatedFormat('d M Y H:i'),
                        'tipe' => $d->tipe,
                        'jumlah' => (float) $d->jumlah,
                        'metode' => $d->metode,
                        'keterangan' => $d->keterangan,
                        'pic' => $d->pic,
                    ])->values(),
                ];
            });

        $semua = DanaTalang::query()->whereIn('lead_id', (clone $dasar)->select('id'));
        $talangan = (float) (clone $semua)->where('tipe', DanaTalang::TALANGAN)->sum('jumlah');
        $pelunasan = (float) (clone $semua)->where('tipe', DanaTalang::PELUNASAN)->sum('jumlah');

        return Inertia::render('Finance/DanaTalang/Index', [
            'daftar' => $daftar,
            'filters' => $filters,
            'ringkasan' => [
                'siswa' => (clone $dasar)->count(),
                'talangan' => $talangan,
                'pelunasan' => $pelunasan,
                'saldo' => $talangan - $pelunasan,
            ],
            'opsi' => [
                'batch' => (clone $dasar)->distinct()->pluck('batch')->filter()->sortDesc()->values(),
                'skema' => ['Skema 1', 'Skema 2', 'Skema 3'],
                'tipe' => DanaTalang::tipe(),
                'metode' => PembayaranOption::metode(),
            ],
        ]);
    }

    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:'.implode(',', DanaTalang::tipe())],
            'jumlah' => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'metode' => ['required', 'in:'.implode(',', PembayaranOption::metode())],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [], ['jumlah' => 'jumlah', 'metode' => 'metode']);

        if ($data['tipe'] === DanaTalang::PELUNASAN) {
            $saldo = (float) $lead->danaTalang()->where('tipe', DanaTalang::TALANGAN)->sum('jumlah')
                - (float) $lead->danaTalang()->where('tipe', DanaTalang::PELUNASAN)->sum('jumlah');

            if ($data['jumlah'] > $saldo + 0.01) {
                return back()->withErrors(['jumlah' => __('Pelunasan melebihi sisa talangan (Rp :sisa).', ['sisa' => number_format(max(0, $saldo), 0, ',', '.')])]);
            }
        }

        $baris = DanaTalang::create([
            'lead_id' => $lead->id,
            'nama_calon' => $lead->nama_calon,
            'tipe' => $data['tipe'],
            'jumlah' => $data['jumlah'],
            'metode' => $data['metode'],
            'keterangan' => $data['keterangan'] ?? null,
            'pic' => $request->user()->username,
        ]);

        $this->logger->log('created', "Catat {$data['tipe']} dana talang {$lead->nama_calon} sebesar ".number_format((float) $data['jumlah'], 0, ',', '.'), self::MODULE, $baris);

        return back()->with('success', __(':tipe dana talang :nama tercatat.', ['tipe' => __($data['tipe']), 'nama' => $lead->nama_calon]));
    }

    public function destroy(DanaTalang $danaTalang): RedirectResponse
    {
        $this->logger->log('deleted', "Hapus {$danaTalang->tipe} dana talang {$danaTalang->nama_calon} ".number_format((float) $danaTalang->jumlah, 0, ',', '.'), self::MODULE, $danaTalang);

        $danaTalang->delete();

        return back()->with('success', __('Baris dana talang dihapus.'));
    }
}
