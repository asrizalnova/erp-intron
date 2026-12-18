<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\SkorRequest;
use App\Http\Resources\KpiEvaluasiResource;
use App\Models\KpiEvaluasi;
use App\Models\KpiIndikator;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\KpiNotifier;
use App\Support\KpiOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * KPI Saya — pengganti getKpiSaya di KPI.gs.
 *
 * Halaman ini milik SEMUA user, termasuk HR dan Superadmin. Isinya tiga
 * bagian, dan ketiganya muncul di halaman yang sama karena satu orang bisa
 * berperan di lebih dari satu:
 *
 *   1. Evaluasi saya sendiri      -> semua orang punya
 *   2. Menunggu penilaian saya    -> kalau saya atasan seseorang
 *   3. Menunggu penilaian pimpinan-> hanya Superadmin
 *
 * Jadi HR tetap punya KPI Saya sendiri, terpisah dari kewenangannya
 * mengelola indikator dan membuat evaluasi di halaman Kelola KPI.
 */
class KpiSayaController extends Controller
{
    private const MODULE = 'kpi-saya';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly KpiNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Kpi/Saya/Index', $this->data($request));
    }

    /**
     * Isi halaman KPI Saya. Dipakai juga tab "Penilaian" di Resume KPI pimpinan.
     *
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        $user = $request->user();
        $username = $user->username;

        $muat = fn ($query) => $query
            ->with(['skor' => fn ($q) => $q->orderBy('id')])
            ->orderByDesc('id')
            ->get()
            ->map(fn (KpiEvaluasi $e): array => KpiEvaluasiResource::make($e)->resolve());

        return [
            'evaluasiSaya' => $muat(KpiEvaluasi::query()->milik($username)),
            'perluDinilaiAtasan' => $muat(KpiEvaluasi::query()->tampil()->menungguAtasan($username)),

            // Tahap pimpinan tidak punya kolom penunjuk siapa orangnya:
            // wewenangnya melekat pada Superadmin dan role yang diberi aksi
            // "approve" di menu KPI Saya (mis. Direktur).
            'perluDinilaiPimpinan' => $user->bolehNilaiPimpinanKpi()
                ? $muat(KpiEvaluasi::query()->tampil()->menungguPimpinan())
                : [],

            'timSaya' => $this->timSaya($user),

            'opsi' => [
                'skor_min' => KpiOption::SKOR_MIN,
                'skor_maks' => KpiOption::SKOR_MAKS,
                'status' => KpiOption::status(),
                'warna' => KpiOption::warnaStatus(),
                'rubrik' => KpiOption::rubrik(),
                'bobot_teknis' => KpiOption::BOBOT_TEKNIS_TOTAL,
                'bobot_personaliti' => KpiOption::BOBOT_PERSONALITI_TOTAL,
            ],
        ];
    }

    /**
     * Bawahan langsung user beserta posisi KPI terakhirnya.
     *
     * Atasan hanya bisa menilai kalau HR sudah membuat evaluasi dan
     * karyawannya sudah mengisi tahap Mandiri. Daftar ini menjelaskan
     * kenapa seorang bawahan belum bisa dinilai, supaya atasan tahu harus
     * menghubungi siapa (HR, Admin, atau karyawannya sendiri).
     *
     * @return array<int, array<string, mixed>>
     */
    private function timSaya(User $user): array
    {
        $bawahan = User::query()
            ->with('jabatan:id,nama')
            ->where('atasan_id', $user->id)
            ->where('is_active', true)
            ->where('tanpa_kpi', false)
            ->orderBy('name')
            ->get();

        if ($bawahan->isEmpty()) {
            return [];
        }

        $indikatorPerJabatan = KpiIndikator::query()->aktif()
            ->selectRaw('jabatan, COUNT(*) AS jumlah')
            ->groupBy('jabatan')
            ->pluck('jumlah', 'jabatan');

        // Diurutkan naik lalu di-keyBy: evaluasi terbaru menimpa yang lama.
        $evaluasiTerakhir = KpiEvaluasi::query()
            ->whereIn('username', $bawahan->pluck('username'))
            ->orderBy('id')
            ->get()
            ->keyBy(fn (KpiEvaluasi $e): string => mb_strtolower((string) $e->username));

        $saya = mb_strtolower((string) $user->username);

        return $bawahan->map(function (User $b) use ($indikatorPerJabatan, $evaluasiTerakhir, $saya): array {
            $jabatan = $b->jabatan?->nama;
            $ev = $evaluasiTerakhir->get(mb_strtolower((string) $b->username));
            $giliranSaya = $ev?->status === KpiOption::MENUNGGU_ATASAN
                && mb_strtolower((string) $ev->atasan_username) === $saya;

            [$status, $tindakan] = match (true) {
                $ev === null && blank($jabatan) => ['Belum ada evaluasi', __('Jabatan belum diisi. Minta Admin mengisi jabatan di menu Pengguna.')],
                $ev === null && ! ($indikatorPerJabatan[$jabatan] ?? 0) => ['Belum ada evaluasi', __('Indikator KPI jabatan :jabatan belum disusun HR.', ['jabatan' => $jabatan])],
                $ev === null => ['Belum ada evaluasi', __('Siap dibuat. Minta HR membuat evaluasinya di menu Kelola Evaluasi.')],
                $ev->status === KpiOption::MENUNGGU_MANDIRI => [$ev->status, __('Menunggu karyawan mengisi Evaluasi Mandiri.')],
                $giliranSaya => [$ev->status, __('Giliran kamu menilai.')],
                $ev->status === KpiOption::MENUNGGU_ATASAN => [$ev->status, __('Penilai atasan tercatat: :username.', ['username' => $ev->atasan_username])],
                $ev->status === KpiOption::MENUNGGU_PIMPINAN => [$ev->status, __('Menunggu penilaian pimpinan.')],
                default => [$ev->status, __('Penilaian selesai.')],
            };

            return [
                'username' => $b->username,
                'nama' => $b->name,
                'jabatan' => $jabatan,
                'periode' => $ev?->periode,
                'status' => $status,
                'tindakan' => $tindakan,
                'giliran_saya' => $giliranSaya,
                'evaluasi_id' => $ev?->id,
            ];
        })->all();
    }

    /**
     * Simpan skor satu tahap.
     *
     * Satu endpoint untuk tiga tahap, karena aturannya sama persis dan cuma
     * beda kolom tujuan. Memisahnya jadi tiga method hanya akan menggandakan
     * validasi dan pengecekan wewenang yang identik.
     */
    public function simpanSkor(SkorRequest $request, KpiEvaluasi $evaluasi): RedirectResponse
    {
        $user = $request->user();
        $tahap = $evaluasi->status;

        if (! $this->bolehMengisi($request, $evaluasi)) {
            return back()->with('error', $this->alasanTidakBoleh($evaluasi));
        }

        $kolom = match ($tahap) {
            KpiOption::MENUNGGU_MANDIRI => 'skor_mandiri',
            KpiOption::MENUNGGU_ATASAN => 'skor_atasan',
            KpiOption::MENUNGGU_PIMPINAN => 'skor_pimpinan',
            default => null,
        };

        if ($kolom === null) {
            return back()->with('error', __('Evaluasi ini sudah selesai, skornya tidak bisa diubah lagi.'));
        }

        if ($evaluasi->lewatBatasMandiri()) {
            return back()->with('error', __('Batas waktu Evaluasi Mandiri sudah lewat (:batas). Hubungi HR untuk membuka kembali.', [
                'batas' => $evaluasi->batas_mandiri->translatedFormat('d M Y H:i'),
            ]));
        }

        $dikirim = collect($request->validated('skor'))->keyBy('id');
        $barisEvaluasi = $evaluasi->skor()->get();

        if ($barisEvaluasi->isEmpty()) {
            return back()->with('error', __('Evaluasi ini belum punya baris indikator.'));
        }

        // Semua baris wajib terisi, dan dicek SEMUA DULU sebelum satu pun
        // ditulis. Tanpa itu, satu baris yang salah akan menyisakan tulisan
        // separuh jalan dan tahapnya jadi menggantung.
        $kurang = $barisEvaluasi->reject(fn ($b): bool => $dikirim->has($b->id));

        if ($kurang->isNotEmpty()) {
            return back()->with('error', __('Masih ada :n indikator yang belum diberi skor. Semua indikator harus diisi sebelum tahap ini disubmit.', [
                'n' => $kurang->count(),
            ]));
        }

        DB::transaction(function () use ($barisEvaluasi, $dikirim, $kolom, $tahap, $evaluasi, $user): void {
            foreach ($barisEvaluasi as $baris) {
                $isi = $dikirim->get($baris->id);

                $nilai = [$kolom => $isi['skor']];

                // Realisasi hanya diisi oleh yang bersangkutan di tahap
                // Mandiri. Atasan dan Pimpinan menilai, tidak menulis ulang
                // klaim capaian orang lain.
                if ($tahap === KpiOption::MENUNGGU_MANDIRI) {
                    $nilai['realisasi'] = $isi['realisasi'] ?? null;
                }

                $baris->update($nilai);
            }

            $kolomTanggal = match ($tahap) {
                KpiOption::MENUNGGU_MANDIRI => 'tanggal_mandiri_diisi',
                KpiOption::MENUNGGU_ATASAN => 'tanggal_atasan_diisi',
                default => 'tanggal_pimpinan_diisi',
            };

            $berikutnya = KpiOption::statusBerikutnya($tahap);

            $evaluasi->update([
                'status' => $berikutnya,
                $kolomTanggal => now(),
                'diselesaikan_oleh' => $berikutnya === KpiOption::SELESAI
                    ? $user->username
                    : $evaluasi->diselesaikan_oleh,
            ]);
        });

        // Email ke penilai tahap berikutnya, atau ke staf kalau sudah selesai.
        $evaluasi->refresh();
        match ($tahap) {
            KpiOption::MENUNGGU_MANDIRI => $this->notifier->mandiriSelesai($evaluasi),
            KpiOption::MENUNGGU_ATASAN => $this->notifier->atasanSelesai($evaluasi),
            KpiOption::MENUNGGU_PIMPINAN => $this->notifier->selesai($evaluasi),
            default => null,
        };

        $this->logger->log(
            'updated',
            "Mengisi tahap {$tahap} KPI {$evaluasi->nama_karyawan} periode {$evaluasi->periode}",
            self::MODULE,
            $evaluasi,
        );

        return back()->with('success', __('Skor tahap :tahap tersimpan.', ['tahap' => __($tahap)]));
    }

    /**
     * Apakah user boleh mengisi tahap yang sedang berjalan.
     *
     * Dicek di server, bukan sekadar menyembunyikan tombol: tahap Atasan
     * memakai atasan yang DISNAPSHOT di baris evaluasi, bukan atasan yang
     * berlaku sekarang.
     */
    private function bolehMengisi(Request $request, KpiEvaluasi $evaluasi): bool
    {
        $user = $request->user();
        $username = mb_strtolower((string) $user->username);

        return match ($evaluasi->status) {
            KpiOption::MENUNGGU_MANDIRI => $username === mb_strtolower((string) $evaluasi->username),
            KpiOption::MENUNGGU_ATASAN => $user->isSuperAdmin()
                || $username === mb_strtolower((string) $evaluasi->atasan_username),
            KpiOption::MENUNGGU_PIMPINAN => $user->bolehNilaiPimpinanKpi(),
            default => false,
        };
    }

    private function alasanTidakBoleh(KpiEvaluasi $evaluasi): string
    {
        return match ($evaluasi->status) {
            KpiOption::MENUNGGU_MANDIRI => __('Tahap Evaluasi Mandiri hanya bisa diisi oleh karyawan yang dinilai.'),
            KpiOption::MENUNGGU_ATASAN => __('Tahap Evaluasi Atasan hanya bisa diisi oleh atasan yang tercatat pada evaluasi ini.'),
            KpiOption::MENUNGGU_PIMPINAN => __('Tahap Evaluasi Pimpinan hanya bisa diisi oleh pimpinan (Superadmin atau role dengan izin Approve di KPI Saya / Resume KPI).'),
            default => __('Evaluasi ini sudah selesai.'),
        };
    }
}