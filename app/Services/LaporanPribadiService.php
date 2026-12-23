<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Absensi;
use App\Models\GaChecklist5s;
use App\Models\GaMutasiStok;
use App\Models\GaPemeliharaanFasilitas;
use App\Models\GaPengajuanInventaris;
use App\Models\KandidatJobMatching;
use App\Models\Karyawan;
use App\Models\KasManual;
use App\Models\KelengkapanAdministrasi;
use App\Models\KpiEvaluasi;
use App\Models\LaporanBulanan;
use App\Models\LaporanHarian;
use App\Models\Lead;
use App\Models\LpjLaporan;
use App\Models\Nilai;
use App\Models\PembayaranPelatihan;
use App\Models\PenomoranLog;
use App\Models\Pelanggaran;
use App\Models\Psikotes;
use App\Models\RfaItem;
use App\Models\RfaPengajuan;
use App\Models\SuggestionSystem;
use App\Models\SuratBiaya;
use App\Models\TandaJadi;
use App\Models\TesKotoba;
use App\Models\TodoHarian;
use App\Models\UjianSertifikasi;
use App\Models\User;
use App\Support\PsikotesOption;
use App\Support\RfaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan bulanan per pengguna.
 *
 *  - Data dari sistem: dihitung dari data yang DIA input / proses sendiri
 *    (kolom pic, dicatat_oleh, diinput_oleh, ..._oleh, username).
 *  - Pekerjaan lain: pekerjaan yang lazim untuk role-nya tapi tidak tercatat
 *    di sistem. Bawaannya 0, diisi sendiri, dan bisa ditambah baris baru.
 *  - Catatan: pencapaian, kendala, rencana bulan depan.
 *
 * Kelompok ditentukan dari role (Direktur/Manajer) atau kode divisi.
 */
