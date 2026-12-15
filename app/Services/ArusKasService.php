<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DanaTalang;
use App\Models\KasManual;
use App\Models\LpjLaporan;
use App\Models\PembayaranPelatihan;
use App\Models\RfaPengajuan;
use App\Support\LpjOption;
use App\Support\RfaOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Arus Kas — gabungan semua uang masuk & keluar, otomatis dari modul lain
 * ditambah transaksi kas manual.
 *
 *   Masuk  : pembayaran pelatihan siswa, pelunasan dana talang,
 *            pengembalian dana di LPJ yang disetujui, kas manual Masuk.
 *   Keluar : RFA yang dananya sudah dicairkan, dana talangan LPK,
 *            kas manual Keluar.
 *
 * Tidak ada saldo yang disimpan: saldo selalu dihitung ulang dari seluruh
 * transaksi, sama seperti ledger pembayaran.
 */
class ArusKasService
{
    public const MASUK = 'Masuk';

    public const KELUAR = 'Keluar';

    /** Sumber transaksi => label. */
    public const SUMBER = [
        'pembayaran' => 'Pembayaran Pelatihan',
        'dana-talang' => 'Dana Talang',
        'rfa' => 'RFA Dicairkan',
        'lpj' => 'Pengembalian LPJ',
        'manual' => 'Kas Manual',
    ];

    /**
     * Semua transaksi, urut kronologis, lengkap dengan saldo berjalan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function semua(): Collection
    {
        $saldo = 0.0;

        return collect()
            ->concat($this->pembayaran())
            ->concat($this->danaTalang())
            ->concat($this->rfa())
            ->concat($this->lpj())
            ->concat($this->manual())
            ->filter(fn (array $r) => $r['jumlah'] > 0 && $r['waktu'] !== null)
            ->sortBy(fn (array $r) => $r['waktu']->format('YmdHis').'-'.$r['urut'][0].str_pad(substr($r['urut'], 1), 10, '0', STR_PAD_LEFT))
            ->values()
            ->map(function (array $r) use (&$saldo): array {
                $saldo += $r['tipe'] === self::MASUK ? $r['jumlah'] : -$r['jumlah'];

                return [...$r, 'saldo' => round($saldo, 2)];
            });
    }

    /** @return array<int, array<string, mixed>> */
    private function pembayaran(): array
    {
        return PembayaranPelatihan::query()->get()->map(fn (PembayaranPelatihan $p): array => $this->baris(
            'pembayaran', 'p'.$p->id, $p->created_at, self::MASUK, 'Biaya Pelatihan',
            "{$p->jenis_pembayaran} - {$p->nama_calon}", (float) $p->jumlah_bayar,
            $p->nama_calon, $p->metode_bayar, '/finance/pembayaran?cari='.urlencode((string) $p->nama_calon),
        ))->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function danaTalang(): array
    {
        return DanaTalang::query()->get()->map(function (DanaTalang $d): array {
            $talangan = $d->tipe === DanaTalang::TALANGAN;

            return $this->baris(
                'dana-talang', 't'.$d->id, $d->created_at, $talangan ? self::KELUAR : self::MASUK,
                $talangan ? 'Dana Talangan' : 'Pelunasan Dana Talang',
                trim("{$d->tipe} - {$d->nama_calon}".($d->keterangan ? " ({$d->keterangan})" : '')), (float) $d->jumlah,
                $d->nama_calon, $d->metode, '/finance/dana-talang?cari='.urlencode((string) $d->nama_calon),
            );
        })->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function rfa(): array
    {
        return RfaPengajuan::query()
            ->with('item')
            ->where('status', RfaOption::DANA_DICAIRKAN)
            ->get()
            ->map(fn (RfaPengajuan $r): array => $this->baris(
                'rfa', 'r'.$r->id, $r->tanggal_dicairkan ?? $r->updated_at, self::KELUAR, $r->kategori_biaya ?: 'RFA',
                "RFA {$r->form_no} - {$r->nama_proyek}", $r->total(),
                $r->nama_pemohon, 'Transfer Bank', '/rfa/review?cari='.urlencode((string) $r->form_no),
            ))->all();
    }

    /** Pengembalian sisa dana di LPJ yang sudah disetujui Finance. */
    private function lpj(): array
    {
        return LpjLaporan::query()
            ->with(['rfa', 'item'])
            ->where('status', LpjOption::DISETUJUI)
            ->get()
            ->map(fn (LpjLaporan $l): array => $this->baris(
                'lpj', 'l'.$l->id, $l->tanggal_finance_diproses ?? $l->updated_at, self::MASUK, 'Pengembalian LPJ',
                'Pengembalian LPJ '.($l->rfa?->form_no ?? '#'.$l->id).' - '.($l->rfa?->nama_proyek ?? ''), $l->totalPengembalian(),
                $l->nama_pelapor, null, '/lpj/review?cari='.urlencode((string) ($l->rfa?->form_no ?? '')),
            ))->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function manual(): array
    {
        return KasManual::query()->get()->map(fn (KasManual $k): array => [
            ...$this->baris(
                'manual', 'm'.$k->id, $k->tanggal?->copy()->setTimeFrom($k->created_at ?? now()), $k->tipe, $k->kategori,
                $k->keterangan, (float) $k->jumlah, $k->pihak_terkait, $k->metode, null,
            ),
            'manual_id' => $k->id,
            'nomor_invoice' => $k->nomor_invoice,
            'tanggal_input' => $k->tanggal?->format('Y-m-d'),
        ])->all();
    }

    /** @return array<string, mixed> */
    private function baris(
        string $sumber, string $urut, mixed $waktu, string $tipe, ?string $kategori,
        string $keterangan, float $jumlah, ?string $pihak, ?string $metode, ?string $url,
    ): array {
        return [
            'id' => $urut,
            'urut' => $urut,
            'sumber' => $sumber,
            'sumber_label' => self::SUMBER[$sumber],
            'waktu' => $waktu ? Carbon::parse($waktu) : null,
            'tipe' => $tipe,
            'kategori' => $kategori ?: '-',
            'keterangan' => $keterangan,
            'jumlah' => round($jumlah, 2),
            'pihak' => $pihak,
            'metode' => $metode,
            'url' => $url,
            'manual_id' => null,
        ];
    }
}
