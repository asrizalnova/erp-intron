<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SuratBiaya;
use App\Models\TandaJadi;
use App\Models\User;
use App\Services\Concerns\KirimEmailNotifikasi;
use App\Support\TandaJadiOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Email seputar calon siswa antara HRD, Finance, dan Marketing.
 *
 *   HRD terbitkan Surat Undangan / Pengumuman Psikotes -> semua staf Marketing
 *   Finance terbitkan Surat Biaya Pelatihan             -> semua staf Marketing
 *   Marketing input Tanda Jadi                          -> Finance (pemegang approve "finance-tanda-jadi")
 *   Finance verifikasi Tanda Jadi (setuju/koreksi/tolak) -> semua staf Marketing
 */
class CalonSiswaNotifier
{
    use KirimEmailNotifikasi;

    /** Kode divisi Marketing di tabel system_divisions. */
    private const DIVISI_MARKETING = 'MKT';

    /**
     * @param  array<string, mixed>  $data  isian form surat (batch, tanggal_psikotes, waktu, metode)
     * @param  Collection<int, array<string, mixed>>  $peserta  nama, daerah
     */
    public function suratPsikotesTerbit(bool $undangan, string $nomor, array $data, Collection $peserta, User $pembuat): void
    {
        $namaSurat = $undangan ? 'Surat Undangan Psikotes' : 'Surat Pengumuman Hasil Psikotes';
        $tanggal = Carbon::parse($data['tanggal_psikotes'])->locale('id')->translatedFormat('l, d F Y');

        $ringkasan = [
            'No. Surat' => $nomor,
            'Batch' => (string) $data['batch'],
            'Tanggal psikotes' => $tanggal,
        ];
        if ($undangan) {
            $ringkasan['Waktu'] = (string) ($data['waktu'] ?? '-');
            $ringkasan['Metode'] = (string) ($data['metode'] ?? '-');
        }
        $ringkasan[$undangan ? 'Jumlah peserta' : 'Jumlah lulus'] = $peserta->count().' orang';

        $this->kirim($this->anggotaDivisi(self::DIVISI_MARKETING), [
            'kategori' => 'Notifikasi Psikotes',
            'judul' => "{$namaSurat} sudah diterbitkan HRD",
            'kode' => (string) $data['batch'],
            'status' => 'Surat Terbit',
            'paragraf' => [
                "HRD (<b>{$this->e($pembuat->name)}</b>) sudah menerbitkan <b>{$namaSurat}</b> untuk <b>{$this->e((string) $data['batch'])}</b> melalui sistem, dengan nomor {$this->e($nomor)}.",
                'Silakan tunggu HR menyampaikan detailnya.',
            ],
            'ringkasan' => $ringkasan,
            'tabel' => $peserta->isEmpty() ? null : [
                'kolom' => ['No', 'Nama calon siswa', 'Daerah'],
                'kanan' => [],
                'baris' => $peserta->values()->map(fn (array $p, int $i) => [
                    (string) ($i + 1),
                    (string) $p['nama'],
                    (string) ($p['daerah'] ?? '-'),
                ])->all(),
                'total' => [],
            ],
            'tombol' => 'Buka Calon Siswa',
            'tautan' => route('marketing.leads.index'),
        ]);
    }

    public function suratBiayaTerbit(SuratBiaya $surat): void
    {
        $peserta = $surat->peserta();
        $ringkasan = [
            'No. Surat' => (string) $surat->nomor_surat,
            'Untuk' => $surat->label(),
            'Pengumuman psikotes' => (string) ($surat->pengumuman?->nomor_surat ?: '-'),
            'Siswa lulus' => count($peserta).' orang'.($peserta ? ': '.implode(', ', $peserta) : ''),
        ];
        if ($surat->batas_bayar) {
            $ringkasan['Batas pembayaran'] = Carbon::parse($surat->batas_bayar)->locale('id')->translatedFormat('d F Y');
        }

        $rincian = $surat->rincian();

        $this->kirim($this->anggotaDivisi(self::DIVISI_MARKETING), [
            'kategori' => 'Notifikasi Surat Biaya',
            'judul' => 'Surat Biaya Pelatihan sudah diterbitkan Finance',
            'kode' => $surat->label(),
            'status' => 'Surat Terbit',
            'paragraf' => [
                "Finance (<b>{$this->e($surat->terbit_nama)}</b>) sudah menerbitkan <b>Surat Biaya Pelatihan</b> untuk siswa yang lulus psikotes <b>{$this->e($surat->label())}</b> melalui sistem, dengan nomor {$this->e($surat->nomor_surat)}.",
                'Silakan tunggu informasi detail dari Finance.',
            ],
            'ringkasan' => $ringkasan,
            'tabel' => $rincian === [] ? null : [
                'kolom' => ['Rincian biaya', 'Jumlah'],
                'kanan' => [1],
                'baris' => array_map(fn (array $b) => [$b['jenis'], $this->rupiah($b['jumlah'])], $rincian),
                'total' => ['Total' => $this->rupiah($surat->total_biaya ?: array_sum(array_column($rincian, 'jumlah')))],
            ],
            'tombol' => 'Buka Surat Biaya',
            'tautan' => route('marketing.surat-biaya.index'),
        ]);
    }

