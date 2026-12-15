<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\GaArea;
use App\Models\GaAset;
use App\Models\GaPemantauanAset;
use App\Models\GaPemeliharaanFasilitas;
use App\Services\ActivityLogger;
use App\Support\Excel;
use App\Support\GaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Pemeliharaan fasilitas: laporan kerusakan per area (opsional terkait aset),
 * Dilaporkan -> Dikerjakan -> Selesai. Saat laporan yang terkait aset selesai,
 * kondisi aset otomatis dicatat "Baik" di Pemantauan Aset.
 */
class GaPemeliharaanController extends Controller
{
    private const MODULE = 'ga-pemeliharaan';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $f = $this->filter($request);
        $awalBulan = now()->startOfMonth()->toDateString();

        return Inertia::render('GA/Pemeliharaan/Index', [
            'data' => $this->query($f)->with(['area:id,nama_area', 'aset:id,nama_aset'])
                ->orderByRaw("FIELD(status, 'Dilaporkan', 'Dikerjakan', 'Selesai')")
                ->orderByRaw("FIELD(prioritas, 'Tinggi', 'Sedang', 'Rendah')")
                ->orderByDesc('tanggal_lapor')->orderByDesc('id')
                ->paginate(20)->withQueryString()
                ->through(fn (GaPemeliharaanFasilitas $p) => $this->baris($p)),
            'filter' => $f,
            'ringkasan' => [
                'dilaporkan' => GaPemeliharaanFasilitas::query()->where('status', GaOption::DILAPORKAN)->count(),
                'dikerjakan' => GaPemeliharaanFasilitas::query()->where('status', GaOption::DIKERJAKAN)->count(),
                'mendesak' => GaPemeliharaanFasilitas::query()->where('status', '!=', GaOption::SELESAI)->where('prioritas', 'Tinggi')->count(),
                'selesai_bulan_ini' => GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI)->where('tanggal_selesai', '>=', $awalBulan)->count(),
                'biaya_bulan_ini' => (float) GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI)->where('tanggal_selesai', '>=', $awalBulan)->sum('biaya'),
            ],
            'opsi' => [
                'area' => GaArea::query()->where('status', GaOption::AKTIF)->orderBy('nama_area')->get()->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_area])->values(),
                'semua_area' => GaArea::query()->orderBy('nama_area')->get()->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_area])->values(),
                'aset' => GaAset::query()->where(fn ($q) => $q->where('status', 'Aktif')->orWhereNull('status'))->orderBy('nama_aset')->get(['id', 'nama_aset', 'area_id'])
                    ->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_aset, 'area_id' => $a->area_id ? (string) $a->area_id : ''])->values(),
                'status' => array_map(fn ($s) => ['value' => $s, 'label' => $s], GaOption::statusPemeliharaan()),
                'prioritas' => array_map(fn ($s) => ['value' => $s, 'label' => $s], GaOption::PRIORITAS),
                'warna' => GaOption::warnaPemeliharaan(),
                'warna_prioritas' => GaOption::warnaPrioritas(),
                'hari_ini' => now()->toDateString(),
                'pelapor' => $this->pelapor($request),
            ],
            // Dari Pemantauan Aset: buka form laporan dengan aset ini terisi.
            'lapor_aset' => $request->integer('lapor') ?: null,
        ]);
    }

    public function simpan(Request $request, ?GaPemeliharaanFasilitas $laporan = null): RedirectResponse
    {
        $data = $request->validate([
            'area_id' => ['required', 'integer', Rule::exists('ga_master_area', 'id')],
            'aset_id' => ['nullable', 'integer', Rule::exists('ga_master_aset', 'id')],
            'tanggal_lapor' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'prioritas' => ['required', Rule::in(GaOption::PRIORITAS)],
        ], [
            'tanggal_lapor.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'deskripsi.required' => __('Jelaskan kerusakannya.'),
            'prioritas.in' => __('Pilih prioritas dari daftar.'),
        ], ['area_id' => 'area', 'aset_id' => 'aset', 'tanggal_lapor' => 'tanggal lapor']);
        $data['aset_id'] = ($data['aset_id'] ?? null) ?: null;

        if ($laporan) {
            $laporan->update($data);
            $this->logger->log('updated', "Ubah laporan pemeliharaan #{$laporan->id}", self::MODULE, $laporan);

            return back()->with('success', __('Laporan diperbarui.'));
        }

        // Pelapor otomatis dari akun yang login: nama lengkap + divisi. Saat diubah, pelapor awal tetap.
        $laporan = GaPemeliharaanFasilitas::create([...$data, 'pelapor' => $this->pelapor($request), 'status' => GaOption::DILAPORKAN, 'dicatat_oleh' => $request->user()->name]);
        $laporan->load('area');
        $this->logger->log('created', "Laporan kerusakan {$laporan->area?->nama_area}: ".mb_strimwidth($laporan->deskripsi, 0, 80, '…'), self::MODULE, $laporan);

        return back()->with('success', __('Laporan kerusakan :area tercatat.', ['area' => $laporan->area?->nama_area]));
    }

    /** Mulai dikerjakan / selesai (+ penanganan & biaya). */
    public function proses(Request $request, GaPemeliharaanFasilitas $laporan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([GaOption::DIKERJAKAN, GaOption::SELESAI])],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'catatan' => [Rule::requiredIf($request->input('status') === GaOption::SELESAI), 'nullable', 'string', 'max:2000'],
            'biaya' => ['nullable', 'numeric', 'min:0'],
        ], [
            'tanggal.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'catatan.required' => __('Tulis apa yang sudah dikerjakan.'),
        ]);

        if ($laporan->status === GaOption::SELESAI) {
            return back()->with('error', __('Laporan ini sudah selesai.'));
        }
        if ($data['tanggal'] < $laporan->tanggal_lapor->toDateString()) {
            return back()->withErrors(['tanggal' => __('Tanggal tidak boleh sebelum tanggal lapor.')]);
        }

        $user = $request->user()->name;

        DB::transaction(function () use ($laporan, $data, $user): void {
            if ($data['status'] === GaOption::DIKERJAKAN) {
                $laporan->update(['status' => GaOption::DIKERJAKAN, 'tanggal_mulai' => $data['tanggal'], 'catatan' => trim((string) ($data['catatan'] ?? '')) ?: $laporan->catatan]);

                return;
            }

            $laporan->update([
                'status' => GaOption::SELESAI,
                'tanggal_mulai' => $laporan->tanggal_mulai ?? $data['tanggal'],
                'tanggal_selesai' => $data['tanggal'],
                'catatan' => trim((string) $data['catatan']),
                'biaya' => $data['biaya'] ?? null,
            ]);

            // Aset yang diperbaiki otomatis tercatat kembali Baik.
            if ($laporan->aset_id) {
                GaPemantauanAset::create([
                    'aset_id' => $laporan->aset_id,
                    'tanggal' => $data['tanggal'],
                    'kondisi' => GaOption::KONDISI_BAIK,
                    'catatan' => "Selesai diperbaiki (laporan pemeliharaan #{$laporan->id}): ".trim((string) $data['catatan']),
                    'dicatat_oleh' => $user,
                ]);
            }
        });

        $this->logger->log('updated', "Laporan pemeliharaan #{$laporan->id} {$data['status']}", self::MODULE, $laporan);

        return back()->with('success', $data['status'] === GaOption::SELESAI
            ? ($laporan->aset_id ? __('Perbaikan selesai. Kondisi aset dicatat kembali Baik.') : __('Perbaikan selesai.'))
            : __('Laporan ditandai sedang dikerjakan.'));
    }

    public function hapus(GaPemeliharaanFasilitas $laporan): RedirectResponse
    {
        if ($laporan->status === GaOption::SELESAI) {
            return back()->with('error', __('Laporan yang sudah selesai tidak bisa dihapus.'));
        }
        $laporan->delete();
        $this->logger->log('deleted', "Hapus laporan pemeliharaan #{$laporan->id}", self::MODULE);

        return back()->with('success', __('Laporan dihapus.'));
    }

    public function ekspor(Request $request): HttpResponse
    {
        $f = $this->filter($request);
        $tgl = fn ($d) => $d?->format('d/m/Y') ?? '-';
        $baris = Excel::kepala('PEMELIHARAAN FASILITAS', 'Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name,
            ['Tgl Lapor', 'Area', 'Aset', 'Kerusakan', 'Prioritas', 'Pelapor', 'Status', 'Tgl Mulai', 'Tgl Selesai', 'Lama (hari)', 'Penanganan', 'Biaya', 'Dicatat Oleh']);

        foreach ($this->query($f)->with(['area:id,nama_area', 'aset:id,nama_aset'])->orderByDesc('tanggal_lapor')->get() as $p) {
            $baris[] = [$tgl($p->tanggal_lapor), Excel::teks($p->area?->nama_area ?? '-'), Excel::teks($p->aset?->nama_aset ?? '-'), Excel::teks($p->deskripsi), Excel::teks($p->prioritas),
                Excel::teks($p->pelapor ?: '-'), Excel::teks($p->status), $tgl($p->tanggal_mulai), $tgl($p->tanggal_selesai),
                $p->tanggal_selesai ? (int) $p->tanggal_lapor->diffInDays($p->tanggal_selesai) : '-', Excel::teks($p->catatan ?: '-'),
                $p->biaya === null ? '-' : (float) $p->biaya, Excel::teks($p->dicatat_oleh ?: '-')];
        }

        $this->logger->log('exported', 'Unduh Excel Pemeliharaan Fasilitas', self::MODULE);

        return Excel::unduh(['Pemeliharaan' => $baris], 'Pemeliharaan-Fasilitas-'.now()->format('Ymd_His').'.xlsx');
    }

    /** "Nama Lengkap (Divisi)" dari akun yang login; tanpa divisi pakai nama role. */
    private function pelapor(Request $request): string
    {
        $user = $request->user()->loadMissing(['division', 'role']);
        $bagian = $user->division?->name ?? $user->role?->name;

        return mb_substr($bagian ? "{$user->name} ({$bagian})" : $user->name, 0, 150);
    }

    private function baris(GaPemeliharaanFasilitas $p): array
    {
        $tgl = fn ($d) => $d?->locale('id')->translatedFormat('d M Y');
        $akhir = $p->tanggal_selesai ?? now()->startOfDay();

        return [
            'id' => $p->id,
            'area_id' => $p->area_id,
            'area' => $p->area?->nama_area,
            'aset_id' => $p->aset_id,
            'aset' => $p->aset?->nama_aset,
            'tanggal_lapor' => $p->tanggal_lapor?->format('Y-m-d'),
            'tanggal_lapor_label' => $tgl($p->tanggal_lapor),
            'deskripsi' => $p->deskripsi,
            'prioritas' => $p->prioritas,
            'pelapor' => $p->pelapor,
            'status' => $p->status,
            'tanggal_mulai' => $tgl($p->tanggal_mulai),
            'tanggal_selesai' => $tgl($p->tanggal_selesai),
            // Lama penanganan (hari): sampai selesai, atau sampai hari ini kalau belum.
            'lama' => $p->tanggal_lapor ? (int) $p->tanggal_lapor->diffInDays($akhir) : null,
            'catatan' => $p->catatan,
            'biaya' => $p->biaya === null ? null : (float) $p->biaya,
            'dicatat_oleh' => $p->dicatat_oleh,
        ];
    }

    private function filter(Request $request): array
    {
        $tgl = fn (string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v = $request->string($k)->value()) ? $v : '';
        $status = $request->string('status')->value();

        return [
            'cari' => $request->string('cari')->trim()->value(),
            'area' => $request->integer('area') ? (string) $request->integer('area') : '',
            // "terbuka" = belum selesai (bawaan kosong = semua).
            'status' => in_array($status, [...GaOption::statusPemeliharaan(), 'terbuka'], true) ? $status : '',
            'prioritas' => in_array($p = $request->string('prioritas')->value(), GaOption::PRIORITAS, true) ? $p : '',
            'dari' => $tgl('dari'),
            'hingga' => $tgl('hingga'),
        ];
    }

    private function query(array $f): Builder
    {
        return GaPemeliharaanFasilitas::query()
            ->when($f['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->where('deskripsi', 'like', "%{$v}%")->orWhere('pelapor', 'like', "%{$v}%")->orWhere('catatan', 'like', "%{$v}%")
                ->orWhereHas('aset', fn ($a) => $a->where('nama_aset', 'like', "%{$v}%"))))
            ->when($f['area'], fn ($q, $v) => $q->where('area_id', (int) $v))
            ->when($f['status'] === 'terbuka', fn ($q) => $q->where('status', '!=', GaOption::SELESAI))
            ->when($f['status'] && $f['status'] !== 'terbuka', fn ($q) => $q->where('status', $f['status']))
            ->when($f['prioritas'], fn ($q, $v) => $q->where('prioritas', $v))
            ->when($f['dari'], fn ($q, $v) => $q->where('tanggal_lapor', '>=', $v))
            ->when($f['hingga'], fn ($q, $v) => $q->where('tanggal_lapor', '<=', $v));
    }
}
