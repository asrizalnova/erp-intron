<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Data sumber dropdown GA: kategori barang, satuan, lokasi simpan. */
class GaMasterPilihan extends Model
{
    protected $table = 'ga_master_pilihan';

    /** jenis => [judul, kolom di ga_master_barang_inventaris]. */
    public const JENIS = [
        'kategori' => ['Kategori Barang', 'kategori'],
        'satuan' => ['Satuan', 'satuan'],
        'lokasi' => ['Lokasi Simpan', 'lokasi'],
    ];

    protected $fillable = ['jenis', 'nama', 'keterangan', 'status'];

    /**
     * Pilihan dropdown satu jenis: yang aktif, plus nilai lama yang sedang dipakai
     * (supaya data lama tetap tampil walau pilihannya sudah dinonaktifkan).
     *
     * @return list<array{value: string, label: string}>
     */
    public static function opsi(string $jenis, ?string $tambahan = null): array
    {
        return static::query()->where('jenis', $jenis)->where('status', 'Aktif')->orderBy('nama')->pluck('nama')
            ->when(filled($tambahan), fn ($c) => $c->push($tambahan))
            ->unique()->values()
            ->map(fn ($n) => ['value' => $n, 'label' => $n])->all();
    }

    /** @return list<string> Nama aktif satu jenis (untuk validasi). */
    public static function namaAktif(string $jenis): array
    {
        return static::query()->where('jenis', $jenis)->where('status', 'Aktif')->pluck('nama')->all();
    }
}
