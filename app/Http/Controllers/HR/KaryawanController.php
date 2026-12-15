<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\HR\KaryawanRequest;
use App\Http\Resources\KaryawanResource;
use App\Models\Karyawan;
use App\Services\ActivityLogger;
use App\Support\KaryawanOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Data Karyawan — pengganti Datakaryawan.gs.
 *
 * Data induk kepegawaian seluruh karyawan LPK, dikelola HR. Berdiri sendiri
 * dari akun login portal; lihat doc comment di model Karyawan untuk alasannya.
 *
 * Form dan validasinya dibangun dari KaryawanOption::skema(), bukan ditulis
 * field per field. Tiga puluh dua field terlalu banyak untuk diurus manual di
 * tiga tempat sekaligus.
 */
class KaryawanController extends Controller
{
    private const MODULE = 'data-karyawan';

    /** Ambang hari untuk menandai kontrak yang mendekati habis. */
    private const AMBANG_KONTRAK_HARI = 30;

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'departemen' => $request->string('departemen')->value(),
        ];

        $karyawan = Karyawan::query()
            ->cari($filters['cari'])
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['departemen'], fn ($q, $v) => $q->where('departemen', $v))
            ->orderBy('nama_depan')
            ->orderBy('nama_belakang')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Karyawan $k): array => KaryawanResource::make($k)->resolve());

        return Inertia::render('HR/Karyawan/Index', [
            'karyawan' => $karyawan,
            'filters' => $filters,

            'ringkasan' => [
                'total' => Karyawan::query()->count(),
                'aktif' => Karyawan::query()->aktif()->count(),

                // Kontrak yang habis dalam 30 hari ke depan, termasuk yang
                // sudah lewat tapi orangnya masih berstatus Aktif. Dua-duanya
                // perlu tindakan HR, jadi dihitung bersama.
                'kontrak_segera_habis' => Karyawan::query()
                    ->aktif()
                    ->whereNotNull('tanggal_berakhir_status')
                    ->whereDate('tanggal_berakhir_status', '<=', now()->addDays(self::AMBANG_KONTRAK_HARI))
                    ->count(),
            ],

            'opsi' => [
                'skema' => KaryawanOption::skema(),
                'grup' => KaryawanOption::grup(),
                'status' => KaryawanOption::status(),
                'warna_status' => KaryawanOption::warnaStatus(),

                // Diambil dari data yang ada, bukan cuma daftar tetap di
                // skema, supaya departemen yang diketik sendiri oleh HR juga
                // bisa dipakai menyaring.
                'departemen' => Karyawan::query()
                    ->distinct()->orderBy('departemen')
                    ->pluck('departemen')->filter()->values(),

                'ambang_kontrak' => self::AMBANG_KONTRAK_HARI,
            ],
        ]);
    }

    public function store(KaryawanRequest $request): RedirectResponse
    {
        $karyawan = Karyawan::create([
            ...$this->bersihkan($request->validated()),
            'status' => KaryawanOption::AKTIF,
            'dibuat_oleh' => $request->user()->username,
            'diperbarui_oleh' => $request->user()->username,
        ]);

        $this->logger->log('created', "Menambah data karyawan {$karyawan->namaLengkap()}", self::MODULE, $karyawan);

        return back()->with('success', "Data karyawan {$karyawan->namaLengkap()} berhasil ditambahkan.");
    }

    /**
     * Ubah data karyawan.
     *
     * Kolom `status` sengaja TIDAK ikut di sini. Menandai seseorang resign
     * adalah keputusan tersendiri, bukan koreksi data, dan tidak boleh ikut
     * berubah tanpa sengaja saat HR membetulkan nomor telepon.
     */
    public function update(KaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $karyawan->update([
            ...$this->bersihkan($request->validated()),
            'diperbarui_oleh' => $request->user()->username,
        ]);

        $this->logger->log('updated', "Mengubah data karyawan {$karyawan->namaLengkap()}", self::MODULE, $karyawan);

        return back()->with('success', "Data karyawan {$karyawan->namaLengkap()} berhasil diperbarui.");
    }

    /**
     * Tandai karyawan aktif atau nonaktif.
     *
     * Ini jalur yang benar untuk karyawan resign: datanya tetap tersimpan
     * lengkap beserta riwayat dan dokumennya, cuma tidak lagi muncul di
     * daftar aktif. Berbeda dari hapus, yang membuang semuanya.
     */
    public function toggleStatus(Request $request, Karyawan $karyawan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(KaryawanOption::status())],
        ], [], ['status' => 'status karyawan']);

        $karyawan->update([
            'status' => $data['status'],
            'diperbarui_oleh' => $request->user()->username,
        ]);

        $this->logger->log(
            'updated',
            "Status karyawan {$karyawan->namaLengkap()} jadi {$karyawan->status}",
            self::MODULE,
            $karyawan,
        );

        return back()->with('success', "{$karyawan->namaLengkap()} sekarang {$karyawan->status}.");
    }

    /**
     * Hapus permanen.
     *
     * Riwayat pelatihan, pendidikan, jabatan, dan dokumen ikut terhapus lewat
     * cascade di foreign key, jadi tidak ada baris yatim yang menunjuk
     * karyawan yang sudah tidak ada.
     *
     * Untuk karyawan yang resign, Nonaktifkan jauh lebih tepat: datanya masih
     * dibutuhkan untuk arsip, pajak, dan BPJS bertahun-tahun setelah orangnya
     * keluar.
     */
    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $nama = $karyawan->namaLengkap();

        $karyawan->delete();

        $this->logger->log('deleted', "Menghapus data karyawan {$nama}", self::MODULE, $karyawan);

        return back()->with('success', "Data karyawan {$nama} dihapus beserta seluruh riwayat dan dokumennya.");
    }

    /**
     * Samakan nilai kosong dengan apa yang bisa diterima tabel.
     *
     * Sebagian kolom teks masih NOT NULL di tabel padahal menurut skema boleh
     * kosong, jadi null-nya diubah jadi string kosong. Kolom tanggal
     * sebaliknya: string kosong diubah jadi null, karena MySQL menolak string
     * kosong sebagai tanggal.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bersihkan(array $data): array
    {
        foreach (KaryawanOption::teksWajibIsi() as $key) {
            $data[$key] = $data[$key] ?? '';
        }

        foreach (KaryawanOption::kunciTanggal() as $key) {
            if (($data[$key] ?? '') === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }
}