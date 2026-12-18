<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\EvaluasiRequest;
use App\Http\Resources\KpiEvaluasiResource;
use App\Models\Karyawan;
use App\Models\KpiEvaluasi;
use App\Models\KpiIndikator;
use App\Models\KpiSkor;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\KpiNotifier;
use App\Services\PenomoranService;
use App\Support\KpiOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Kelola Evaluasi KPI — bagian HR dari KPI.gs.
 *
 * HR membuat periode evaluasi untuk seorang karyawan. Saat dibuat, indikator
 * aktif milik jabatan karyawan itu DISALIN jadi baris skor, lengkap dengan
 * bobot dan targetnya. Salinan ini yang bikin evaluasi lama tidak ikut
 * berubah kalau HR merombak indikator tahun depan.
 */
class EvaluasiController extends Controller
{
    private const MODULE = 'kpi-indikator';

    /** Nomor urut karyawan pertama (urutan tanggal masuk). */
    private const URUT_AWAL = 2;

    /**
     * Pimpinan (departemen ini di Data Karyawan) tidak ikut urutan; nomornya
     * selalu 0001, sebelum karyawan pertama yang mulai dari 0002.
     */
    private const DEPARTEMEN_PIMPINAN = 'Leading all departments';

    private const BULAN = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6,
        'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PenomoranService $penomoran,
        private readonly KpiNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Kpi/Evaluasi/Index', $this->data($request));
    }

    /**
     * Isi halaman Evaluasi KPI. Dipakai juga tab "Daftar Evaluasi" di Resume KPI pimpinan.
     *
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        $periode = $request->string('periode')->value();
        $status = $request->string('status')->value();

        $evaluasi = KpiEvaluasi::query()
            ->tampil()
            ->with(['skor' => fn ($q) => $q->orderBy('id')])
            ->when($periode, fn ($q, $v) => $q->where('periode', $v))
            ->when($status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (KpiEvaluasi $e): array => KpiEvaluasiResource::make($e)->resolve());

        return [
            'evaluasi' => $evaluasi,
            'filters' => ['periode' => $periode, 'status' => $status],
            'opsi' => [
                'karyawan' => $this->daftarKaryawan(),
                'status' => KpiOption::status(),
                'warna' => KpiOption::warnaStatus(),
                'periode_terpakai' => KpiEvaluasi::query()
                    ->distinct()->orderByDesc('periode')->pluck('periode'),
            ],
        ];
    }

    /**
     * Buat satu periode evaluasi untuk satu karyawan.
     *
     * Semua tulisan dibungkus satu transaksi. Evaluasi tanpa baris skor
     * tidak ada gunanya dan akan menggantung di halaman KPI Saya karyawan
     * yang bersangkutan, jadi kalau penyalinan indikator gagal, evaluasinya
     * juga tidak jadi dibuat.
     */
    public function store(EvaluasiRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $karyawan = User::query()->where('username', $data['username'])->firstOrFail();
        $jabatan = $karyawan->jabatan?->nama;

        if (blank($jabatan)) {
            return back()->with('error', __(':name belum punya jabatan. Isi dulu jabatannya di menu Pengguna, karena indikator KPI disusun per jabatan.', ['name' => $karyawan->name]));
        }

        $indikator = KpiIndikator::query()->untukJabatan($jabatan)->aktif()->tersusun()->get();

        if ($indikator->isEmpty()) {
            return back()->with('error', __('Belum ada indikator aktif untuk jabatan :jabatan. Susun dulu indikatornya di halaman Kelola Indikator KPI.', ['jabatan' => $jabatan]));
        }

        $sudahAda = KpiEvaluasi::query()
            ->where('username', $data['username'])
            ->where('periode', $data['periode'])
            ->exists();

        if ($sudahAda) {
            return back()->with('error', __(':name sudah punya evaluasi untuk periode :periode.', ['name' => $karyawan->name, 'periode' => $data['periode']]));
        }

        try {
            $nomorDokumen = $this->nomorDokumen($karyawan, $data['periode']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $evaluasi = DB::transaction(function () use ($data, $karyawan, $jabatan, $indikator, $request, $nomorDokumen): KpiEvaluasi {
            $evaluasi = KpiEvaluasi::create([
                'username' => $karyawan->username,

                // Nama, jabatan, dan atasan disalin sebagai snapshot. Lihat
                // doc comment di model KpiEvaluasi untuk alasannya.
                'nama_karyawan' => $karyawan->name,
                'jabatan' => $jabatan,
                'atasan_username' => $data['atasan_username'],

                'periode' => $data['periode'],
                'nomor_dokumen' => $nomorDokumen,
                'status' => KpiOption::MENUNGGU_MANDIRI,
                'batas_mandiri' => $data['batas_mandiri'],
                'dibuat_oleh' => $request->user()->username,
            ]);

            foreach ($indikator as $item) {
                KpiSkor::create([
                    'kpi_evaluasi_id' => $evaluasi->id,
                    'kpi_indikator_id' => $item->id,

                    // Disalin, bukan dibaca lewat relasi saat ditampilkan.
                    'jenis' => $item->jenis,
                    'area_fokus' => $item->area_fokus,
                    'kpi_target' => $item->kpi_target,
                    'bobot' => $item->bobot,
                ]);
            }

            return $evaluasi;
        });

        // Email ke staf: saatnya mengisi Evaluasi Mandiri, beserta tenggatnya.
        $this->notifier->evaluasiDibuat($evaluasi);

        $this->logger->log(
            'created',
            "Membuat evaluasi KPI {$karyawan->name} periode {$data['periode']} ({$indikator->count()} indikator)",
            self::MODULE,
            $evaluasi,
        );

        return back()->with('success', __('Evaluasi KPI :name dibuat dengan :count indikator.', ['name' => $karyawan->name, 'count' => $indikator->count()]));
    }

    /**
     * Ubah atau perpanjang batas waktu Evaluasi Mandiri. Hanya selama
     * evaluasi masih di tahap Mandiri; dipakai juga untuk membuka kembali
     * evaluasi yang terkunci karena terlambat.
     */
    public function ubahBatasMandiri(Request $request, KpiEvaluasi $evaluasi): RedirectResponse
    {
        if ($evaluasi->status !== KpiOption::MENUNGGU_MANDIRI) {
            return back()->with('error', __('Evaluasi Mandiri sudah disubmit, batas waktunya tidak bisa diubah lagi.'));
        }

        $data = $request->validate(
            ['batas_mandiri' => ['required', 'date', 'after:now']],
            ['batas_mandiri.after' => __('Batas waktu Evaluasi Mandiri harus di waktu yang akan datang.')],
            ['batas_mandiri' => __('batas waktu Evaluasi Mandiri')],
        );

        $evaluasi->update(['batas_mandiri' => $data['batas_mandiri']]);

        $batas = $evaluasi->batas_mandiri->translatedFormat('d M Y H:i');

        $this->logger->log('updated', "Mengubah batas Evaluasi Mandiri {$evaluasi->nama_karyawan} periode {$evaluasi->periode} menjadi {$batas}", self::MODULE, $evaluasi);

        return back()->with('success', __('Batas Evaluasi Mandiri :nama diubah menjadi :batas.', ['nama' => $evaluasi->nama_karyawan, 'batas' => $batas]));
    }

    /**
     * Hapus evaluasi.
     *
     * Hanya yang belum tersentuh penilaian. Evaluasi yang sudah lewat tahap
     * Mandiri berisi penilaian orang, dan menghapusnya menghilangkan jejak
     * yang mungkin masih dipakai untuk pembahasan.
     */
    public function destroy(KpiEvaluasi $evaluasi): RedirectResponse
    {
        if ($evaluasi->status !== KpiOption::MENUNGGU_MANDIRI) {
            return back()->with('error', __('Evaluasi yang sudah mulai dinilai tidak bisa dihapus.'));
        }

        $nama = $evaluasi->nama_karyawan;
        $periode = $evaluasi->periode;

        // Baris skor ikut terhapus lewat cascade di foreign key.
        $evaluasi->delete();

        $this->logger->log('deleted', "Menghapus evaluasi KPI {$nama} periode {$periode}", self::MODULE, $evaluasi);

        return back()->with('success', __('Evaluasi :nama periode :periode dihapus.', ['nama' => $nama, 'periode' => $periode]));
    }

    /**
     * KPI-{kode jabatan}-{inisial nama}/{MM}/{YY}/{urut karyawan}
     * Contoh: KPI-HR-AH/11/26/0002
     *
     * Bulan & tahun diambil dari periode, bukan tanggal hari ini. Nomor urut
     * = urutan karyawan di Data Karyawan menurut Tanggal Masuk, mulai 0002;
     * karyawan dengan tanggal masuk sama diurutkan menurut ID Karyawan.
     *
     * @throws RuntimeException kalau periode atau data karyawannya belum lengkap.
     */
    private function nomorDokumen(User $karyawan, string $periode): string
    {
        $teks = mb_strtolower($periode);
        $bulan = null;

        foreach (self::BULAN as $nama => $angka) {
            if (str_contains($teks, $nama)) {
                $bulan = $angka;
                break;
            }
        }

        if ($bulan === null || ! preg_match('/\b(\d{4})\b/', $teks, $m)) {
            throw new RuntimeException(__('Periode harus berisi nama bulan dan tahun, misalnya November 2026.'));
        }

        $tahun = substr($m[1], 2);

        // Akun login dan Data Karyawan tidak punya relasi, jadi dicocokkan lewat nama lengkap.
        $nama = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $karyawan->name)));

        $urutan = Karyawan::query()
            ->orderByRaw('tanggal_masuk IS NULL')
            ->orderBy('tanggal_masuk')
            ->orderBy('nomor_induk')
            ->orderBy('id')
            ->get(['id', 'nomor_induk', 'nama_depan', 'nama_belakang', 'tanggal_masuk', 'departemen']);

        $pimpinan = fn (Karyawan $k): bool => mb_strtolower(trim((string) $k->departemen)) === mb_strtolower(self::DEPARTEMEN_PIMPINAN);

        $posisi = $urutan->search(fn (Karyawan $k): bool => mb_strtolower(trim(preg_replace('/\s+/', ' ', $k->nama_depan.' '.$k->nama_belakang))) === $nama);

        if ($posisi === false) {
            throw new RuntimeException(__(':name tidak ditemukan di Data Karyawan (dicocokkan lewat nama lengkap). Samakan namanya dulu supaya nomor dokumen bisa dibuat.', ['name' => $karyawan->name]));
        }

        $dataKaryawan = $urutan[$posisi];

        if ($pimpinan($dataKaryawan)) {
            $nomorUrut = 1;
        } elseif ($dataKaryawan->tanggal_masuk === null) {
            throw new RuntimeException(__('Tanggal Masuk :name di Data Karyawan masih kosong. Isi dulu, karena nomor urut dokumen KPI disusun dari tanggal masuk.', ['name' => $karyawan->name]));
        } else {
            $nomorUrut = $urutan->reject($pimpinan)->values()->search(fn (Karyawan $k): bool => $k->id === $dataKaryawan->id) + self::URUT_AWAL;
        }

        // Inisial setiap kata nama: "Anang Hermansyah" -> AH.
        $inisial = collect(preg_split('/[^A-Z]+/', mb_strtoupper((string) $karyawan->name), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $kata): string => $kata[0])
            ->implode('');

        return sprintf(
            'KPI-%s-%s/%02d/%s/%04d',
            $this->penomoran->kodeJabatan($karyawan->loadMissing(['jabatan', 'division'])),
            $inisial ?: 'X',
            $bulan,
            $tahun,
            $nomorUrut,
        );
    }

    /**
     * Karyawan yang bisa dibuatkan evaluasi, lengkap dengan atasan bawaannya.
     *
     * @return array<int, array<string, mixed>>
     */
    private function daftarKaryawan(): array
    {
        return User::query()
            ->with(['jabatan:id,nama', 'atasan:id,username,name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => [
                'username' => $u->username,
                'nama' => $u->name,
                'jabatan' => $u->jabatan?->nama,
                'atasan_username' => $u->atasan?->username,
                'atasan_nama' => $u->atasan?->name,
                // KPI-nya disembunyikan Superadmin: tidak bisa dinilai, tapi tetap
                // boleh dipilih sebagai atasan penilai.
                'tanpa_kpi' => (bool) $u->tanpa_kpi,
            ])
            ->all();
    }
}