<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data sumber GA untuk dropdown: kategori barang, satuan, lokasi simpan.
 * Diisi daftar awal + nilai yang sudah terpakai di barang inventaris.
 */
return new class extends Migration
{
    private const AWAL = [
        'kategori' => ['ATK', 'Kebersihan', 'Dapur & Pantry', 'Elektronik', 'Perlengkapan Kelas', 'Lainnya'],
        'satuan' => ['pcs', 'unit', 'set', 'box', 'pak', 'rim', 'lusin', 'roll', 'botol', 'liter', 'kg'],
        'lokasi' => ['Gudang', 'Lemari ATK', 'Pantry', 'Ruang Kelas', 'Resepsionis'],
    ];

    public function up(): void
    {
        Schema::create('ga_master_pilihan', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 20); // kategori / satuan / lokasi
            $t->string('nama', 100);
            $t->string('keterangan', 255)->nullable();
            $t->string('status', 20)->default('Aktif');
            $t->timestamps();
            $t->unique(['jenis', 'nama']);
        });

        $kolom = ['kategori' => 'kategori', 'satuan' => 'satuan', 'lokasi' => 'lokasi'];
        foreach (self::AWAL as $jenis => $daftar) {
            $terpakai = DB::table('ga_master_barang_inventaris')->whereNotNull($kolom[$jenis])->distinct()->pluck($kolom[$jenis])->all();
            foreach (array_unique([...$daftar, ...$terpakai]) as $nama) {
                DB::table('ga_master_pilihan')->insertOrIgnore(['jenis' => $jenis, 'nama' => $nama, 'status' => 'Aktif', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ga_master_pilihan');
    }
};