    public function tandaJadiDiinput(TandaJadi $tandaJadi): void
    {
        $this->kirim($this->pemegangApprove('finance-tanda-jadi'), [
            'kategori' => 'Notifikasi Tanda Jadi',
            'judul' => 'Tanda Jadi menunggu verifikasi Finance',
            'kode' => (string) $tandaJadi->nama_calon,
            'status' => 'Menunggu Verifikasi',
            'paragraf' => [
                "Marketing (<b>{$this->e($tandaJadi->diinput_nama)}</b>) sudah menginput <b>Tanda Jadi</b> untuk calon siswa <b>{$this->e($tandaJadi->nama_calon)}</b> sebesar <b>{$this->rupiah($tandaJadi->jumlah)}</b>.",
                'Silakan cocokkan bukti transfer dengan mutasi rekening, lalu verifikasi atau tolak di menu Verifikasi Tanda Jadi.',
            ],
            'ringkasan' => [
                'Calon siswa' => (string) $tandaJadi->nama_calon,
                'Batch' => $tandaJadi->batch ?: '-',
                'Nominal transfer' => $this->rupiah($tandaJadi->jumlah),
                'Tanggal transfer' => $tandaJadi->tanggal_transfer
                    ? Carbon::parse($tandaJadi->tanggal_transfer)->locale('id')->translatedFormat('d F Y')
                    : '-',
                'Diinput oleh' => (string) $tandaJadi->diinput_nama,
            ],
            'tabel' => null,
            'tombol' => 'Buka Verifikasi Tanda Jadi',
            'tautan' => route('finance.tanda-jadi.index'),
        ]);
    }

    /**
     * Hasil verifikasi Finance atas input Tanda Jadi, ke semua staf Marketing.
     */
    public function tandaJadiDiverifikasi(TandaJadi $tj, string $aksi): void
    {
        $dikoreksi = $aksi === TandaJadiOption::AKSI_KOREKSI;
        $ditolak = $aksi === TandaJadiOption::AKSI_TOLAK;

        $judul = match (true) {
            $ditolak => 'Tanda Jadi DITOLAK Finance',
            $dikoreksi => 'Tanda Jadi terverifikasi dengan koreksi nominal',
            default => 'Tanda Jadi terverifikasi Finance',
        };

        $hasil = match (true) {
            $ditolak => '<b>DITOLAK</b>. Pencatatan pembayarannya otomatis dibatalkan; silakan periksa catatan Finance lalu input ulang dengan data yang benar.',
            $dikoreksi => 'sudah <b>TERVERIFIKASI</b>, tetapi nominalnya <b>dikoreksi</b> oleh Finance dari '.$this->rupiah($tj->jumlah_diajukan).' menjadi <b>'.$this->rupiah($tj->jumlah).'</b>.',
            default => 'sudah <b>TERVERIFIKASI</b>. Nominal dan bukti transfernya sesuai.',
        };

        $ringkasan = [
            'Calon siswa' => (string) $tj->nama_calon,
            'Batch' => $tj->batch ?: '-',
            'Nominal diinput' => $this->rupiah($tj->jumlah_diajukan),
        ];
        if ($dikoreksi) {
            $ringkasan['Nominal setelah koreksi'] = $this->rupiah($tj->jumlah);
        }
        $ringkasan += [
            'Tanggal transfer' => $tj->tanggal_transfer ? Carbon::parse($tj->tanggal_transfer)->locale('id')->translatedFormat('d F Y') : '-',
            'Diinput oleh' => (string) $tj->diinput_nama,
            'Diverifikasi oleh' => (string) $tj->verif_nama,
        ];

        $this->kirim($this->anggotaDivisi(self::DIVISI_MARKETING), [
            'kategori' => 'Notifikasi Tanda Jadi',
            'judul' => $judul,
            'kode' => (string) $tj->nama_calon,
            'status' => $ditolak ? TandaJadiOption::DITOLAK : TandaJadiOption::TERVERIFIKASI,
            'paragraf' => [
                "Finance (<b>{$this->e($tj->verif_nama)}</b>) sudah memverifikasi Tanda Jadi calon siswa <b>{$this->e($tj->nama_calon)}</b>. Hasilnya: {$hasil}",
                filled($tj->catatan_finance) ? 'Catatan Finance: <i>'.$this->e($tj->catatan_finance).'</i>' : null,
            ],
            'ringkasan' => $ringkasan,
            'tabel' => null,
            'tombol' => 'Buka Tanda Jadi',
            'tautan' => route('marketing.tanda-jadi.index'),
        ]);
    }

    private function rupiah(float|int|string|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }
}
