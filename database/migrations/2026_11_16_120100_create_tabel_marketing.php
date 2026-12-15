<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Marketing — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // sumber_leads  <-  sheet `SumberLeads_Marketing`  (Master sumber leads (Facebook, Instagram, dst))
        Schema::create('marketing_sumber_leads', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150);
            $t->string('status', 50);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
        });

        // leads  <-  sheet `Leads_Marketing`  (Calon siswa hasil marketing)
        Schema::create('marketing_leads', function (Blueprint $t) {
            $t->id();
            $t->dateTime('tanggal_masuk');
            $t->string('nama_calon', 150);
            $t->string('kontak', 50)->nullable();
            $t->string('sumber', 100);
            $t->string('status', 50);
            $t->string('pic', 150);
            $t->text('catatan')->nullable();
            $t->string('batch', 50)->nullable();
            $t->string('jenis_kelamin', 50)->nullable();
            $t->string('provinsi', 100)->nullable();
            $t->string('kota_kabupaten', 100)->nullable();
            $t->string('program', 50)->nullable();
            $t->string('skema_pembayaran', 50);
            $t->decimal('biaya_pelatihan', 15, 2)->nullable();
            $t->string('pendidikan_terakhir', 50)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('batch');
            $t->index('pic');
            $t->index('sumber');
            $t->index('program');
        });

        // tanda_jadi  <-  sheet `TandaJadi_Marketing`  (Input tanda jadi oleh Marketing, diverifikasi Finance)
        Schema::create('marketing_tanda_jadi', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lead_id');
            $t->string('nama_calon', 150)->nullable();
            $t->string('batch', 50)->nullable();
            $t->decimal('jumlah_diajukan', 15, 2)->nullable();
            $t->decimal('jumlah', 15, 2)->nullable();
            $t->date('tanggal_transfer')->nullable();
            $t->uuid('bukti_file_id')->nullable();
            $t->string('nama_file_bukti', 255)->nullable();
            $t->string('diinput_oleh', 150)->nullable();
            $t->string('diinput_nama', 150)->nullable();
            $t->string('status', 50)->nullable();
            $t->text('pembayaran_ids')->nullable();
            $t->string('verif_oleh', 150)->nullable();
            $t->string('verif_nama', 150)->nullable();
            $t->dateTime('tanggal_verif')->nullable();
            $t->text('catatan_finance')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('batch');
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->cascadeOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_tanda_jadi');
        Schema::dropIfExists('marketing_leads');
        Schema::dropIfExists('marketing_sumber_leads');
    }
};
