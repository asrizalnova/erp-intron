<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Models\KpiEvaluasi;
use App\Support\KpiOption;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Resume KPI — rekap nilai akhir seluruh karyawan per periode.
 *
 * Halaman ini HANYA BACA. Evaluasi diterbitkan di menu Evaluasi KPI dan
 * dinilai di KPI Saya; di sini cuma dilihat hasilnya berjejer.
 *
 * Kenapa dipisah dari Evaluasi KPI padahal tabelnya sama: Evaluasi KPI
 * dipakai HR untuk mengerjakan satu per satu (menerbitkan, menghapus yang
 * salah), sedangkan Resume dipakai untuk membaca gambaran keseluruhan saat
 * pembahasan hasil. Dua pekerjaan berbeda, jadi dua halaman.
 */
class ResumeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        // Tanpa periode terpilih, halaman memakai periode terbaru yang ada.
        // Rekap seluruh periode sekaligus tidak ada gunanya: nilai antar
        // periode tidak sebanding dan rata-ratanya menyesatkan.
        $periodeTersedia = KpiEvaluasi::query()
            ->select('periode')
            ->groupBy('periode')
            ->orderByRaw('MAX(id) DESC')
            ->pluck('periode')
            ->values();

        $periode = $request->string('periode')->value() ?: $periodeTersedia->first();
        $jabatan = $request->string('jabatan')->value();
        $hanyaSelesai = $request->boolean('hanya_selesai');

        $evaluasi = KpiEvaluasi::query()
            ->tampil()
            ->with(['skor' => fn ($q) => $q->orderBy('id')])
            ->when($periode, fn ($q, $v) => $q->where('periode', $v))
            ->when($jabatan, fn ($q, $v) => $q->where('jabatan', $v))
            ->when($hanyaSelesai, fn ($q) => $q->where('status', KpiOption::SELESAI))
            ->orderBy('jabatan')
            ->orderBy('nama_karyawan')
            ->get();

        $baris = $evaluasi->map(function (KpiEvaluasi $e): array {
            $hitung = $e->hitung();

            return [
                'id' => $e->id,
                'nama_karyawan' => $e->nama_karyawan,
                'jabatan' => $e->jabatan,
                'periode' => $e->periode,
                'nomor_dokumen' => $e->nomor_dokumen,
                'status' => $e->status,
                'selesai' => $e->status === KpiOption::SELESAI,
                'jumlah_indikator' => $e->skor->count(),
                'total_persen' => $hitung['total'],
                'teknis_persen' => $hitung['teknis'],
                'personaliti_persen' => $hitung['personaliti'],
                'kategori' => $hitung['kategori'],
                'multiplier' => $hitung['multiplier'],
            ];
        });

        // Hanya evaluasi Selesai yang masuk rekap. Yang masih berjalan
        // nilainya belum final: skor tahap atasan atau pimpinan bisa
        // mengubahnya, jadi memasukkannya akan menurunkan rata-rata secara
        // semu dan membuat angka di layar salah dibaca sebagai hasil.
        $final = $baris->where('selesai', true);

        // Direktur & Manajer: satu menu "Resume KPI" berisi Penilaian (KPI staf
        // yang perlu dinilai), Daftar Evaluasi, dan Resume. Mereka tidak punya
        // menu KPI Saya maupun Evaluasi KPI.
        $gabung = in_array($request->user()?->role?->slug, ['direktur', 'manajer'], true);

        return Inertia::render('Kpi/Resume/Index', [
            'gabung' => $gabung,
            'tab' => $request->string('tab')->value() ?: 'penilaian',
            'penilaian' => $gabung ? app(KpiSayaController::class)->data($request) : null,
            'daftarEvaluasi' => $gabung ? app(EvaluasiController::class)->data($request) : null,

            'baris' => $baris->values(),

            'ringkasan' => [
                'jumlah' => $baris->count(),
                'jumlah_final' => $final->count(),
                'rata_rata' => $final->isEmpty() ? null : round($final->avg('total_persen'), 2),
                'tertinggi' => $final->isEmpty() ? null : round($final->max('total_persen'), 2),
                'terendah' => $final->isEmpty() ? null : round($final->min('total_persen'), 2),

                // Sebaran per kategori, diurutkan mengikuti rubrik supaya
                // Outstanding selalu di atas dan Unsatisfactory di bawah.
                'sebaran' => collect(KpiOption::rubrik())
                    ->map(fn (array $r): array => [
                        'kategori' => $r['status'],
                        'min' => $r['min'],
                        'jumlah' => $final->where('kategori', $r['status'])->count(),
                    ])
                    ->all(),
            ],

            'filters' => [
                'periode' => $periode,
                'jabatan' => $jabatan,
                'hanya_selesai' => $hanyaSelesai,
            ],

            'opsi' => [
                'periode' => $periodeTersedia,
                'jabatan' => KpiEvaluasi::query()
                    ->when($periode, fn ($q, $v) => $q->where('periode', $v))
                    ->distinct()
                    ->orderBy('jabatan')
                    ->pluck('jabatan')
                    ->filter()
                    ->values(),
                'warna_status' => KpiOption::warnaStatus(),
            ],
        ]);
    }
}