class LaporanPribadiService
{
    public function kelompok(User $user): string
    {
        $user->loadMissing(['role', 'division']);

        if (in_array($user->role?->slug, ['direktur', 'manajer'], true)) {
            return 'PIMPINAN';
        }

        return match ($user->division?->code) {
            'MKT' => 'MKT', 'HRD' => 'HRD', 'FIN' => 'FIN', 'ADM' => 'ADM',
            'AKD' => 'AKD', 'GA' => 'GA', 'JM' => 'JM',
            default => 'UMUM',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function susun(User $user, Carbon $bulan): array
    {
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();
        $la = $awal->copy()->subMonthNoOverflow()->startOfMonth();
        $lb = $la->copy()->endOfMonth();
        $periode = $awal->format('Y-m');
        $kelompok = $this->kelompok($user);
        $u = (string) $user->username;

        $simpanan = LaporanBulanan::query()->with('isian')->where('username', $u)->where('periode', $periode)->first();
        $tersimpan = collect($simpanan?->isian ?? []);

        // Angka dari sistem boleh dikoreksi pemiliknya. Nilai koreksi disimpan
        // sebagai isian ber-kunci "auto:..."; angka sistem aslinya tetap ditampilkan.
        $otomatis = collect($this->daftarOtomatis($kelompok))
            ->map(function (array $i) use ($u, $awal, $akhir, $la, $lb, $tersimpan): array {
                $sistem = round((float) ($i[1])($u, $awal, $akhir), 2);
                $lalu = round((float) ($i[1])($u, $la, $lb), 2);
                $kunci = $this->kunciOtomatis($i[0]);
                $ubah = $tersimpan->firstWhere('kunci', $kunci);
                $nilai = $ubah ? (float) $ubah->nilai : $sistem;

                return [
                    'kunci' => $kunci,
                    'label' => $i[0],
                    'format' => $i[2] ?? 'angka',
                    'nilai' => $nilai,
                    'sistem' => $sistem,
                    'diubah' => $ubah !== null,
                    'lalu' => $lalu,
                    'perubahan' => $lalu != 0.0 ? round(($nilai - $lalu) / abs($lalu) * 100, 1) : null,
                ];
            })->values()->all();

        // Isian bawaan role (nilai tersimpan atau 0), lalu baris tambahan pengguna.
        $manual = collect($this->manual()[$kelompok] ?? $this->manual()['UMUM'])
            ->map(function (array $m, int $i) use ($tersimpan): array {
                $baris = $tersimpan->firstWhere('kunci', $m[0]);

                return ['kunci' => $m[0], 'label' => $m[1], 'satuan' => $m[2], 'nilai' => (float) ($baris?->nilai ?? 0), 'tambahan' => false];
            })
            ->concat($tersimpan->whereNull('kunci')->values()->map(fn ($b): array => [
                'kunci' => null, 'label' => $b->label, 'satuan' => $b->satuan, 'nilai' => (float) $b->nilai, 'tambahan' => true,
            ]))
            ->values()->all();

        return [
            'periode' => $periode,
            'judul' => $awal->locale('id')->translatedFormat('F Y'),
            'judul_lalu' => $la->locale('id')->translatedFormat('F Y'),
            'pengguna' => [
                'username' => $u,
                'nama' => $user->name,
                'jabatan' => $user->jabatan?->nama ?? $user->position,
                'divisi' => $user->division?->name,
                'role' => $user->role?->name,
            ],
            'otomatis' => $otomatis,
            'manual' => $manual,
            'catatan' => [
                'pencapaian' => $simpanan?->pencapaian ?? '',
                'kendala' => $simpanan?->kendala ?? '',
                'rencana' => $simpanan?->rencana ?? '',
            ],
            'tersimpan' => $simpanan !== null,
            'diperbarui' => $simpanan?->updated_at?->locale('id')->translatedFormat('d M Y H:i'),
        ];
    }

    /**
     * Simpan isian manual & catatan.
     *
     * @param  array<string, mixed>  $data  manual: [{kunci?, label, nilai, satuan?}], pencapaian, kendala, rencana
     */
    public function simpan(User $user, string $periode, array $data): void
    {
        DB::transaction(function () use ($user, $periode, $data): void {
            $laporan = LaporanBulanan::query()->updateOrCreate(
                ['username' => $user->username, 'periode' => $periode],
                [
                    'pencapaian' => $data['pencapaian'] ?? null,
                    'kendala' => $data['kendala'] ?? null,
                    'rencana' => $data['rencana'] ?? null,
                ],
            );

            $bawaan = collect($this->manual()[$this->kelompok($user)] ?? $this->manual()['UMUM'])->keyBy(0);

            $laporan->isian()->delete();

            // Koreksi angka dari sistem: hanya yang memang diubah (beda dari angka sistem).
            $labelOtomatis = collect($this->daftarOtomatis($this->kelompok($user)))
                ->mapWithKeys(fn (array $i) => [$this->kunciOtomatis($i[0]) => $i[0]]);

            foreach ($data['otomatis'] ?? [] as $baris) {
                $kunci = (string) ($baris['kunci'] ?? '');
                if (! $labelOtomatis->has($kunci) || ! array_key_exists('nilai', $baris) || $baris['nilai'] === null || $baris['nilai'] === '') {
                    continue;
                }

                $laporan->isian()->create([
                    'kunci' => $kunci,
                    'label' => $labelOtomatis[$kunci],
                    'nilai' => max(0, (float) $baris['nilai']),
                    'urutan' => 0,
                ]);
            }

            foreach (array_values($data['manual'] ?? []) as $i => $baris) {
                $kunci = $baris['kunci'] ?? null;

                // Baris bawaan: label & satuan selalu dari template (tidak bisa diganti dari luar).
                if ($kunci !== null && $bawaan->has($kunci)) {
                    $label = $bawaan[$kunci][1];
                    $satuan = $bawaan[$kunci][2];
                } else {
                    $kunci = null;
                    $label = trim((string) ($baris['label'] ?? ''));
                    $satuan = trim((string) ($baris['satuan'] ?? '')) ?: null;
                    if ($label === '') {
                        continue;
                    }
                }

                $laporan->isian()->create([
                    'kunci' => $kunci,
                    'label' => mb_substr($label, 0, 150),
                    'nilai' => max(0, (float) ($baris['nilai'] ?? 0)),
                    'satuan' => $satuan ? mb_substr($satuan, 0, 30) : null,
                    'urutan' => $i,
                ]);
            }

            $laporan->touch();
        });
    }

    /** @return array<int, array> indikator otomatis milik kelompok + yang berlaku untuk semua */
    private function daftarOtomatis(string $kelompok): array
    {
        return [...($this->otomatis()[$kelompok] ?? []), ...$this->otomatis()['SEMUA']];
    }

    private function kunciOtomatis(string $label): string
    {
        return 'auto:'.\Illuminate\Support\Str::slug($label);
    }

    /*
    |--------------------------------------------------------------------------
    | Data otomatis: [label, fn(username, awal, akhir): float, format]
    |--------------------------------------------------------------------------
    */

    private function otomatis(): array
    {
        $oleh = fn (Builder $q, string $kolom, string $u) => $q->whereRaw("LOWER({$kolom}) = ?", [mb_strtolower($u)]);
        $di = fn (Builder $q, string $kolom, Carbon $a, Carbon $b) => $q->whereBetween($kolom, [$a, $b]);

        return [
            'MKT' => [
                ['Calon siswa diinput', fn ($u, $a, $b) => $di($oleh(Lead::query(), 'pic', $u), 'tanggal_masuk', $a, $b)->count()],
                ['Calon siswa saya yang lulus psikotes', fn ($u, $a, $b) => $di(Psikotes::query()->where('hasil', PsikotesOption::LULUS)
                    ->whereHas('lead', fn ($l) => $oleh($l, 'pic', $u)), 'tanggal_psikotes', $a, $b)->count()],
                ['Tanda Jadi diinput', fn ($u, $a, $b) => $di($oleh(TandaJadi::query(), 'diinput_oleh', $u), 'created_at', $a, $b)->count()],
                ['Nominal Tanda Jadi diinput', fn ($u, $a, $b) => $di($oleh(TandaJadi::query(), 'diinput_oleh', $u), 'created_at', $a, $b)->sum('jumlah'), 'rupiah'],
                ['Surat biaya disampaikan ke siswa', fn ($u, $a, $b) => $di($oleh(SuratBiaya::query(), 'terkirim_oleh', $u), 'tanggal_terkirim', $a, $b)->count()],
            ],
            'HRD' => [
                ['Hasil psikotes dicatat', fn ($u, $a, $b) => $di($oleh(Psikotes::query(), 'pic', $u), 'tanggal_psikotes', $a, $b)->count()],
                ['Calon siswa lulus psikotes', fn ($u, $a, $b) => $di($oleh(Psikotes::query()->where('hasil', PsikotesOption::LULUS), 'pic', $u), 'tanggal_psikotes', $a, $b)->count()],
                ['Surat psikotes diterbitkan', fn ($u, $a, $b) => $di($oleh(PenomoranLog::query()->where('modul', 'like', 'psikotes-%'), 'username', $u), 'created_at', $a, $b)->count()],
                ['Evaluasi KPI dibuat', fn ($u, $a, $b) => $di($oleh(KpiEvaluasi::query(), 'dibuat_oleh', $u), 'created_at', $a, $b)->count()],
                ['Data karyawan ditambahkan', fn ($u, $a, $b) => $di($oleh(Karyawan::query(), 'dibuat_oleh', $u), 'created_at', $a, $b)->count()],
            ],
            'FIN' => [
                ['RFA diperiksa', fn ($u, $a, $b) => $di($oleh(RfaPengajuan::query(), 'finance_diproses_oleh', $u), 'tanggal_finance_diproses', $a, $b)->count()],
                ['RFA dicairkan', fn ($u, $a, $b) => $di($oleh(RfaPengajuan::query(), 'dicairkan_oleh', $u), 'tanggal_dicairkan', $a, $b)->count()],
                ['Nominal RFA dicairkan', fn ($u, $a, $b) => RfaItem::query()
                    ->join('finance_rfa_pengajuan as r', 'r.id', '=', 'finance_rfa_item.rfa_pengajuan_id')
                    ->whereRaw('LOWER(r.dicairkan_oleh) = ?', [mb_strtolower($u)])->whereBetween('r.tanggal_dicairkan', [$a, $b])
                    ->sum(DB::raw('finance_rfa_item.harga_satuan * finance_rfa_item.qty')), 'rupiah'],
                ['LPJ direview', fn ($u, $a, $b) => $di($oleh(LpjLaporan::query(), 'finance_diproses_oleh', $u), 'tanggal_finance_diproses', $a, $b)->count()],
                ['Tanda Jadi diverifikasi', fn ($u, $a, $b) => $di($oleh(TandaJadi::query(), 'verif_oleh', $u), 'tanggal_verif', $a, $b)->count()],
                ['Surat biaya diterbitkan', fn ($u, $a, $b) => $di($oleh(SuratBiaya::query(), 'terbit_oleh', $u), 'tanggal_terbit', $a, $b)->count()],
                ['Transaksi kas dicatat', fn ($u, $a, $b) => $di($oleh(KasManual::query(), 'pic', $u), 'tanggal', $a, $b)->count()],
                ['Pembayaran pelatihan dicatat', fn ($u, $a, $b) => $di($oleh(PembayaranPelatihan::query(), 'pic', $u), 'created_at', $a, $b)->count()],
            ],
            'ADM' => [
                ['Kelengkapan data siswa diperbarui', fn ($u, $a, $b) => $di($oleh(KelengkapanAdministrasi::query(), 'pic', $u), 'updated_at', $a, $b)->count()],
            ],
            'AKD' => [
                ['Absensi dicatat', fn ($u, $a, $b) => $di($oleh(Absensi::query(), 'dicatat_oleh', $u), 'tanggal', $a, $b)->count()],
                ['Nilai checkpoint diinput', fn ($u, $a, $b) => $di($oleh(Nilai::query(), 'dicatat_oleh', $u), 'created_at', $a, $b)->count()],
                ['Tes kotoba diinput', fn ($u, $a, $b) => $di($oleh(TesKotoba::query(), 'dicatat_oleh', $u), 'created_at', $a, $b)->count()],
                ['Jurnal harian ditulis', fn ($u, $a, $b) => $di($oleh(LaporanHarian::query(), 'dicatat_oleh', $u), 'created_at', $a, $b)->count()],
                ['Ujian JFT & SSW dicatat', fn ($u, $a, $b) => $di($oleh(UjianSertifikasi::query(), 'pic', $u), 'created_at', $a, $b)->count()],
                ['Pelanggaran dicatat', fn ($u, $a, $b) => $di($oleh(Pelanggaran::query(), 'dicatat_oleh', $u), 'tanggal', $a, $b)->count()],
            ],
            'GA' => [
                ['Laporan kerusakan dicatat', fn ($u, $a, $b) => $di($oleh(GaPemeliharaanFasilitas::query(), 'dicatat_oleh', $u), 'tanggal_lapor', $a, $b)->count()],
                ['Perbaikan diselesaikan', fn ($u, $a, $b) => $di($oleh(GaPemeliharaanFasilitas::query(), 'dicatat_oleh', $u), 'tanggal_selesai', $a, $b)->count()],
                ['Biaya perbaikan', fn ($u, $a, $b) => $di($oleh(GaPemeliharaanFasilitas::query(), 'dicatat_oleh', $u), 'tanggal_selesai', $a, $b)->sum('biaya'), 'rupiah'],
                ['Checklist 5S diisi', fn ($u, $a, $b) => $di($oleh(GaChecklist5s::query(), 'dicatat_oleh', $u), 'tanggal', $a, $b)->count()],
                ['Pengajuan barang dicatat', fn ($u, $a, $b) => $di($oleh(GaPengajuanInventaris::query(), 'dicatat_oleh', $u), 'created_at', $a, $b)->count()],
                ['Mutasi stok dicatat', fn ($u, $a, $b) => $di($oleh(GaMutasiStok::query(), 'dicatat_oleh', $u), 'created_at', $a, $b)->count()],
            ],
            'JM' => [
                ['Kandidat diinput', fn ($u, $a, $b) => $di($oleh(KandidatJobMatching::query(), 'dibuat_oleh', $u), 'created_at', $a, $b)->count()],
                ['Data kandidat diperbarui', fn ($u, $a, $b) => $di($oleh(KandidatJobMatching::query(), 'diperbarui_oleh', $u), 'updated_at', $a, $b)->count()],
            ],
            'PIMPINAN' => [
                ['RFA diputuskan (setuju/tolak)', fn ($u, $a, $b) => $di($oleh(RfaPengajuan::query(), 'direktur_diproses_oleh', $u), 'tanggal_direktur_diproses', $a, $b)->count()],
                ['KPI staf dinilai sebagai atasan', fn ($u, $a, $b) => $di($oleh(KpiEvaluasi::query(), 'atasan_username', $u), 'tanggal_atasan_diisi', $a, $b)->count()],
                ['KPI staf dinilai sebagai pimpinan', fn ($u, $a, $b) => $di($oleh(KpiEvaluasi::query(), 'diselesaikan_oleh', $u), 'tanggal_pimpinan_diisi', $a, $b)->count()],
            ],
            // Berlaku untuk semua orang.
            'SEMUA' => [
                ['To-do dibuat', fn ($u, $a, $b) => $di($oleh(TodoHarian::query(), 'username', $u), 'tanggal_dibuat', $a, $b)->count()],
                ['To-do selesai', fn ($u, $a, $b) => $di($oleh(TodoHarian::query()->where('status', 'Finish'), 'username', $u), 'tanggal_selesai', $a, $b)->count()],
                ['RFA diajukan', fn ($u, $a, $b) => $di($oleh(RfaPengajuan::query(), 'username', $u), 'created_at', $a, $b)->count()],
                ['Dana RFA saya yang dicairkan', fn ($u, $a, $b) => RfaItem::query()
                    ->join('finance_rfa_pengajuan as r', 'r.id', '=', 'finance_rfa_item.rfa_pengajuan_id')
                    ->whereRaw('LOWER(r.username) = ?', [mb_strtolower($u)])->where('r.status', RfaOption::DANA_DICAIRKAN)
                    ->whereBetween('r.tanggal_dicairkan', [$a, $b])
                    ->sum(DB::raw('finance_rfa_item.harga_satuan * finance_rfa_item.qty')), 'rupiah'],
                ['LPJ diajukan', fn ($u, $a, $b) => $di($oleh(LpjLaporan::query(), 'username', $u), 'created_at', $a, $b)->count()],
                ['Usulan Kaizen', fn ($u, $a, $b) => $di($oleh(SuggestionSystem::query(), 'username', $u), 'created_at', $a, $b)->count()],
                ['Nomor dokumen diterbitkan', fn ($u, $a, $b) => $di($oleh(PenomoranLog::query(), 'username', $u), 'created_at', $a, $b)->count()],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Isian manual bawaan per kelompok: [kunci, label, satuan]
    |--------------------------------------------------------------------------
    */

    private function manual(): array
    {
        return [
            'MKT' => [
                ['event_promosi', 'Event / kunjungan promosi', 'kegiatan'],
                ['konten_sosmed', 'Konten media sosial diunggah', 'konten'],
                ['follow_up', 'Calon siswa di-follow up (telepon/WA)', 'orang'],
                ['kerja_sama', 'Kerja sama sekolah / mitra baru', 'mitra'],
            ],
            'HRD' => [
                ['rekrutmen', 'Wawancara rekrutmen karyawan', 'orang'],
                ['pelatihan', 'Pelatihan internal diselenggarakan', 'kegiatan'],
                ['administrasi_sdm', 'Administrasi SDM (cuti, izin, BPJS)', 'dokumen'],
            ],
            'FIN' => [
                ['rekonsiliasi', 'Rekonsiliasi bank', 'kali'],
                ['pajak', 'Laporan / setoran pajak', 'dokumen'],
                ['penagihan', 'Penagihan pembayaran siswa', 'siswa'],
            ],
            'ADM' => [
                ['dokumen_eksternal', 'Pengurusan dokumen eksternal (paspor, visa, dll.)', 'dokumen'],
                ['surat_keluar', 'Surat keluar dibuat', 'surat'],
                ['arsip', 'Arsip dokumen dirapikan', 'berkas'],
            ],
            'AKD' => [
                ['jam_mengajar', 'Jam mengajar', 'jam'],
                ['materi', 'Materi / modul disiapkan', 'materi'],
                ['konseling', 'Bimbingan / konseling siswa', 'sesi'],
            ],
            'GA' => [
                ['cek_aset', 'Pemeriksaan aset', 'aset'],
                ['kebersihan', 'Kegiatan kebersihan / kerja bakti', 'kegiatan'],
                ['vendor', 'Koordinasi vendor', 'kali'],
            ],
            'JM' => [
                ['interview', 'Interview dengan perusahaan diatur', 'kali'],
                ['kunjungan', 'Kunjungan / kerja sama perusahaan baru', 'perusahaan'],
                ['dokumen_visa', 'Dokumen visa / CoE diurus', 'kandidat'],
            ],
            'PIMPINAN' => [
                ['rapat', 'Rapat koordinasi', 'kali'],
                ['kunjungan_mitra', 'Kunjungan / pertemuan mitra', 'kali'],
                ['keputusan', 'Keputusan strategis', 'keputusan'],
            ],
            'UMUM' => [
                ['rapat', 'Rapat / koordinasi', 'kali'],
                ['tugas_lain', 'Tugas lain di luar sistem', 'tugas'],
            ],
        ];
    }
}
