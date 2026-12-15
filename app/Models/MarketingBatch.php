<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Batch calon siswa ("Batch 1 - Februari 2027"), dikelola Superadmin.
 * Calon siswa menyimpan namanya sebagai teks di marketing_leads.batch.
 */
class MarketingBatch extends Model
{
    protected $table = 'marketing_batch';

    protected $fillable = ['nomor', 'bulan', 'tahun', 'nama', 'status', 'berjalan'];

    protected $casts = ['nomor' => 'integer', 'tahun' => 'integer', 'berjalan' => 'boolean'];

    /** Nama batch berjalan (otomatis dipakai calon siswa baru), atau null. */
    public static function namaBerjalan(): ?string
    {
        return static::query()->aktif()->where('berjalan', true)->value('nama');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'Aktif');
    }

    /** Urut terbaru dulu: tahun, bulan, lalu nomor. */
    public function scopeUrut(Builder $query): Builder
    {
        $bulan = implode(',', array_map(fn ($b) => "'{$b}'", \App\Support\MarketingOption::bulan()));

        return $query->orderByDesc('tahun')->orderByRaw("FIELD(bulan, {$bulan}) DESC")->orderByDesc('nomor');
    }
}
