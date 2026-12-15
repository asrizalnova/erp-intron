<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Administrasi — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // kelengkapan_administrasi  <-  sheet `Kelengkapan_Administrasi`  (Kelengkapan dokumen & biodata siswa, 1 baris per lead)
        Schema::create('administrasi_kelengkapan_administrasi', function (Blueprint $t) {
            $t->unsignedBigInteger('lead_id');
            $t->string('nama_calon', 150)->nullable();
            $t->string('kontak', 50)->nullable();
            $t->string('terima_ktp', 20)->nullable();
            $t->string('terima_kk', 20)->nullable();
            $t->string('terima_akte_lahir', 20)->nullable();
            $t->string('terima_ijazah', 20)->nullable();
            $t->string('terima_pas_foto', 20)->nullable();
            $t->string('terima_skck', 20)->nullable();
            $t->string('terima_paspor', 20)->nullable();
            $t->string('nomor_ktp', 50)->nullable();
            $t->string('nomor_kk', 50)->nullable();
            $t->string('nomor_paspor', 50)->nullable();
            $t->date('tanggal_terbit_paspor')->nullable();
            $t->date('tanggal_expired_paspor')->nullable();
            $t->text('catatan')->nullable();
            $t->string('pic', 150)->nullable();
            $t->text('alamat')->nullable();
            $t->string('jenis_sekolah_akhir', 50)->nullable();
            $t->string('jurusan', 100)->nullable();
            $t->string('tempat_lahir', 100)->nullable();
            $t->date('tanggal_lahir')->nullable();
            $t->string('desa', 100)->nullable();
            $t->string('kecamatan', 100)->nullable();
            $t->string('nama_ayah', 150)->nullable();
            $t->string('nama_ibu', 150)->nullable();
            $t->string('no_kontak_ortu_1', 50)->nullable();
            $t->string('no_kontak_ortu_2', 50)->nullable();
            $t->string('status_perkawinan', 50)->nullable();
            $t->string('golongan_darah', 50)->nullable();
            $t->decimal('tinggi_badan', 6, 2)->nullable();
            $t->decimal('berat_badan', 6, 2)->nullable();
            $t->string('titip_ijazah', 20)->nullable();
            $t->string('ambil_ijazah', 20)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->primary('lead_id');
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->cascadeOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('administrasi_kelengkapan_administrasi');
    }
};
