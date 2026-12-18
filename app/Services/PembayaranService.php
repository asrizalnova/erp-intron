<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lead;
use App\Models\PembayaranPelatihan;
use App\Models\SetelanBiaya;
use App\Support\PembayaranOption;
use RuntimeException;

/**
 * Mesin pembayaran biaya pelatihan — pengganti bagian tagihan di Finance.gs.
 *
 * Tiga hal yang dikerjakan di sini, dan sengaja cuma di sini supaya tidak ada
 * dua tempat yang bisa berbeda jawabannya:
 *
 *   1. Menyusun TANGGA TAGIHAN satu siswa dari skema pembayarannya.
 *   2. Mengalokasikan satu uang masuk ke tahap-tahap itu secara berurutan.
 *   3. Menghitung total yang sudah dibayar dan sisanya.
 *
 * Tidak ada kolom "sisa tagihan" yang disimpan. Semuanya dihitung ulang dari
 * ledger `finance_pembayaran_pelatihan` setiap kali dibutuhkan, karena angka
 * ringkasan yang disimpan akan cepat berbeda dari ledgernya dan yang benar
 * selalu ledger.
 */
class PembayaranService
{
    /** @var array<string, SetelanBiaya>|null semua baris setelan, dimuat sekali per request */
    private ?array $baris = null;

    /** @return array<string, SetelanBiaya> */
    private function barisSetelan(): array
    {
        return $this->baris ??= SetelanBiaya::query()->orderBy('created_at')->orderBy('kunci')->get()->keyBy('kunci')->all();
    }

    /**
     * Biaya tambahan buatan Finance (selain tiga kunci inti).
     *
     * @return array<int, SetelanBiaya>
     */
    public function biayaTambahan(): array
    {
        $inti = array_keys(PembayaranOption::setelanCadangan());

        return array_values(array_filter($this->barisSetelan(), fn (SetelanBiaya $s): bool => ! in_array($s->kunci, $inti, true)));
    }

    /**
     * Harga biaya inti untuk satu skema.
     *
     * Baris yang belum punya harga per skema memakai aturan lama: Tanda Jadi
     * dan Uang Seragam berlaku di semua skema, Biaya Keberangkatan hanya
     * Skema 1. Null = tidak berlaku.
     *
     * @param  array<string, float>  $setelan
     */
    private function hargaInti(string $kunci, string $skema, array $setelan): ?float
    {
        $baris = $this->barisSetelan()[$kunci] ?? null;

        if ($baris !== null && $baris->nilai_skema !== null) {
            return $baris->nilaiUntuk($skema);
        }

        if ($kunci === PembayaranOption::KUNCI_BIAYA_KEBERANGKATAN && $skema !== 'Skema 1') {
            return null;
        }

        return $setelan[$kunci];
    }

    /**
     * Nominal global yang berlaku untuk semua siswa.
     *
     * Baris yang belum diisi Finance jatuh ke nilai cadangan, supaya modul
     * yang bergantung padanya tidak mati total. Pemanggil bisa memakai
     * setelanBelumLengkap() untuk mengingatkan Finance di layar.
     *
     * @return array<string, float>
     */
    public function setelan(): array
    {
        $tersimpan = SetelanBiaya::query()->pluck('nilai', 'kunci')->all();

        $hasil = [];

        foreach (PembayaranOption::setelanCadangan() as $kunci => $cadangan) {
            $hasil[$kunci] = (float) ($tersimpan[$kunci] ?? $cadangan);
        }

        return $hasil;
    }

    /**
     * @return array<int, string> kunci setelan yang belum pernah diisi Finance
     */
    public function setelanBelumLengkap(): array
    {
        $ada = SetelanBiaya::query()->pluck('kunci')->all();

        return array_values(array_diff(array_keys(PembayaranOption::setelanCadangan()), $ada));
    }

