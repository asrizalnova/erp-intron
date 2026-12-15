<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel GA dibuat oleh create_tabel_ga dengan nama ga_area, ga_aset dan
 * ga_barang_inventaris, sedangkan migration lengkapi_* dan model memakai
 * awalan ga_master_*. Migration ini menyamakan namanya. Aman dijalankan
 * di database yang namanya sudah diganti manual (dilewati kalau sudah sesuai).
 */
return new class extends Migration
{
    private const NAMA = [
        'ga_area' => 'ga_master_area',
        'ga_aset' => 'ga_master_aset',
        'ga_barang_inventaris' => 'ga_master_barang_inventaris',
    ];

    public function up(): void
    {
        foreach (self::NAMA as $lama => $baru) {
            if (Schema::hasTable($lama) && ! Schema::hasTable($baru)) {
                Schema::rename($lama, $baru);
            }
        }
    }

    public function down(): void
    {
        foreach (self::NAMA as $lama => $baru) {
            if (Schema::hasTable($baru) && ! Schema::hasTable($lama)) {
                Schema::rename($baru, $lama);
            }
        }
    }
};