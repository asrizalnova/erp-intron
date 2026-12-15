<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Penomoran — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // kode_dokumen  <-  sheet `KodeDokumen_Penomoran`  (Master kode dokumen untuk penomoran surat)
        Schema::create('penomoran_kode_dokumen', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 50);
            $t->string('nama', 150);
            $t->string('status', 50);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kode']);
            $t->index('status');
        });

        // arsip_surat  <-  sheet `ArsipSurat_Log`  (Arsip surat yang pernah di-generate)
        Schema::create('penomoran_arsip_surat', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 50);
            $t->string('nomor', 50);
            $t->string('batch', 50);
            $t->date('tanggal_surat');
            $t->longText('params');
            $t->uuid('file_id');
            $t->string('nama_file', 255);
            $t->string('pembuat_username', 150);
            $t->string('pembuat_nama', 150);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('jenis');
            $t->index('batch');
        });

        // penomoran_counter  <-  sheet `PenomoranCounter`  (Counter nomor dokumen per kode per bulan per tahun)
        Schema::create('penomoran_counter', function (Blueprint $t) {
            $t->id();
            $t->string('kode_dokumen', 50);
            $t->string('bulan', 50);
            $t->string('tahun', 50);
            $t->integer('counter_terakhir');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kode_dokumen', 'bulan', 'tahun']);
        });

        // penomoran_log  <-  sheet `PenomoranLog`  (Log nomor dokumen yang sudah terpakai)
        Schema::create('penomoran_log', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_lengkap', 50);
            $t->string('kode_dokumen', 50);
            $t->string('kode_jabatan', 50);
            $t->string('kode_staf', 50);
            $t->string('username', 150);
            $t->string('nama', 150);
            $t->string('divisi', 50);
            $t->string('modul', 50);
            $t->uuid('referensi_id');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['nomor_lengkap']);
            $t->index('kode_dokumen');
            $t->index('username');
            $t->index('modul');
            $t->index('referensi_id');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('penomoran_log');
        Schema::dropIfExists('penomoran_counter');
        Schema::dropIfExists('penomoran_arsip_surat');
        Schema::dropIfExists('penomoran_kode_dokumen');
    }
};