    /**
     * Tangga tagihan satu siswa, berurutan dari yang harus dibayar lebih dulu.
     *
     * Tahap mana yang berlaku ditentukan skema pembayarannya:
     *
     *   Skema 1 : Tanda Jadi, Uang Seragam, Sisa Biaya Pelatihan, Biaya Keberangkatan
     *   Skema 2 : Tanda Jadi, Uang Seragam, Sisa Biaya Pelatihan
     *   Skema 3 : Tanda Jadi, Uang Seragam
     *
     * Nominal tiap biaya bisa berbeda per skema (Setelan Biaya). Tanda Jadi
     * dan Uang Seragam selalu ditagih; Biaya Keberangkatan dan biaya tambahan
     * hanya ditagih di skema yang harganya diisi. Biaya tambahan disisipkan
     * sebelum Biaya Keberangkatan.
     *
     * Uang Seragam ditagih di semua skema. "Sisa Biaya Pelatihan" adalah biaya
     * pelatihan siswa itu DIKURANGI Tanda Jadi dan Uang Seragam, karena nominal
     * biaya pelatihan di data siswa sudah termasuk keduanya. Kalau hasilnya nol
     * atau minus, tahapnya tidak muncul sama sekali, bukan muncul bernilai nol.
     *
     * @param  array<string, float>|null  $setelan  hasil setelan(), boleh dioper
     *                                              supaya tidak query berulang
     *                                              di dalam perulangan
     * @return array<int, array{jenis: string, jumlah: float}>
     */
    public function tangga(Lead $lead, ?array $setelan = null): array
    {
        $setelan ??= $this->setelan();
        $skema = (string) $lead->skema_pembayaran;

        // Skema kosong/tidak dikenal tetap ditagih Tanda Jadi & Uang Seragam
        // bawaan. Skema 3 boleh dikosongkan di Setelan Biaya: kosong = tidak ditagih.
        $bawaan = fn (string $kunci): float => $skema === 'Skema 3' ? 0.0 : $setelan[$kunci];
        $tandaJadi = $this->hargaInti(PembayaranOption::KUNCI_TANDA_JADI, $skema, $setelan) ?? $bawaan(PembayaranOption::KUNCI_TANDA_JADI);
        $uangSeragam = $this->hargaInti(PembayaranOption::KUNCI_UANG_SERAGAM, $skema, $setelan) ?? $bawaan(PembayaranOption::KUNCI_UANG_SERAGAM);

        $tangga = array_values(array_filter([
            ['jenis' => PembayaranOption::TANDA_JADI, 'jumlah' => $tandaJadi],
            ['jenis' => PembayaranOption::UANG_SERAGAM, 'jumlah' => $uangSeragam],
        ], fn (array $b): bool => $b['jumlah'] > 0));

        // Pembayaran saat Hari Orientasi (Setelan Biaya per skema).
        $orientasi = (float) ($this->hargaInti(PembayaranOption::KUNCI_HARI_ORIENTASI, $skema, $setelan) ?? 0);

        if ($orientasi > 0) {
            $tangga[] = ['jenis' => PembayaranOption::HARI_ORIENTASI, 'jumlah' => $orientasi];
        }

        // Total biaya pelatihan: dari data siswa kalau diisi (aturan lama,
        // Skema 1 & 2), selain itu dari Setelan Biaya per skema. Sisanya
        // setelah Tanda Jadi, Uang Seragam, dan Hari Orientasi jadi tahap
        // "Sisa Biaya Pelatihan".
        $totalSiswa = (float) ($lead->biaya_pelatihan ?? 0);
        $total = $totalSiswa > 0 && in_array($skema, ['Skema 1', 'Skema 2'], true)
            ? $totalSiswa
            : (float) ($this->hargaInti(PembayaranOption::KUNCI_TOTAL_BIAYA_PELATIHAN, $skema, $setelan) ?? 0);

        if ($total > 0) {
            $sisa = max(0.0, $total - $tandaJadi - $uangSeragam - $orientasi);

            if ($sisa > 0) {
                $tangga[] = ['jenis' => PembayaranOption::SISA_BIAYA_PELATIHAN, 'jumlah' => $sisa];
            }
        }

        foreach ($this->biayaTambahan() as $biaya) {
            $harga = $biaya->nilaiUntuk($skema);

            if ($harga !== null && $harga > 0) {
                $tangga[] = ['jenis' => (string) $biaya->nama, 'jumlah' => $harga];
            }
        }

        $keberangkatan = $this->hargaInti(PembayaranOption::KUNCI_BIAYA_KEBERANGKATAN, $skema, $setelan);

        if ($keberangkatan !== null && $keberangkatan > 0) {
            $tangga[] = ['jenis' => PembayaranOption::BIAYA_KEBERANGKATAN, 'jumlah' => $keberangkatan];
        }

        return $tangga;
    }

    /**
     * Pecah satu uang masuk ke tahap-tahap yang belum lunas.
     *
     * Batas tiap tahap dihitung KUMULATIF, bukan per tahap sendiri-sendiri.
     * Tanpa itu, pembayaran kedua akan dianggap mulai dari nol lagi dan tahap
     * yang sudah lunas terisi dua kali.
     *
     * Kelebihan bayar tetap dicatat di tahap terakhir yang berlaku, bukan
     * dibuang diam-diam, supaya jumlah di ledger selalu sama dengan uang yang
     * benar-benar masuk.
     *
     * @param  array<int, array{jenis: string, jumlah: float}>  $tangga
     * @return array<int, array{jenis: string, jumlah: float}>
     */
    public function alokasi(array $tangga, float $sudahDibayar, float $jumlahBaru): array
    {
        $alokasi = [];
        $posisi = $sudahDibayar;
        $sisa = $jumlahBaru;
        $batasAtas = 0.0;

        foreach ($tangga as $tahap) {
            $batasAtas += $tahap['jumlah'];

            if ($sisa <= 0 || $posisi >= $batasAtas) {
                continue;
            }

            $bagian = min($batasAtas - $posisi, $sisa);

            if ($bagian > 0) {
                $alokasi[] = ['jenis' => $tahap['jenis'], 'jumlah' => $bagian];
                $posisi += $bagian;
                $sisa -= $bagian;
            }
        }

        if ($sisa > 0 && $tangga !== []) {
            $jenisTerakhir = $tangga[count($tangga) - 1]['jenis'];

            foreach ($alokasi as $i => $a) {
                if ($a['jenis'] === $jenisTerakhir) {
                    $alokasi[$i]['jumlah'] += $sisa;

                    return $alokasi;
                }
            }

            $alokasi[] = ['jenis' => $jenisTerakhir, 'jumlah' => $sisa];
        }

        return $alokasi;
    }

