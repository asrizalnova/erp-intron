<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\LpjOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Laporan pertanggungjawaban penggunaan dana RFA.
 *
 * Asal data: sheet `LPJ_Laporan` di Apps Script.
 *
 * Satu laporan menempel pada satu RFA yang dananya SUDAH cair. Satu RFA
 * hanya boleh punya satu laporan aktif; laporan yang ditolak tidak
 * menghalangi, karena yang ditolak memang dimaksudkan untuk direvisi dan
 * diajukan ulang, bukan diganti laporan baru.
 *
 * `nama_pelapor` dan `divisi` snapshot saat melapor, bukan relasi, dengan
 * alasan yang sama seperti di RFA.
 */
class LpjLaporan extends Model
{
    protected $table = 'finance_lpj_laporan';

    protected $fillable = [
        'rfa_pengajuan_id',
        'username',
        'nama_pelapor',
        'divisi',
        'status',
        'tanggal_finance_diproses',
        'finance_diproses_oleh',
        'catatan_finance',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_finance_diproses' => 'datetime',
        ];
    }

    public function rfa(): BelongsTo
    {
        return $this->belongsTo(RfaPengajuan::class, 'rfa_pengajuan_id');
    }

    public function item(): HasMany
    {
        return $this->hasMany(LpjItem::class, 'lpj_laporan_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeMilik(Builder $query, string $username): Builder
    {
        return $query->whereRaw('LOWER(username) = ?', [mb_strtolower($username)]);
    }

    /**
     * Laporan yang masih "memegang" RFA-nya: apa pun kecuali yang ditolak.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', '!=', LpjOption::DITOLAK_FINANCE);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $like = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('nama_pelapor', 'like', $like)
                ->orWhereHas('rfa', function (Builder $r) use ($like): void {
                    $r->where('nama_proyek', 'like', $like)->orWhere('form_no', 'like', $like);
                });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Total yang benar-benar dibelanjakan.
     *
     * Baris Pengembalian TIDAK dihitung di sini: itu dana yang dikirim balik,
     * bukan dipakai. Kalau digabung, dana cair akan terbaca habis terpakai
     * padahal sebagiannya kembali ke perusahaan.
     */
    public function totalPengeluaran(): float
    {
        return (float) $this->item
            ->where('jenis', LpjOption::PENGELUARAN)
            ->sum('nominal');
    }

    public function totalPengembalian(): float
    {
        return (float) $this->item
            ->where('jenis', LpjOption::PENGEMBALIAN)
            ->sum('nominal');
    }

    /**
     * Selisih antara dana yang cair dan yang dipertanggungjawabkan.
     *
     * Positif berarti masih ada dana yang belum dilaporkan, negatif berarti
     * pengeluaran melebihi dana yang diterima. Keduanya bukan error, cuma
     * angka yang perlu dilihat Finance.
     */
    public function selisih(float $danaCair): float
    {
        return $danaCair - $this->totalPengeluaran() - $this->totalPengembalian();
    }

    /**
     * Pelapor boleh merevisi selama Finance belum menyetujui.
     *
     * Dua status masuk: yang masih menunggu review (koreksi sebelum dilihat)
     * dan yang ditolak (revisi lalu ajukan ulang). Yang sudah Disetujui
     * terkunci, karena itu sudah jadi catatan resmi penggunaan dana.
     */
    public function bisaDiubahPelapor(): bool
    {
        return in_array($this->status, [LpjOption::MENUNGGU_REVIEW, LpjOption::DITOLAK_FINANCE], true);
    }

    public function ditolak(): bool
    {
        return $this->status === LpjOption::DITOLAK_FINANCE;
    }
}