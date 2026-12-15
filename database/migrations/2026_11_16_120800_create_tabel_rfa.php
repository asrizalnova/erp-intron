<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul RFA — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // rfa_kategori_biaya  <-  sheet `KategoriBiaya_RFA`  (Master kategori biaya RFA (OPEX/CAPEX))
        Schema::create('finance_kategori_biaya_rfa', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150);
            $t->string('tipe', 50);
            $t->string('status', 50);
            $t->string('perlu_lpj', 10)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('tipe');
        });

        // rfa_pengajuan  <-  sheet `RFA_Pengajuan`  (Pengajuan RFA, alur Finance lalu Direktur)
        Schema::create('finance_rfa_pengajuan', function (Blueprint $t) {
            $t->id();
            $t->string('username', 150);
            $t->string('nama_pemohon', 150);
            $t->string('divisi', 50);
            $t->string('nama_proyek', 255);
            $t->text('alasan_pengajuan');
            $t->string('bank', 100);
            $t->string('nama_rekening', 150);
            $t->string('nomor_rekening', 150);
            $t->string('form_no', 100);
            $t->string('status', 50);
            $t->dateTime('tanggal_finance_diproses');
            $t->string('finance_diproses_oleh', 150);
            $t->string('catatan_finance', 100)->nullable();
            $t->dateTime('tanggal_direktur_diproses')->nullable();
            $t->string('direktur_diproses_oleh', 150)->nullable();
            $t->text('catatan_direktur')->nullable();
            $t->string('kategori_biaya', 100);
            $t->dateTime('tanggal_dicairkan')->nullable();
            $t->string('dicairkan_oleh', 150)->nullable();
            $t->string('catatan_pencairan', 100)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['form_no']);
            $t->index('status');
            $t->index('username');
            $t->index('divisi');
            $t->index('kategori_biaya');
            $t->index('form_no');
        });

        // rfa_item  <-  sheet `RFA_Item`  (Rincian item per pengajuan RFA)
        Schema::create('finance_rfa_item', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('rfa_pengajuan_id');
            $t->string('nama_item', 150);
            $t->string('merek_material', 100)->nullable();
            $t->decimal('harga_satuan', 15, 2);
            $t->integer('qty');
            $t->date('tanggal_penggunaan');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('rfa_pengajuan_id')->references('id')->on('finance_rfa_pengajuan')->cascadeOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('finance_rfa_item');
        Schema::dropIfExists('finance_rfa_pengajuan');
        Schema::dropIfExists('finance_kategori_biaya_rfa');
    }
};