    public function totalDibayar(int $leadId): float
    {
        return (float) PembayaranPelatihan::query()->milikLead($leadId)->sum('jumlah_bayar');
    }

    /**
     * Total yang sudah dibayar untuk banyak siswa sekaligus.
     *
     * Dipakai halaman daftar supaya tidak satu query per baris.
     *
     * @param  array<int, int>  $leadIds
     * @return array<int, float>
     */
    public function totalDibayarBanyak(array $leadIds): array
    {
        if ($leadIds === []) {
            return [];
        }

        return PembayaranPelatihan::query()
            ->whereIn('lead_id', $leadIds)
            ->groupBy('lead_id')
            ->selectRaw('lead_id, SUM(jumlah_bayar) as total')
            ->pluck('total', 'lead_id')
            ->map(fn ($v): float => (float) $v)
            ->all();
    }

    /**
     * Catat satu uang masuk ke ledger, terpecah sesuai tangga tagihan.
     *
     * Mengembalikan id baris yang dibuat, supaya pemanggil bisa membatalkannya
     * utuh kalau transaksinya belakangan ditolak.
     *
     * @return array<int, int>
     *
     * @throws RuntimeException kalau siswa sudah lunas
     */
    public function catat(Lead $lead, float $jumlah, string $catatan, string $pic, string $metode = PembayaranOption::METODE_TRANSFER): array
    {
        $tangga = $this->tangga($lead);
        $totalTagihan = array_sum(array_column($tangga, 'jumlah'));
        $sudah = $this->totalDibayar($lead->id);

        if ($sudah >= $totalTagihan) {
            throw new RuntimeException("\"{$lead->nama_calon}\" sudah lunas, tidak perlu input pembayaran lagi.");
        }

        $ids = [];

        foreach ($this->alokasi($tangga, $sudah, $jumlah) as $bagian) {
            $baris = PembayaranPelatihan::create([
                'lead_id' => $lead->id,

                // Nama disnapshot di ledger, bukan dibaca lewat relasi. Baris
                // keuangan harus tetap terbaca atas nama yang tercatat saat
                // uangnya masuk.
                'nama_calon' => $lead->nama_calon,

                'jenis_pembayaran' => $bagian['jenis'],
                'jumlah_bayar' => $bagian['jumlah'],
                'metode_bayar' => $metode,
                'catatan' => $catatan,
                'pic' => $pic,
            ]);

            $ids[] = $baris->id;
        }

        return $ids;
    }

    /**
     * Batalkan baris ledger tertentu.
     *
     * @param  array<int, int>  $ids
     */
    public function batalkan(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        PembayaranPelatihan::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function ubahCatatan(array $ids, string $catatan): void
    {
        if ($ids === []) {
            return;
        }

        PembayaranPelatihan::query()->whereIn('id', $ids)->update(['catatan' => $catatan]);
    }

    /**
     * Ringkasan tagihan satu siswa untuk ditampilkan.
     *
     * @param  array<string, float>|null  $setelan
     * @return array{tangga: array<int, array<string, mixed>>, total_tagihan: float, dibayar: float, sisa: float, lunas: bool}
     */
    public function ringkasan(Lead $lead, ?float $dibayar = null, ?array $setelan = null): array
    {
        $tangga = $this->tangga($lead, $setelan);
        $totalTagihan = (float) array_sum(array_column($tangga, 'jumlah'));
        $dibayar ??= $this->totalDibayar($lead->id);

        // Posisi berjalan dipakai menandai tahap mana yang sudah lunas,
        // sebagian, atau belum tersentuh.
        $posisi = $dibayar;
        $rinci = [];

        foreach ($tangga as $tahap) {
            $terisi = max(0.0, min($tahap['jumlah'], $posisi));
            $posisi -= $terisi;

            $rinci[] = [
                'jenis' => $tahap['jenis'],
                'jumlah' => round($tahap['jumlah'], 2),
                'terisi' => round($terisi, 2),
                'lunas' => $terisi >= $tahap['jumlah'] - 0.01,
            ];
        }

        return [
            'tangga' => $rinci,
            'total_tagihan' => round($totalTagihan, 2),
            'dibayar' => round($dibayar, 2),
            'sisa' => round(max(0.0, $totalTagihan - $dibayar), 2),
            'lunas' => $dibayar >= $totalTagihan - 0.01,
        ];
    }
}