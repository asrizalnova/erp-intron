<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil psikotes calon siswa.
 *
 * Asal data: sheet `Psikotes_HR` di portal Apps Script.
 */
class Psikotes extends Model
{

    protected $table = 'hr_psikotes';

    protected $fillable = [
        'lead_id',
        'nama_calon',
        'kontak',
        'tanggal_psikotes',
        'hasil',
        'catatan',
        'pic',
    ];

    protected function casts(): array
    {
        return ['tanggal_psikotes' => 'date'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /**
     * Apakah ini catatan psikotes TERAKHIR untuk lead-nya?
     *
     * Satu lead bisa dipsikotes lebih dari sekali. Yang menentukan status
     * lead selalu catatan terbaru, jadi hanya catatan itu yang boleh diubah
     * atau memicu pengembalian status saat dihapus.
     */
    public function catatanTerakhir(): bool
    {
        $idTerbaru = static::query()
            ->where('lead_id', $this->lead_id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('id');

        return $idTerbaru === $this->id;
    }

    /**
     * Divisi mana saja yang sudah memproses lead ini lebih lanjut.
     *
     * Dipakai untuk memblokir penghapusan: begitu Finance atau Akademik
     * memakainya, hasil psikotes ini sudah jadi dasar proses berjalan.
     *
     * @return array<int, string>
     */
    public function prosesLanjutan(): array
    {
        $lead = $this->lead;

        if (! $lead) {
            return [];
        }

        $cek = [
            'Pembayaran (Finance)' => fn (): bool => $lead->pembayaran()->exists(),
            'Dana Talang (Finance)' => fn (): bool => $lead->danaTalang()->exists(),
            'Kelengkapan (Administrasi)' => fn (): bool => $lead->kelengkapan()->exists(),
            'Siswa (Akademik)' => fn (): bool => $lead->siswa()->exists(),
        ];

        $ada = [];

        foreach ($cek as $label => $punyaData) {
            if ($punyaData()) {
                $ada[] = $label;
            }
        }

        return $ada;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(
            fn (Builder $q) => $q->where('nama_calon', 'like', $like)->orWhere('kontak', 'like', $like),
        );
    }
}
