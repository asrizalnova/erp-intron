<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LpjItem;
use App\Models\LpjLaporan;
use App\Models\RfaItem;
use App\Models\RfaPengajuan;
use App\Models\User;
use App\Services\Concerns\KirimEmailNotifikasi;
use Illuminate\Support\Collection;

/**
 * Email pemberitahuan alur RFA dan LPJ.
 *
 *   RFA diajukan            -> Finance  (perlu review Finance)
 *   RFA di-ACC Finance      -> Direktur (perlu persetujuan Direktur)
 *   RFA disetujui Direktur  -> pengaju (menunggu dana dicairkan) + Finance (segera cairkan)
 *   Dana RFA dicairkan      -> pengaju
 *   LPJ diajukan/diajukan ulang -> Finance (perlu review Finance)
 *   LPJ di-ACC Finance      -> pelapor + Direktur (dengan PDF laporan LPJ terlampir)
 *
 * "Finance" dan "Direktur" diambil dari Hak Akses (pemegang approve menu
 * rfa-finance / lpj-finance / rfa-direktur), bukan nama role, jadi kalau
 * Superadmin memberi role lain hak approve, orangnya ikut menerima.
 * Pengiriman (defer, pengirim Superadmin) ada di KirimEmailNotifikasi.
 */
class RfaNotifier
{
    use KirimEmailNotifikasi;

    /*
    |--------------------------------------------------------------------------
    | RFA
    |--------------------------------------------------------------------------
    */

    public function perluReviewFinance(RfaPengajuan $rfa): void
    {
        $this->kirimRfa($this->pemegangApprove('rfa-finance'), $rfa, [
            'judul' => 'RFA menunggu review Finance',
            'paragraf' => [
                "Ada RFA baru dari {$this->pemohon($rfa)} yang menunggu <b>review Finance</b>.",
                'Silakan periksa rincian di bawah, lalu ACC atau tolak pengajuan ini.',
            ],
            'tombol' => 'Buka Review RFA',
            'tautan' => route('rfa.review.index'),
        ]);
    }

    public function perluPersetujuanDirektur(RfaPengajuan $rfa): void
    {
        $this->kirimRfa($this->pemegangApprove('rfa-direktur'), $rfa, [
            'judul' => 'RFA perlu persetujuan Direktur',
            'paragraf' => [
                "RFA dari {$this->pemohon($rfa)} sudah di-ACC Finance dan sekarang <b>menunggu persetujuan Direktur</b>.",
                $this->catatan('Catatan Finance', $rfa->catatan_finance),
            ],
            'tombol' => 'Buka Persetujuan RFA',
            'tautan' => route('rfa.direktur.index'),
        ]);
    }

    public function disetujuiDirektur(RfaPengajuan $rfa): void
    {
        $this->kirimRfa($this->akun($rfa->username), $rfa, [
            'judul' => 'RFA disetujui, menunggu pencairan dana',
            'paragraf' => [
                "RFA <b>\"{$this->e($rfa->nama_proyek)}\"</b> (No. {$this->e($rfa->form_no)}) yang Anda ajukan sudah <b>DISETUJUI Direktur</b>.",
                $this->catatan('Catatan Direktur', $rfa->catatan_direktur),
                'Dana akan dicairkan oleh Finance. Anda akan mendapat email lagi begitu dana sudah ditransfer.',
            ],
            'tombol' => 'Buka RFA Saya',
            'tautan' => route('rfa.saya.index'),
        ]);

        $this->kirimRfa($this->pemegangApprove('rfa-finance'), $rfa, [
            'judul' => 'RFA disetujui Direktur, segera cairkan dana',
            'paragraf' => [
                "RFA dari {$this->pemohon($rfa)} sudah <b>DISETUJUI Direktur</b> dan menunggu <b>pencairan dana</b>.",
                $this->catatan('Catatan Direktur', $rfa->catatan_direktur),
                "Silakan transfer dana ke rekening {$this->e($rfa->bank)} {$this->e($rfa->nomor_rekening)} a.n. {$this->e($rfa->nama_rekening)}, lalu tandai <b>Dana Dicairkan</b> di menu Review RFA.",
            ],
            'tombol' => 'Buka Review RFA',
            'tautan' => route('rfa.review.index'),
        ]);
    }

