<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\LpjLaporan;
use App\Models\RfaItem;
use App\Models\RfaKategoriBiaya;
use App\Models\RfaPengajuan;
use App\Support\LpjOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RfaPengajuan
 */
class RfaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pemilik = mb_strtolower((string) $request->user()?->username) === mb_strtolower((string) $this->username);

        // LPJ yang sudah ditolak tidak menghalangi: pemohon boleh merevisi
        // dan mengajukan ulang, jadi RFA-nya dianggap masih terbuka.
        $lpjAktif = $this->whenLoaded(
            'lpj',
            fn () => $this->lpj->first(fn (LpjLaporan $l): bool => $l->status !== LpjOption::DITOLAK_FINANCE),
            null,
        );

        return [
            'id' => $this->id,
            'form_no' => $this->form_no,
            'nama_proyek' => $this->nama_proyek,
            'alasan_pengajuan' => $this->alasan_pengajuan,
            'kategori_biaya' => $this->kategori_biaya,

            'bank' => $this->bank,
            'nama_rekening' => $this->nama_rekening,
            'nomor_rekening' => $this->nomor_rekening,

            'username' => $this->username,
            'nama_pemohon' => $this->nama_pemohon,
            'divisi' => $this->divisi,

            'status' => $this->status,
            'diajukan' => $this->created_at?->translatedFormat('d M Y'),
            'total' => round($this->total(), 2),

            // Catatan Finance dan Direktur ditampilkan ke pemohon apa adanya.
            // Kalau ditolak, inilah satu-satunya keterangan yang mereka punya.
            'catatan_finance' => $this->finance_diproses_oleh ? $this->catatan_finance : null,
            'diproses_finance' => $this->finance_diproses_oleh
                ? $this->tanggal_finance_diproses?->translatedFormat('d M Y')
                : null,

            'catatan_direktur' => $this->catatan_direktur,
            'diproses_direktur' => $this->tanggal_direktur_diproses?->translatedFormat('d M Y'),

            'catatan_pencairan' => $this->catatan_pencairan,
            'dicairkan' => $this->tanggal_dicairkan?->translatedFormat('d M Y'),

            'bukti_nama' => \App\Support\FilePreview::namaBukti($this->bukti_file_url, $this->bukti_file_nama),

            'items' => $this->whenLoaded('item', fn () => $this->item->map(fn (RfaItem $i): array => [
                'id' => $i->id,
                'nama_item' => $i->nama_item,
                'merek_material' => $i->merek_material,
                'harga_satuan' => $i->harga_satuan,
                'qty' => $i->qty,
                'subtotal' => round($i->subtotal(), 2),
                'tanggal_penggunaan' => $i->tanggal_penggunaan?->format('Y-m-d'),
                'tanggal_penggunaan_tampil' => $i->tanggal_penggunaan?->translatedFormat('d M Y'),
            ])->all(), []),

            // Dihitung di server supaya tombol tidak pernah muncul untuk aksi
            // yang akan ditolak.
            'boleh_ubah' => $pemilik && $this->bisaDiubahPemohon(),

            // Petunjuk untuk pemohon: dana sudah cair, kategorinya perlu LPJ,
            // dan belum ada LPJ aktif.
            'perlu_lpj' => $this->sudahCair() && $this->kategoriPerluLpj() && $lpjAktif === null,
            'status_lpj' => $lpjAktif?->status,
        ];
    }

    /**
     * Kategori lama bisa sudah dihapus dari master. Dianggap perlu LPJ,
     * karena lebih aman menagih laporan yang ternyata tidak wajib daripada
     * melewatkan dana yang seharusnya dilaporkan.
     */
    private function kategoriPerluLpj(): bool
    {
        $kategori = RfaKategoriBiaya::query()->where('nama', $this->kategori_biaya)->first();

        return $kategori === null || $kategori->perluLpj();
    }
}