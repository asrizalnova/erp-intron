<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\GaBarangInventaris;
use App\Models\GaMasterPilihan;
use App\Models\GaMutasiStok;
use App\Models\GaPengajuanInventaris;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use App\Support\Excel;
use App\Support\GaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Inventaris & Pengadaan GA dalam satu halaman bertab:
 *  - Stok Barang: daftar barang, stok, batas minimum, catat barang masuk/keluar.
 *  - Pengajuan: Diajukan -> Disetujui/Ditolak (hak "approve") -> Dibeli -> Diterima.
 *    Saat Diterima stok otomatis bertambah (barang baru otomatis masuk daftar).
 *  - Riwayat Stok: semua mutasi keluar-masuk.
 */
class GaInventarisController extends Controller
{
    private const MODULE = 'ga-inventaris';

    private const TAB = ['stok', 'pengajuan', 'riwayat'];

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PermissionService $permissions,
    ) {}

    public function index(Request $request): Response
    {
        $f = $this->filter($request);

        return Inertia::render('GA/Inventaris/Index', [
            'tab' => $f['tab'],
            'filter' => $f,
            'barang' => $f['tab'] === 'stok' ? $this->queryBarang($f)->orderByRaw("status = 'Aktif' DESC")->orderBy('nama_barang')->paginate(20)->withQueryString()
                ->through(fn (GaBarangInventaris $b) => $this->barangArray($b)) : null,
            'pengajuan' => $f['tab'] === 'pengajuan' ? $this->queryPengajuan($f)->with('barang:id,nama_barang,satuan')
                ->orderByRaw("FIELD(status, 'Diajukan', 'Disetujui', 'Dibeli', 'Diterima', 'Ditolak')")->orderByDesc('created_at')
                ->paginate(20)->withQueryString()->through(fn (GaPengajuanInventaris $p) => $this->pengajuanArray($p)) : null,
            'riwayat' => $f['tab'] === 'riwayat' ? $this->queryMutasi($f)->with('barang:id,nama_barang,satuan')
                ->orderByDesc('tanggal')->orderByDesc('id')->paginate(25)->withQueryString()
                ->through(fn (GaMutasiStok $m) => [
                    'id' => $m->id,
                    'tanggal' => $m->tanggal?->locale('id')->translatedFormat('d M Y'),
                    'barang' => $m->barang?->nama_barang,
                    'satuan' => $m->barang?->satuan,
                    'jenis' => $m->jenis,
                    'jumlah' => $m->jumlah,
                    'stok_sesudah' => $m->stok_sesudah,
                    'keterangan' => $m->keterangan,
                    'dicatat_oleh' => $m->dicatat_oleh,
                ]) : null,
            'ringkasan' => [
                'barang' => GaBarangInventaris::query()->where('status', GaOption::AKTIF)->count(),
                'menipis' => GaBarangInventaris::query()->where('status', GaOption::AKTIF)->where('stok_minimum', '>', 0)->whereColumn('stok_saat_ini', '<=', 'stok_minimum')->count(),
                'menunggu' => GaPengajuanInventaris::query()->where('status', GaOption::DIAJUKAN)->count(),
                'proses' => GaPengajuanInventaris::query()->whereIn('status', [GaOption::DISETUJUI, GaOption::DIBELI])->count(),
            ],
            'opsi' => [
                // Data sumber dari GA › Master Data.
                'kategori' => GaMasterPilihan::opsi('kategori'),
                'satuan' => GaMasterPilihan::opsi('satuan'),
                'lokasi' => GaMasterPilihan::opsi('lokasi'),
                'status_pengajuan' => array_map(fn ($s) => ['value' => $s, 'label' => $s], GaOption::statusPengajuan()),
                'warna' => GaOption::warnaPengajuan(),
                'barang' => GaBarangInventaris::query()->where('status', GaOption::AKTIF)->orderBy('nama_barang')->get(['id', 'nama_barang', 'satuan', 'stok_saat_ini'])
                    ->map(fn ($b) => ['value' => (string) $b->id, 'label' => $b->nama_barang, 'satuan' => $b->satuan, 'stok' => $b->stok_saat_ini])->all(),
                'hari_ini' => now()->toDateString(),
                'boleh_setujui' => $this->permissions->allows($request->user(), self::MODULE, 'approve'),
            ],
        ]);
    }

    // ----- Stok barang --------------------------------------------------

    public function simpanBarang(Request $request, ?GaBarangInventaris $barang = null): RedirectResponse
    {
        $data = $request->validate([
            'nama_barang' => ['required', 'string', 'max:150'],
            'kode_barang' => ['nullable', 'string', 'max:100', Rule::unique('ga_master_barang_inventaris', 'kode_barang')->ignore($barang?->id)],
            // Pilihan dari Master Data GA; nilai lama barang ini tetap diterima walau pilihannya sudah dinonaktifkan.
            'kategori' => ['nullable', Rule::in([...GaMasterPilihan::namaAktif('kategori'), $barang?->kategori])],
            'satuan' => ['required', Rule::in([...GaMasterPilihan::namaAktif('satuan'), $barang?->satuan])],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
            'lokasi' => ['nullable', Rule::in([...GaMasterPilihan::namaAktif('lokasi'), $barang?->lokasi])],
            // Stok awal hanya saat menambah barang; sesudahnya lewat barang masuk/keluar.
            'stok_awal' => [$barang ? 'prohibited' : 'nullable', 'integer', 'min:0'],
        ], [
            'kode_barang.unique' => __('Kode barang sudah dipakai barang lain.'),
            'kategori.in' => __('Pilih kategori dari daftar.'),
            'satuan.in' => __('Pilih satuan dari daftar.'),
            'lokasi.in' => __('Pilih lokasi dari daftar.'),
        ], ['nama_barang' => 'nama barang', 'kode_barang' => 'kode barang', 'stok_minimum' => 'stok minimum', 'stok_awal' => 'stok awal']);

        $isi = [
            'nama_barang' => trim($data['nama_barang']),
            'kode_barang' => trim((string) ($data['kode_barang'] ?? '')) ?: null,
            'kategori' => trim((string) ($data['kategori'] ?? '')) ?: null,
            'satuan' => trim($data['satuan']),
            'stok_minimum' => (int) ($data['stok_minimum'] ?? 0),
            'lokasi' => trim((string) ($data['lokasi'] ?? '')) ?: null,
        ];

        if ($barang) {
            $barang->update($isi);
            $this->logger->log('updated', "Ubah barang inventaris {$barang->nama_barang}", self::MODULE, $barang);

            return back()->with('success', __(':nama diperbarui.', ['nama' => $barang->nama_barang]));
        }

        $barang = DB::transaction(function () use ($isi, $data, $request): GaBarangInventaris {
            $barang = GaBarangInventaris::create([...$isi, 'stok_saat_ini' => 0, 'status' => GaOption::AKTIF]);
            if (($awal = (int) ($data['stok_awal'] ?? 0)) > 0) {
                $this->mutasi($barang, GaOption::MASUK, $awal, now()->toDateString(), 'Stok awal', $request->user()->name);
            }

            return $barang;
        });

        $this->logger->log('created', "Tambah barang inventaris {$barang->nama_barang}", self::MODULE, $barang);

        return back()->with('success', __(':nama ditambahkan.', ['nama' => $barang->nama_barang]));
    }

    public function statusBarang(GaBarangInventaris $barang): RedirectResponse
    {
        $barang->update(['status' => $barang->status === GaOption::AKTIF ? GaOption::NONAKTIF : GaOption::AKTIF]);
        $this->logger->log('updated', "Barang {$barang->nama_barang} jadi {$barang->status}", self::MODULE, $barang);

        return back()->with('success', __(':nama sekarang :status.', ['nama' => $barang->nama_barang, 'status' => __($barang->status)]));
    }

    public function hapusBarang(GaBarangInventaris $barang): RedirectResponse
    {
        if ($barang->mutasi()->exists() || $barang->ga_pengajuan_inventaris()->exists()) {
            return back()->with('error', __(':nama sudah punya riwayat stok/pengajuan. Nonaktifkan saja supaya riwayatnya tetap ada.', ['nama' => $barang->nama_barang]));
        }

        $nama = $barang->nama_barang;
        $barang->delete();
        $this->logger->log('deleted', "Hapus barang inventaris {$nama}", self::MODULE);

        return back()->with('success', __(':nama dihapus.', ['nama' => $nama]));
    }

    /** Catat barang masuk / keluar. */
    public function simpanMutasi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barang_id' => ['required', 'integer', Rule::exists('ga_master_barang_inventaris', 'id')],
            'jenis' => ['required', Rule::in([GaOption::MASUK, GaOption::KELUAR])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
        ], ['barang_id' => 'barang']);

        $barang = DB::transaction(function () use ($data, $request): GaBarangInventaris {
            $barang = GaBarangInventaris::query()->lockForUpdate()->findOrFail($data['barang_id']);
            if ($data['jenis'] === GaOption::KELUAR && $data['jumlah'] > $barang->stok_saat_ini) {
                throw ValidationException::withMessages(['jumlah' => __('Stok :nama tinggal :stok :satuan.', ['nama' => $barang->nama_barang, 'stok' => $barang->stok_saat_ini, 'satuan' => $barang->satuan])]);
            }
            $this->mutasi($barang, $data['jenis'], (int) $data['jumlah'], $data['tanggal'], trim((string) ($data['keterangan'] ?? '')) ?: null, $request->user()->name);

            return $barang;
        });

        $this->logger->log('updated', "Barang {$data['jenis']}: {$barang->nama_barang} {$data['jumlah']} {$barang->satuan}", self::MODULE, $barang);

        return back()->with('success', __(':jenis :jumlah :satuan :nama tercatat. Stok sekarang :stok.', [
            'jenis' => $data['jenis'] === GaOption::MASUK ? __('Barang masuk') : __('Barang keluar'), 'jumlah' => $data['jumlah'], 'satuan' => $barang->satuan, 'nama' => $barang->nama_barang, 'stok' => $barang->stok_saat_ini,
        ]));
    }

    // ----- Pengajuan pembelian -----------------------------------------

    public function simpanPengajuan(Request $request, ?GaPengajuanInventaris $pengajuan = null): RedirectResponse
    {
        if ($pengajuan && $pengajuan->status !== GaOption::DIAJUKAN) {
            return back()->with('error', __('Pengajuan yang sudah diproses tidak bisa diubah.'));
        }

        $data = $request->validate([
            'barang_id' => ['nullable', 'integer', Rule::exists('ga_master_barang_inventaris', 'id')],
            'nama_barang' => ['required_without:barang_id', 'nullable', 'string', 'max:150'],
            'satuan' => ['required_without:barang_id', 'nullable', Rule::in([...GaMasterPilihan::namaAktif('satuan'), $pengajuan?->satuan])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'estimasi_harga' => ['nullable', 'numeric', 'min:0'],
            'peminta' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_barang.required_without' => __('Pilih barang dari daftar atau tulis nama barang baru.'),
            'satuan.required_without' => __('Satuan barang baru wajib diisi.'),
            'satuan.in' => __('Pilih satuan dari daftar.'),
        ], ['estimasi_harga' => 'estimasi harga']);

        $barang = ! empty($data['barang_id']) ? GaBarangInventaris::query()->find($data['barang_id']) : null;
        $isi = [
            'barang_id' => $barang?->id,
            'nama_barang' => $barang?->nama_barang ?? trim((string) $data['nama_barang']),
            'satuan' => $barang?->satuan ?? trim((string) $data['satuan']),
            'jumlah' => (int) $data['jumlah'],
            'estimasi_harga' => $data['estimasi_harga'] ?? null,
            'peminta' => trim((string) ($data['peminta'] ?? '')) ?: null,
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
        ];

        if ($pengajuan) {
            $pengajuan->update($isi);
            $this->logger->log('updated', "Ubah pengajuan {$pengajuan->nama_barang}", self::MODULE, $pengajuan);

            return back()->with('success', __('Pengajuan :nama diperbarui.', ['nama' => $pengajuan->nama_barang]));
        }

        $pengajuan = GaPengajuanInventaris::create([...$isi, 'status' => GaOption::DIAJUKAN, 'dicatat_oleh' => $request->user()->name]);
        $this->logger->log('created', "Pengajuan pembelian {$pengajuan->nama_barang} {$pengajuan->jumlah} {$pengajuan->satuan}", self::MODULE, $pengajuan);

        return back()->with('success', __('Pengajuan :nama tercatat, menunggu persetujuan.', ['nama' => $pengajuan->nama_barang]));
    }

    public function hapusPengajuan(GaPengajuanInventaris $pengajuan): RedirectResponse
    {
        if (! in_array($pengajuan->status, [GaOption::DIAJUKAN, GaOption::DITOLAK], true)) {
            return back()->with('error', __('Pengajuan yang sudah disetujui tidak bisa dihapus.'));
        }

        $nama = $pengajuan->nama_barang;
        $pengajuan->delete();
        $this->logger->log('deleted', "Hapus pengajuan {$nama}", self::MODULE);

        return back()->with('success', __('Pengajuan :nama dihapus.', ['nama' => $nama]));
    }

    /** Setujui / tolak (butuh hak approve). */
    public function putuskan(Request $request, GaPengajuanInventaris $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in([GaOption::DISETUJUI, GaOption::DITOLAK])],
            'catatan' => [Rule::requiredIf($request->input('keputusan') === GaOption::DITOLAK), 'nullable', 'string', 'max:1000'],
        ], ['catatan.required' => __('Tulis alasan penolakan.')]);

        if ($pengajuan->status !== GaOption::DIAJUKAN) {
            return back()->with('error', __('Pengajuan ini sudah diproses.'));
        }

        $pengajuan->update([
            'status' => $data['keputusan'],
            'catatan_status' => trim((string) ($data['catatan'] ?? '')) ?: null,
            'tanggal_disetujui' => now()->toDateString(),
            'disetujui_oleh' => $request->user()->name,
        ]);
        $this->logger->log($data['keputusan'] === GaOption::DISETUJUI ? 'approved' : 'rejected', "Pengajuan {$pengajuan->nama_barang} {$data['keputusan']}", self::MODULE, $pengajuan);

        return back()->with('success', __('Pengajuan :nama :status.', ['nama' => $pengajuan->nama_barang, 'status' => mb_strtolower(__($data['keputusan']))]));
    }

    /** Tandai sudah dibeli, lalu diterima (stok bertambah). */
    public function lanjutkan(Request $request, GaPengajuanInventaris $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], ['tanggal.before_or_equal' => __('Tanggal tidak boleh di masa depan.')]);

        $user = $request->user()->name;

        if ($pengajuan->status === GaOption::DISETUJUI) {
            $pengajuan->update(['status' => GaOption::DIBELI, 'tanggal_dibeli' => $data['tanggal']]);
            $this->logger->log('updated', "Pengajuan {$pengajuan->nama_barang} dibeli", self::MODULE, $pengajuan);

            return back()->with('success', __(':nama ditandai sudah dibeli.', ['nama' => $pengajuan->nama_barang]));
        }

        if ($pengajuan->status !== GaOption::DIBELI) {
            return back()->with('error', __('Pengajuan ini belum disetujui atau sudah selesai.'));
        }

        $barang = DB::transaction(function () use ($pengajuan, $data, $user): GaBarangInventaris {
            // Barang baru (belum ada di daftar) otomatis ditambahkan.
            $barang = $pengajuan->barang_id
                ? GaBarangInventaris::query()->lockForUpdate()->findOrFail($pengajuan->barang_id)
                : GaBarangInventaris::query()->whereRaw('LOWER(nama_barang) = ?', [mb_strtolower($pengajuan->nama_barang)])->lockForUpdate()->first()
                    ?? GaBarangInventaris::create(['nama_barang' => $pengajuan->nama_barang, 'satuan' => $pengajuan->satuan ?: 'pcs', 'stok_saat_ini' => 0, 'status' => GaOption::AKTIF]);

            $this->mutasi($barang, GaOption::MASUK, $pengajuan->jumlah, $data['tanggal'], "Pengadaan #{$pengajuan->id}", $user, $pengajuan->id);
            $pengajuan->update(['status' => GaOption::DITERIMA, 'tanggal_diterima' => $data['tanggal'], 'barang_id' => $barang->id]);

            return $barang;
        });

        $this->logger->log('updated', "Pengajuan {$pengajuan->nama_barang} diterima, stok +{$pengajuan->jumlah}", self::MODULE, $pengajuan);

        return back()->with('success', __(':nama diterima. Stok sekarang :stok :satuan.', ['nama' => $barang->nama_barang, 'stok' => $barang->stok_saat_ini, 'satuan' => $barang->satuan]));
    }

    // ----- Ekspor -------------------------------------------------------

    public function ekspor(Request $request): HttpResponse
    {
        $ket = 'Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name;
        $tgl = fn ($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '-';

        $stok = Excel::kepala('STOK BARANG INVENTARIS', $ket, ['Kode', 'Nama Barang', 'Kategori', 'Lokasi', 'Stok', 'Satuan', 'Minimum', 'Keterangan', 'Status']);
        foreach (GaBarangInventaris::query()->orderBy('nama_barang')->get() as $b) {
            $stok[] = [Excel::teks($b->kode_barang ?: '-'), Excel::teks($b->nama_barang), Excel::teks($b->kategori ?: '-'), Excel::teks($b->lokasi ?: '-'),
                $b->stok_saat_ini, Excel::teks($b->satuan), $b->stok_minimum, Excel::teks($b->stokMenipis() ? 'Stok menipis' : '-'), Excel::teks($b->status)];
        }

        $pengajuan = Excel::kepala('PENGAJUAN PEMBELIAN', $ket, ['Tanggal Pengajuan', 'Barang', 'Jumlah', 'Satuan', 'Estimasi Harga', 'Peminta', 'Keterangan', 'Status', 'Catatan', 'Diputuskan Oleh', 'Tgl Dibeli', 'Tgl Diterima', 'Dicatat Oleh']);
        foreach (GaPengajuanInventaris::query()->orderByDesc('created_at')->get() as $p) {
            $pengajuan[] = [$tgl($p->created_at), Excel::teks($p->nama_barang), $p->jumlah, Excel::teks($p->satuan ?: '-'), $p->estimasi_harga === null ? '-' : (float) $p->estimasi_harga,
                Excel::teks($p->peminta ?: '-'), Excel::teks($p->keterangan ?: '-'), Excel::teks($p->status), Excel::teks($p->catatan_status ?: '-'), Excel::teks($p->disetujui_oleh ?: '-'),
                $tgl($p->tanggal_dibeli), $tgl($p->tanggal_diterima), Excel::teks($p->dicatat_oleh ?: '-')];
        }

        $riwayat = Excel::kepala('RIWAYAT STOK', $ket, ['Tanggal', 'Barang', 'Jenis', 'Jumlah', 'Stok Sesudah', 'Keterangan', 'Dicatat Oleh']);
        foreach (GaMutasiStok::query()->with('barang:id,nama_barang')->orderByDesc('tanggal')->orderByDesc('id')->get() as $m) {
            $riwayat[] = [$tgl($m->tanggal), Excel::teks($m->barang?->nama_barang ?? '-'), Excel::teks($m->jenis), $m->jumlah, $m->stok_sesudah, Excel::teks($m->keterangan ?: '-'), Excel::teks($m->dicatat_oleh ?: '-')];
        }

        $this->logger->log('exported', 'Unduh Excel Inventaris & Pengadaan', self::MODULE);

        return Excel::unduh(['Stok Barang' => $stok, 'Pengajuan' => $pengajuan, 'Riwayat Stok' => $riwayat], 'Inventaris-Pengadaan-'.now()->format('Ymd_His').'.xlsx');
    }

    // ----- Bantuan ------------------------------------------------------

    /** Ubah stok + catat riwayatnya. Dipanggil di dalam transaksi. */
    private function mutasi(GaBarangInventaris $barang, string $jenis, int $jumlah, string $tanggal, ?string $keterangan, string $user, ?int $pengajuanId = null): void
    {
        $barang->stok_saat_ini += $jenis === GaOption::MASUK ? $jumlah : -$jumlah;
        $barang->save();

        GaMutasiStok::create([
            'barang_id' => $barang->id,
            'tanggal' => $tanggal,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'stok_sesudah' => $barang->stok_saat_ini,
            'keterangan' => $keterangan,
            'pengajuan_id' => $pengajuanId,
            'dicatat_oleh' => $user,
        ]);
    }

    private function filter(Request $request): array
    {
        $tgl = fn (string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v = $request->string($k)->value()) ? $v : '';

        return [
            'tab' => in_array($t = $request->string('tab')->value(), self::TAB, true) ? $t : 'stok',
            'cari' => $request->string('cari')->trim()->value(),
            'kategori' => $request->string('kategori')->value(),
            'stok' => $request->string('stok')->value() === 'menipis' ? 'menipis' : '',
            'status' => in_array($s = $request->string('status')->value(), GaOption::statusPengajuan(), true) ? $s : '',
            'jenis' => in_array($j = $request->string('jenis')->value(), [GaOption::MASUK, GaOption::KELUAR], true) ? $j : '',
            'dari' => $tgl('dari'),
            'hingga' => $tgl('hingga'),
        ];
    }

    private function queryBarang(array $f): Builder
    {
        return GaBarangInventaris::query()
            ->when($f['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->where('nama_barang', 'like', "%{$v}%")->orWhere('kode_barang', 'like', "%{$v}%")->orWhere('lokasi', 'like', "%{$v}%")))
            ->when($f['kategori'], fn ($q, $v) => $q->where('kategori', $v))
            ->when($f['stok'], fn ($q) => $q->where('status', GaOption::AKTIF)->where('stok_minimum', '>', 0)->whereColumn('stok_saat_ini', '<=', 'stok_minimum'));
    }

    private function queryPengajuan(array $f): Builder
    {
        return GaPengajuanInventaris::query()
            ->when($f['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->where('nama_barang', 'like', "%{$v}%")->orWhere('peminta', 'like', "%{$v}%")->orWhere('keterangan', 'like', "%{$v}%")))
            ->when($f['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($f['dari'], fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['hingga'], fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    private function queryMutasi(array $f): Builder
    {
        return GaMutasiStok::query()
            ->when($f['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->whereHas('barang', fn ($b) => $b->where('nama_barang', 'like', "%{$v}%"))->orWhere('keterangan', 'like', "%{$v}%")))
            ->when($f['jenis'], fn ($q, $v) => $q->where('jenis', $v))
            ->when($f['dari'], fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($f['hingga'], fn ($q, $v) => $q->where('tanggal', '<=', $v));
    }

    private function barangArray(GaBarangInventaris $b): array
    {
        return [
            'id' => $b->id,
            'nama_barang' => $b->nama_barang,
            'kode_barang' => $b->kode_barang,
            'kategori' => $b->kategori,
            'satuan' => $b->satuan,
            'stok_saat_ini' => $b->stok_saat_ini,
            'stok_minimum' => $b->stok_minimum,
            'lokasi' => $b->lokasi,
            'status' => $b->status,
            'aktif' => $b->status === GaOption::AKTIF,
            'menipis' => $b->status === GaOption::AKTIF && $b->stokMenipis(),
        ];
    }

    private function pengajuanArray(GaPengajuanInventaris $p): array
    {
        $tgl = fn ($d) => $d ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y') : null;

        return [
            'id' => $p->id,
            'barang_id' => $p->barang_id,
            'nama_barang' => $p->nama_barang,
            'baru' => ! $p->barang_id,
            'jumlah' => $p->jumlah,
            'satuan' => $p->satuan,
            'estimasi_harga' => $p->estimasi_harga === null ? null : (float) $p->estimasi_harga,
            'peminta' => $p->peminta,
            'keterangan' => $p->keterangan,
            'status' => $p->status,
            'catatan_status' => $p->catatan_status,
            'disetujui_oleh' => $p->disetujui_oleh,
            'diajukan' => $tgl($p->created_at),
            'tanggal_disetujui' => $tgl($p->tanggal_disetujui),
            'tanggal_dibeli' => $tgl($p->tanggal_dibeli),
            'tanggal_diterima' => $tgl($p->tanggal_diterima),
            'dicatat_oleh' => $p->dicatat_oleh,
        ];
    }
}
