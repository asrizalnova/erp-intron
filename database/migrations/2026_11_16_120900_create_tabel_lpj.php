<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul LPJ — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // lpj_laporan  <-  sheet `LPJ_Laporan`  (Laporan pertanggungjawaban dana RFA)
        Schema::create('finance_lpj_laporan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('rfa_pengajuan_id');
            $t->string('username', 150);
            $t->string('nama_pelapor', 150);
            $t->string('divisi', 50);
            $t->string('status', 50);
            $t->dateTime('tanggal_finance_diproses');
            $t->string('finance_diproses_oleh', 150);
            $t->string('catatan_finance', 100);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('username');
            $t->index('divisi');
            $t->foreign('rfa_pengajuan_id')->references('id')->on('finance_rfa_pengajuan')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // lpj_item  <-  sheet `LPJ_Item`  (Rincian realisasi per laporan LPJ)
        Schema::create('finance_lpj_item', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lpj_laporan_id');
            $t->string('keterangan', 100);
            $t->decimal('nominal', 15, 2);
            $t->date('tanggal_penggunaan')->nullable();
            $t->string('bukti_file_url', 500)->nullable();
            $t->string('bukti_file_nama', 255)->nullable();
            $t->string('jenis', 50);
            $t->string('nomor_invoice', 50)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('lpj_laporan_id')->references('id')->on('finance_lpj_laporan')->cascadeOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('finance_lpj_item');
        Schema::dropIfExists('finance_lpj_laporan');
    }
};
