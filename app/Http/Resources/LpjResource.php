<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\LpjItem;
use App\Models\LpjLaporan;
use App\Services\PermissionService;
use App\Support\LpjOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LpjLaporan
 */
class LpjResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        $pemilik = mb_strtolower((string) $user?->username) === mb_strtolower((string) $this->username);
        $peninjau = app(PermissionService::class)->allows($user, 'lpj-finance', 'approve');

        $rfa = $this->whenLoaded('rfa');
        $danaCair = $rfa ? round($rfa->total(), 2) : 0.0;

        $pengeluaran = round($this->totalPengeluaran(), 2);
        $pengembalian = round($this->totalPengembalian(), 2);

        return [
            'id' => $this->id,
            'status' => $this->status,
            'username' => $this->username,
            'nama_pelapor' => $this->nama_pelapor,
            'divisi' => $this->divisi,
            'diajukan' => $this->created_at?->translatedFormat('d M Y'),

            // Catatan Finance hanya bermakna kalau sudah ada yang memproses.
            // Kolomnya NOT NULL dan diisi string kosong saat laporan dibuat.
            'catatan_finance' => $this->finance_diproses_oleh ? ($this->catatan_finance ?: null) : null,
            'diproses_finance' => $this->finance_diproses_oleh
                ? $this->tanggal_finance_diproses?->translatedFormat('d M Y')
                : null,

            'rfa' => $rfa ? [
                'id' => $rfa->id,
                'form_no' => $rfa->form_no,
                'nama_proyek' => $rfa->nama_proyek,
                'kategori_biaya' => $rfa->kategori_biaya,
                'dana_cair' => $danaCair,
                'dicairkan' => $rfa->tanggal_dicairkan?->translatedFormat('d M Y'),
            ] : null,

            'total_pengeluaran' => $pengeluaran,
            'total_pengembalian' => $pengembalian,

            // Positif berarti masih ada dana yang belum dilaporkan, negatif
            // berarti belanja melebihi dana yang diterima. Keduanya bukan
            // error, cuma angka yang perlu dilihat Finance.
            'selisih' => round($danaCair - $pengeluaran - $pengembalian, 2),

            'items' => $this->whenLoaded('item', fn () => $this->item->map(fn (LpjItem $i): array => [
                'id' => $i->id,
                'keterangan' => $i->keterangan,
                'nominal' => (float) $i->nominal,
                'jenis' => $i->jenis,
                'pengembalian' => $i->jenis === LpjOption::PENGEMBALIAN,
                'nomor_invoice' => $i->nomor_invoice,
                'tanggal_penggunaan' => $i->tanggal_penggunaan?->format('Y-m-d'),
                'tanggal_penggunaan_tampil' => $i->tanggal_penggunaan?->translatedFormat('d M Y'),
                'punya_bukti' => $i->punyaBukti(),
                'bukti_nama' => $i->namaBukti(),
            ])->all(), []),

            // Dihitung di server supaya tombol tidak pernah muncul untuk aksi
            // yang akan ditolak.
            'boleh_ubah' => $pemilik && $this->bisaDiubahPelapor(),
            'boleh_tinjau' => $peninjau && $this->status === LpjOption::MENUNGGU_REVIEW,
            'boleh_sentuh_baris' => $peninjau || ($pemilik && $this->bisaDiubahPelapor()),
            'ditolak' => $this->ditolak(),
        ];
    }
}