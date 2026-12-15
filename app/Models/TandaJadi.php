<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\TandaJadiOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Input pembayaran Tanda Jadi oleh Marketing, menunggu verifikasi Finance.
 *
 * Asal data: sheet `TandaJadi_Marketing`.
 *
 * Perlu dicatat: begitu Marketing menyimpan, uangnya LANGSUNG masuk ledger
 * `finance_pembayaran_pelatihan`, sebelum Finance memverifikasi. Itu
 * disengaja dan dibawa dari portal lama: gerbang Administrasi dan Akademik
 * terbuka berdasarkan ledger, dan menahannya sampai Finance sempat memeriksa
 * akan menghambat siswa yang sudah benar-benar membayar. Kalau Finance
 * menolak, baris ledgernya dibatalkan dan gerbangnya tertutup lagi.
 *
 * `pembayaran_ids` menyimpan id baris ledger yang dibuat input ini, dipisah
 * koma. Satu input bisa menghasilkan beberapa baris kalau nominalnya melewati
 * batas tahap. Disimpan supaya penolakan bisa membatalkan persis baris yang
 * dibuat input ini, bukan menebak dari nominal.
 *
 * `bukti_file_id` menyimpan NAMA BERKAS di disk privat, bukan id Drive.
 * Path lengkapnya tanda-jadi-bukti/{id}/{bukti_file_id}. Nama kolomnya
 * warisan portal lama dan lebarnya cuma 36 karakter, jadi yang muat hanya
 * nama berkasnya.
 */
class TandaJadi extends Model
{
    protected $table = 'marketing_tanda_jadi';

    protected $fillable = [
        'lead_id',
        'nama_calon',
        'batch',
        'jumlah_diajukan',
        'jumlah',
        'tanggal_transfer',
        'bukti_file_id',
        'nama_file_bukti',
        'diinput_oleh',
        'diinput_nama',
        'status',
        'pembayaran_ids',
        'verif_oleh',
        'verif_nama',
        'tanggal_verif',
        'catatan_finance',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_diajukan' => 'float',
            'jumlah' => 'float',
            'tanggal_transfer' => 'date',
            'tanggal_verif' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', TandaJadiOption::MENUNGGU);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $like = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('nama_calon', 'like', $like)->orWhere('batch', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    public function menunggu(): bool
    {
        return $this->status === TandaJadiOption::MENUNGGU;
    }

    public function ditolak(): bool
    {
        return $this->status === TandaJadiOption::DITOLAK;
    }

    public function punyaBukti(): bool
    {
        return filled($this->bukti_file_id);
    }

    /** Path berkas bukti di disk privat. */
    public function pathBukti(): ?string
    {
        return $this->punyaBukti() ? "tanda-jadi-bukti/{$this->id}/{$this->bukti_file_id}" : null;
    }

    /**
     * Id baris ledger yang dibuat input ini.
     *
     * @return array<int, int>
     */
    public function pembayaranIds(): array
    {
        if (blank($this->pembayaran_ids)) {
            return [];
        }

        return array_values(array_filter(array_map(
            'intval',
            explode(',', (string) $this->pembayaran_ids),
        )));
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function setPembayaranIds(array $ids): void
    {
        $this->pembayaran_ids = $ids === [] ? null : implode(',', $ids);
    }
}