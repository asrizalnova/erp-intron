<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Finance — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // kategori_kas_manual  <-  sheet `KategoriKasManual_Finance`  (Master kategori transaksi kas manual)
        Schema::create('finance_kategori_kas_manual', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150);
            $t->string('berlaku_untuk', 50);
            $t->string('status', 50);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('berlaku_untuk');
        });

        // setelan_biaya  <-  sheet `SetelanBiaya_Finance`  (Setelan nominal Tanda Jadi / Uang Seragam / Biaya Keberangkatan)
        Schema::create('finance_setelan_biaya', function (Blueprint $t) {
            $t->string('kunci', 50);
            $t->decimal('nilai', 15, 2);
            $t->string('diupdate_oleh', 150);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->primary('kunci');
        });

        // pembayaran_job_matching  <-  sheet `Pembayaran_JobMatching`  (Invoice & pembayaran job matching, 1 baris per kandidat)
        Schema::create('jobmatching_pembayaran', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('kandidat_id');
            $t->date('tanggal_invoice')->nullable();
            $t->date('tanggal_dibayar')->nullable();
            $t->text('catatan')->nullable();
            $t->string('diupdate_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kandidat_id']);
            $t->foreign('kandidat_id')->references('id')->on('jobmatching_kandidat')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // pembayaran_pelatihan  <-  sheet `Pembayaran_Finance`  (Ledger pembayaran biaya pelatihan siswa)
        Schema::create('finance_pembayaran_pelatihan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lead_id');
            $t->string('nama_calon', 150)->nullable();
            $t->string('jenis_pembayaran', 50)->nullable();
            $t->decimal('jumlah_bayar', 15, 2)->nullable();
            $t->string('metode_bayar', 50)->nullable();
            $t->text('catatan')->nullable();
            $t->string('pic', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('jenis_pembayaran');
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // dana_talang  <-  sheet `DanaTalang_Finance`  (Ledger dana talangan LPK per siswa)
        Schema::create('finance_dana_talang', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lead_id');
            $t->string('nama_calon', 150)->nullable();
            $t->string('tipe', 50)->nullable();
            $t->decimal('jumlah', 15, 2)->nullable();
            $t->string('metode', 50)->nullable();
            $t->text('keterangan')->nullable();
            $t->string('pic', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('tipe');
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // kas_manual  <-  sheet `KasManual_Finance`  (Ledger transaksi kas manual (gaji, listrik, dst))
        Schema::create('finance_kas_manual', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('tipe', 50);
            $t->string('kategori', 100);
            $t->string('keterangan', 100);
            $t->decimal('jumlah', 15, 2);
            $t->string('metode', 50);
            $t->string('pic', 150);
            $t->string('pihak_terkait', 150)->nullable();
            $t->string('nomor_invoice', 50)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('tipe');
            $t->index('kategori');
        });

        // surat_biaya  <-  sheet `SuratBiaya_Finance`  (Log surat pemberitahuan biaya pelatihan)
        Schema::create('finance_surat_biaya', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_surat', 50)->nullable();
            $t->unsignedBigInteger('surat_hasil_psikotes_id')->nullable();
            $t->string('batch', 50)->nullable();
            $t->decimal('total_biaya', 15, 2)->nullable();
            $t->decimal('dp', 15, 2)->nullable();
            $t->decimal('orientasi', 15, 2)->nullable();
            $t->decimal('sisa', 15, 2)->nullable();
            $t->string('nama_rekening', 150)->nullable();
            $t->string('bank', 100)->nullable();
            $t->string('nomor_rekening', 150)->nullable();
            $t->date('tanggal_surat')->nullable();
            $t->string('pembuat_username', 150)->nullable();
            $t->string('pembuat_nama', 150)->nullable();
            $t->string('penandatangan', 150)->nullable();
            $t->string('jabatan', 100)->nullable();
            $t->string('terkirim_oleh', 150)->nullable();
            $t->dateTime('tanggal_terkirim')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('surat_hasil_psikotes_id')->references('id')->on('hr_surat_hasil_psikotes')->nullOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('finance_surat_biaya');
        Schema::dropIfExists('finance_kas_manual');
        Schema::dropIfExists('finance_dana_talang');
        Schema::dropIfExists('finance_pembayaran_pelatihan');
        Schema::dropIfExists('jobmatching_pembayaran');
        Schema::dropIfExists('finance_setelan_biaya');
        Schema::dropIfExists('finance_kategori_kas_manual');
    }
};
