<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\RfaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengajuan RFA, alur Finance lalu Direktur.
 *
 * Asal data: sheet `RFA_Pengajuan` di Apps Script.
 *
 * `nama_pemohon` dan `divisi` adalah SNAPSHOT saat pengajuan dibuat, bukan
 * relasi ke tabel users. Kalau staf pindah divisi tahun depan, pengajuan
 * lama harus tetap terbaca atas divisi yang membiayainya saat itu.
 *
 * TIDAK ada kolom total di tabel ini. Total selalu dihitung ulang dari
 * baris item, supaya tidak ada dua angka yang bisa berbeda isi.
 */
class RfaPengajuan extends Model
{
    protected $table = 'finance_rfa_pengajuan';

    protected $fillable = [
        'username',
        'nama_pemohon',
        'divisi',
        'nama_proyek',
        'alasan_pengajuan',
        'bank',
        'nama_rekening',
        'nomor_rekening',
        'form_no',
        'status',
        'tanggal_finance_diproses',
        'finance_diproses_oleh',
        'catatan_finance',
        'tanggal_direktur_diproses',
        'direktur_diproses_oleh',
        'catatan_direktur',
        'kategori_biaya',
        'tanggal_dicairkan',
        'dicairkan_oleh',
        'catatan_pencairan',
        'bukti_file_url',
        'bukti_file_nama',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_finance_diproses' => 'datetime',
            'tanggal_direktur_diproses' => 'datetime',
            'tanggal_dicairkan' => 'datetime',
        ];
    }

    public function item(): HasMany
    {
        return $this->hasMany(RfaItem::class, 'rfa_pengajuan_id');
    }

    public function lpj(): HasMany
    {
        return $this->hasMany(LpjLaporan::class, 'rfa_pengajuan_id');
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

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $like = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('nama_proyek', 'like', $like)
                ->orWhere('form_no', 'like', $like)
                ->orWhere('nama_pemohon', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Total nilai pengajuan, dari baris item yang sudah dimuat.
     *
     * Tanpa query tambahan, jadi aman dipanggil di dalam perulangan setelah
     * eager load.
     */
    public function total(): float
    {
        return (float) $this->item->sum(fn (RfaItem $i): float => $i->subtotal());
    }

    /**
     * Pemohon boleh mengubah atau menghapus pengajuannya SELAMA Finance
     * belum menyentuhnya sama sekali.
     *
     * Setelah Finance memproses, pengajuan sudah jadi bahan keputusan orang
     * lain: mengubah isinya akan membuat catatan Finance tidak lagi nyambung
     * dengan apa yang mereka setujui.
     */
    public function bisaDiubahPemohon(): bool
    {
        return $this->status === RfaOption::MENUNGGU_FINANCE;
    }

    public function sudahCair(): bool
    {
        return $this->status === RfaOption::DANA_DICAIRKAN;
    }
}