    public function danaDicairkan(RfaPengajuan $rfa): void
    {
        $this->kirimRfa($this->akun($rfa->username), $rfa, [
            'judul' => 'Dana RFA sudah dicairkan',
            'paragraf' => [
                "Dana untuk RFA <b>\"{$this->e($rfa->nama_proyek)}\"</b> (No. {$this->e($rfa->form_no)}) sudah <b>DICAIRKAN</b> oleh Finance ke rekening {$this->e($rfa->bank)} a.n. {$this->e($rfa->nama_rekening)} ({$this->e($rfa->nomor_rekening)}).",
                $this->catatan('Catatan pencairan', $rfa->catatan_pencairan),
                'Jangan lupa membuat LPJ setelah dana digunakan.',
            ],
            'tombol' => 'Buka RFA Saya',
            'tautan' => route('rfa.saya.index'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | LPJ
    |--------------------------------------------------------------------------
    */

    /**
     * LPJ baru diajukan, atau diajukan ulang setelah ditolak.
     */
    public function lpjPerluReviewFinance(LpjLaporan $lpj, bool $diajukanUlang = false): void
    {
        $rfa = $lpj->rfa;

        $this->kirimLpj($this->pemegangApprove('lpj-finance'), $lpj, [
            'judul' => $diajukanUlang ? 'LPJ revisi menunggu review Finance' : 'LPJ menunggu review Finance',
            'paragraf' => [
                ($diajukanUlang ? 'LPJ yang sudah direvisi' : 'Ada LPJ baru')
                    ." dari {$this->pelapor($lpj)} untuk RFA <b>\"{$this->e($rfa?->nama_proyek)}\"</b> (No. {$this->e($rfa?->form_no)}) yang menunggu <b>review Finance</b>.",
                'Silakan cocokkan rincian dan bukti penggunaan dana, lalu ACC atau kembalikan untuk direvisi.',
            ],
            'tombol' => 'Buka Review LPJ',
            'tautan' => route('lpj.review.index'),
        ]);
    }

    /**
     * @param  (callable(): array<string, string>)|null  $laporanPdf  nama berkas => isi PDF, dilampirkan ke email Direktur
     */
    public function lpjDisetujui(LpjLaporan $lpj, ?callable $laporanPdf = null): void
    {
        $rfa = $lpj->rfa;
        $nama = "<b>\"{$this->e($rfa?->nama_proyek)}\"</b> (No. {$this->e($rfa?->form_no)})";

        $this->kirimLpj($this->akun($lpj->username), $lpj, [
            'judul' => 'LPJ disetujui Finance',
            'paragraf' => [
                "LPJ untuk RFA {$nama} yang Anda laporkan sudah <b>DISETUJUI Finance</b>.",
                $this->catatan('Catatan Finance', $lpj->catatan_finance),
                'Laporan ini sekarang menjadi catatan resmi penggunaan dana dan tidak bisa diubah lagi.',
            ],
            'tombol' => 'Buka LPJ Saya',
            'tautan' => route('lpj.saya.index'),
        ]);

        $this->kirimLpj($this->pemegangApprove('rfa-direktur'), $lpj, [
            'judul' => 'Laporan LPJ disetujui Finance',
            'paragraf' => [
                "Laporan pertanggungjawaban (LPJ) dari {$this->pelapor($lpj)} untuk RFA {$nama} sudah <b>DISETUJUI Finance</b>.",
                $this->catatan('Catatan Finance', $lpj->catatan_finance),
                $laporanPdf ? 'Laporan LPJ lengkap beserta bukti penggunaan dana terlampir dalam bentuk PDF.' : null,
                'Pemberitahuan ini untuk informasi; tidak ada tindakan yang diperlukan.',
            ],
            'lampiran' => $laporanPdf,
            'tombol' => 'Buka Persetujuan RFA',
            'tautan' => route('rfa.direktur.index'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Penyusun isi
    |--------------------------------------------------------------------------
    */

    /**
     * @param  Collection<int, User>  $penerima
     * @param  array{judul: string, paragraf: array<int, string|null>, tombol: string, tautan: string}  $isi
     */
    private function kirimRfa(Collection $penerima, RfaPengajuan $rfa, array $isi): void
    {
        $rfa->loadMissing(['item' => fn ($q) => $q->orderBy('id')]);

        $this->kirim($penerima, $isi + [
            'kode' => $rfa->form_no,
            'status' => $rfa->status,
            'ringkasan' => [
                'No. RFA' => $rfa->form_no,
                'Judul' => $rfa->nama_proyek,
                'Pengaju' => $this->namaPeran($rfa->nama_pemohon, $this->peranAkun($rfa->username)),
                'Kategori biaya' => $rfa->kategori_biaya ?: '-',
                'Alasan' => $rfa->alasan_pengajuan ?: '-',
                'Rekening tujuan' => trim("{$rfa->bank} · {$rfa->nomor_rekening} a.n. {$rfa->nama_rekening}"),
            ],
            'tabel' => $rfa->item->isEmpty() ? null : [
                'kolom' => ['Item', 'Qty', 'Harga', 'Subtotal'],
                'kanan' => [1, 2, 3],
                'baris' => $rfa->item->map(fn (RfaItem $i) => [
                    $i->nama_item.($i->merek_material ? " ({$i->merek_material})" : ''),
                    rtrim(rtrim(number_format((float) $i->qty, 2, ',', '.'), '0'), ','),
                    $this->rupiah($i->harga_satuan),
                    $this->rupiah($i->subtotal()),
                ])->all(),
                'total' => ['Total' => $this->rupiah($rfa->total())],
            ],
        ]);
    }

    /**
     * @param  Collection<int, User>  $penerima
     * @param  array{judul: string, paragraf: array<int, string|null>, tombol: string, tautan: string}  $isi
     */
    private function kirimLpj(Collection $penerima, LpjLaporan $lpj, array $isi): void
    {
        $lpj->loadMissing(['item' => fn ($q) => $q->orderBy('id'), 'rfa.item']);
        $rfa = $lpj->rfa;
        $danaCair = $rfa?->total() ?? 0.0;

        $total = [
            'Total pengeluaran' => $this->rupiah($lpj->totalPengeluaran()),
        ];
        if ($lpj->totalPengembalian() > 0) {
            $total['Dana dikembalikan'] = $this->rupiah($lpj->totalPengembalian());
        }
        $total['Selisih dari dana cair'] = $this->rupiah($lpj->selisih($danaCair));

        $this->kirim($penerima, $isi + [
            'kode' => 'LPJ '.($rfa?->form_no ?? '#'.$lpj->id),
            'status' => $lpj->status,
            'ringkasan' => [
                'No. RFA' => $rfa?->form_no ?? '-',
                'Judul RFA' => $rfa?->nama_proyek ?? '-',
                'Pelapor' => $this->namaPeran($lpj->nama_pelapor, $this->peranAkun($lpj->username)),
                'Dana dicairkan' => $this->rupiah($danaCair),
            ],
            'tabel' => $lpj->item->isEmpty() ? null : [
                'kolom' => ['Tanggal', 'Keterangan', 'Jenis', 'Nominal'],
                'kanan' => [3],
                'baris' => $lpj->item->map(fn (LpjItem $i) => [
                    $i->tanggal_penggunaan ? \Illuminate\Support\Carbon::parse($i->tanggal_penggunaan)->format('d/m/Y') : '-',
                    $i->keterangan.($i->nomor_invoice ? " (Inv. {$i->nomor_invoice})" : ''),
                    (string) $i->jenis,
                    $this->rupiah($i->nominal),
                ])->all(),
                'total' => $total,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Penerima & pengirim
    |--------------------------------------------------------------------------
    */

    /**
     * @return Collection<int, User>
     */
    private function akun(?string $username): Collection
    {
        return User::query()
            ->whereRaw('LOWER(username) = ?', [mb_strtolower((string) $username)])
            ->get(['id', 'name', 'email']);
    }

    private function peranAkun(?string $username): string
    {
        return (string) User::query()
            ->whereRaw('LOWER(username) = ?', [mb_strtolower((string) $username)])
            ->with('role:id,name')
            ->first(['id', 'role_id'])
            ?->role?->name;
    }

    /*
    |--------------------------------------------------------------------------
    | Format
    |--------------------------------------------------------------------------
    */

    private function pemohon(RfaPengajuan $rfa): string
    {
        return "<b>{$this->e($rfa->nama_pemohon)}</b> ({$this->e($this->peranAkun($rfa->username) ?: '-')})";
    }

    private function pelapor(LpjLaporan $lpj): string
    {
        return "<b>{$this->e($lpj->nama_pelapor)}</b> ({$this->e($this->peranAkun($lpj->username) ?: '-')})";
    }

    private function namaPeran(?string $nama, string $peran): string
    {
        return (string) $nama.($peran !== '' ? " ({$peran})" : '');
    }

    private function catatan(string $label, ?string $isi): ?string
    {
        return filled($isi) ? "{$label}: <i>{$this->e($isi)}</i>" : null;
    }

    private function rupiah(float|int|string|null $n): string
    {
        $n = (float) $n;

        return ($n < 0 ? '-' : '').'Rp '.number_format(abs($n), 0, ',', '.');
    }
}
