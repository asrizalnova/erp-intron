<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik\Concerns;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\AkademikOption;
use App\Support\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Filter bersama halaman Absensi, Nilai Checkpoint & Tes Kotoba: level,
 * kelas, rentang tanggal, plus pembuat PDF rekapnya. Kelas tidak dipilih
 * otomatis; pengguna memilih sendiri.
 */
trait PilihKelas
{
    protected function levelTerpilih(Request $request): string
    {
        $level = $request->string('level')->value();

        return in_array($level, AkademikOption::levelNilai(), true) ? $level : '';
    }

    /** @return Collection<int, Kelas> */
    protected function daftarKelas(string $level = ''): Collection
    {
        return Kelas::query()
            ->where('status', '!=', AkademikOption::KELAS_BATAL)
            ->when($level !== '', fn ($q) => $q->where('level', $level))
            ->orderByRaw("FIELD(status, 'Berjalan', 'Persiapan', 'Selesai')")
            ->orderBy('urutan')
            ->get();
    }

    protected function kelasTerpilih(Request $request, Collection $daftar): ?Kelas
    {
        $id = $request->integer('kelas');

        return $id ? $daftar->firstWhere('id', $id) : null;
    }

    /** Kelas yang masuk PDF: kelas terpilih, atau semua kelas sesuai filter level. */
    protected function kelasPdf(Request $request): Collection
    {
        $daftar = $this->daftarKelas($this->levelTerpilih($request));
        $kelas = $this->kelasTerpilih($request, $daftar);

        return $kelas ? collect([$kelas]) : $daftar;
    }

    /** Rentang tanggal Y-m-d yang valid (dibalik kalau terbalik). @return array{0: string, 1: string} */
    protected function rentang(Request $request): array
    {
        $cek = fn (string $v): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        $dari = $cek($request->string('dari')->value());
        $hingga = $cek($request->string('hingga')->value());

        return $dari && $hingga && $dari > $hingga ? [$hingga, $dari] : [$dari, $hingga];
    }

    protected function dalamRentang(?string $tanggal, string $dari, string $hingga): bool
    {
        return $tanggal !== null && ($dari === '' || $tanggal >= $dari) && ($hingga === '' || $tanggal <= $hingga);
    }

    protected function labelRentang(string $dari, string $hingga): string
    {
        $f = fn (string $t): string => Carbon::parse($t)->format('d/m/Y');

        return match (true) {
            $dari && $hingga => "Periode {$f($dari)} – {$f($hingga)}",
            (bool) $dari => "Sejak {$f($dari)}",
            (bool) $hingga => "Hingga {$f($hingga)}",
            default => 'Semua tanggal',
        };
    }

    /** @return list<array{value: string, label: string}> */
    protected function opsiKelas(Collection $daftar): array
    {
        return $daftar->map(fn (Kelas $k) => [
            'value' => (string) $k->id,
            'label' => "{$k->nama_kelas} · {$k->level} · {$k->pengajar} ({$k->status})",
        ])->values()->all();
    }

    /** Siswa yang tercatat di kelas ini, urut nama. Yang keluar tetap ikut supaya riwayatnya terbaca. */
    protected function siswaKelas(Kelas $kelas): Collection
    {
        return Siswa::query()->where('kelas_id', $kelas->id)->orderBy('nama_calon')->get(['id', 'nama_calon', 'status_pelatihan']);
    }

    protected function infoKelas(Kelas $k): array
    {
        return ['id' => $k->id, 'nama' => $k->nama_kelas, 'level' => $k->level, 'pengajar' => $k->pengajar, 'status' => $k->status];
    }

    /**
     * Excel rekap dengan data yang sama dengan PDF: satu sheet per kelas.
     * Huruf Jepang aman di Excel, jadi level tetap ditulis aslinya.
     */
    protected function unduhExcel(Request $request, string $judul, array $filter, array $bagian, string $berkas): HttpResponse
    {
        $ket = implode(' · ', array_filter($filter)).' · Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name;
        $sheet = [];

        foreach ($bagian as $b) {
            $baris = Excel::kepala(mb_strtoupper($judul).' – '.$b['judul'], ($b['sub'] ?? '').' | '.$ket, $b['kolom']);
            foreach ($b['baris'] as $r) {
                // Angka tetap angka (bisa dihitung di Excel); teks dipaksa teks.
                $baris[] = array_map(fn ($v) => is_int($v) || is_float($v) ? $v : Excel::teks($v), $r);
            }
            if ($b['baris'] === []) {
                $baris[] = ['', Excel::teks('Tidak ada data yang cocok dengan filter.')];
            }
            if ($b['catatan'] ?? '') {
                $baris[] = [];
                $baris[] = ['', Excel::teks($b['catatan'])];
            }

            // Nama sheet: maks 31 karakter, tanpa karakter terlarang, tidak boleh kembar.
            $nama = mb_substr(trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $b['judul'])) ?: 'Kelas', 0, 28);
            for ($i = 2, $asli = $nama; isset($sheet[$nama]); $i++) {
                $nama = "{$asli} {$i}";
            }
            $sheet[$nama] = $baris;
        }

        if ($sheet === []) {
            $sheet[$judul] = [...Excel::kepala(mb_strtoupper($judul), $ket, ['Keterangan']), [Excel::teks('Tidak ada kelas yang cocok dengan filter.')]];
        }

        $this->logger->log('exported', "Unduh Excel {$judul} (".count($bagian).' kelas)', self::MODULE);

        return Excel::unduh($sheet, $berkas.'-'.now()->format('Ymd_His').'.xlsx');
    }

    /**
     * PDF rekap (A4 landscape, berkop). $bagian = daftar tabel, satu per kelas:
     * [judul, sub, kolom (list), baris (list of list), catatan?].
     * Font PDF tidak punya huruf Jepang, jadi nama level ditulis romaji.
     */
    protected function unduhPdf(Request $request, string $judul, array $filter, array $bagian, string $berkas): HttpResponse
    {
        $latin = fn ($v) => is_string($v) ? strtr($v, AkademikOption::ROMAJI) : $v;
        $bagian = array_map(fn (array $b): array => [
            'judul' => $latin($b['judul']),
            'sub' => $latin($b['sub'] ?? ''),
            'kolom' => array_map($latin, $b['kolom']),
            'baris' => array_map(fn ($r) => array_map($latin, $r), $b['baris']),
            'catatan' => $latin($b['catatan'] ?? ''),
            'kiri' => $b['kiri'] ?? [], // indeks kolom teks yang rata kiri
        ], $bagian);

        $pdf = app('dompdf.wrapper')->loadView('laporan.akademik-rekap', [
            'kop' => 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/kop-surat-intron.jpg'))),
            'judul' => $judul,
            'filter' => $latin(implode(' · ', array_filter($filter))),
            'bagian' => $bagian,
            'pencetak' => $request->user()->name,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape')->output();

        $this->logger->log('exported', "Unduh PDF {$judul} (".count($bagian).' kelas)', self::MODULE);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$berkas.'-'.now()->format('Ymd_His').'.pdf"',
        ]);
    }
}
