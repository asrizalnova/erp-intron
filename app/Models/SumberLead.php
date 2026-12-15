<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\MarketingOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Master sumber leads (Facebook, Instagram, TikTok, dan seterusnya).
 *
 * Asal data: sheet `SumberLeads_Marketing`.
 *
 * Kolom `leads.sumber` menyimpan NAMA sumber sebagai teks, bukan foreign key.
 * Itu disengaja dan mengikuti portal lama: nama sumber ikut berubah di semua
 * lead ketika di-rename (lihat SumberLeadController::update), tapi data lead
 * tetap utuh kalau sumbernya dihapus. Karena itu pola yang dipakai adalah
 * "nonaktifkan, bukan hapus".
 */
class SumberLead extends Model
{

    protected $table = 'marketing_sumber_leads';

    protected $fillable = ['nama', 'status'];

    public const AKTIF = 'Aktif';

    public const NONAKTIF = 'Nonaktif';

    /**
     * Sumber bawaan yang dikunci: tidak bisa diubah nama, dinonaktifkan,
     * atau dihapus, karena dipakai sebagai nilai jatuh-tempo saat sumber
     * sebuah lead tidak dikenali.
     */
    public function terkunci(): bool
    {
        return $this->nama === MarketingOption::SUMBER_DEFAULT;
    }

    public function dipakaiOlehLead(): int
    {
        return Lead::where('sumber', $this->nama)->count();
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', self::AKTIF);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return blank($term) ? $query : $query->where('nama', 'like', '%'.$term.'%');
    }
}
