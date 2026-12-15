<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul HR — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // jabatan  <-  sheet `MasterJabatan_HR`  (Master jabatan + kode jabatan untuk penomoran dokumen)
        Schema::create('hr_master_jabatan', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150);
            $t->string('status', 50);
            $t->string('kode_jabatan', 50)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kode_jabatan']);
            $t->index('status');
        });

        // psikotes  <-  sheet `Psikotes_HR`  (Hasil psikotes calon siswa)
        Schema::create('hr_psikotes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lead_id');
            $t->string('nama_calon', 150)->nullable();
            $t->string('kontak', 50)->nullable();
            $t->date('tanggal_psikotes')->nullable();
            $t->string('hasil', 50)->nullable();
            $t->text('catatan')->nullable();
            $t->string('pic', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('hasil');
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // karyawan  <-  sheet `DataKaryawan_HR`  (Data induk karyawan, berdiri sendiri dari akun login)
        Schema::create('hr_data_karyawan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_induk', 50);
            $t->string('nama_depan', 150);
            $t->string('nama_belakang', 150);
            $t->string('jenis_kelamin', 50);
            $t->string('tempat_lahir', 100);
            $t->date('tanggal_lahir');
            $t->string('warga_negara', 50);
            $t->string('agama', 50);
            $t->string('status_pernikahan', 50);
            $t->string('nomor_ktp', 50);
            $t->string('email', 150);
            $t->string('no_telepon', 50);
            $t->text('alamat_domisili');
            $t->string('jabatan', 255);
            $t->string('departemen', 255);
            $t->string('job_level', 50)->nullable();
            $t->string('grade', 50)->nullable();
            $t->string('class', 50)->nullable();
            $t->string('status_kepegawaian', 50)->nullable();
            $t->string('jadwal_kerja', 100)->nullable();
            $t->date('tanggal_masuk')->nullable();
            $t->date('tanggal_berakhir_status')->nullable();
            $t->date('tanggal_tanda_tangan_kontrak')->nullable();
            $t->date('tanggal_resign')->nullable();
            $t->string('npwp', 50)->nullable();
            $t->date('tanggal_efektif_pajak')->nullable();
            $t->string('status_ptkp', 50)->nullable();
            $t->string('nama_bank', 150);
            $t->string('nomor_rekening', 150);
            $t->string('nama_pemilik_rekening', 150);
            $t->string('bpjs_ketenagakerjaan', 50)->nullable();
            $t->string('bpjs_kesehatan', 50)->nullable();
            $t->string('status', 50);
            $t->string('dibuat_oleh', 150);
            $t->string('diperbarui_oleh', 150);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['nomor_induk']);
            $t->index('status');
            $t->index('jabatan');
            $t->index('nomor_induk');
        });

        // karyawan_riwayat_pelatihan  <-  sheet `RiwayatPelatihan_Karyawan`  (Riwayat pelatihan karyawan)
        Schema::create('hr_karyawan_riwayat_pelatihan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('karyawan_id');
            $t->string('nama_pelatihan', 150)->nullable();
            $t->string('penyelenggara', 100)->nullable();
            $t->date('tanggal_mulai')->nullable();
            $t->date('tanggal_selesai')->nullable();
            $t->text('keterangan')->nullable();
            $t->string('sertifikat_url', 500)->nullable();
            $t->string('sertifikat_nama', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('karyawan_id')->references('id')->on('hr_data_karyawan')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // karyawan_riwayat_pendidikan  <-  sheet `RiwayatPendidikan_Karyawan`  (Riwayat pendidikan karyawan)
        Schema::create('hr_karyawan_riwayat_pendidikan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('karyawan_id');
            $t->string('jenjang_pendidikan', 50);
            $t->string('nama_sekolah', 150);
            $t->string('jurusan', 100);
            $t->string('tahun_lulus', 50);
            $t->text('keterangan')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('karyawan_id')->references('id')->on('hr_data_karyawan')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // karyawan_riwayat_jabatan  <-  sheet `RiwayatJabatan_Karyawan`  (Riwayat jabatan / mutasi karyawan)
        Schema::create('hr_karyawan_riwayat_jabatan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('karyawan_id');
            $t->string('jabatan', 100)->nullable();
            $t->string('departemen', 100)->nullable();
            $t->date('tanggal_mulai')->nullable();
            $t->date('tanggal_berakhir')->nullable();
            $t->text('keterangan')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('karyawan_id')->references('id')->on('hr_data_karyawan')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // karyawan_dokumen  <-  sheet `Dokumen_Karyawan`  (Berkas karyawan (KTP, ijazah, kontrak, dst))
        Schema::create('hr_karyawan_dokumen', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('karyawan_id');
            $t->string('jenis_dokumen', 50);
            $t->string('file_url', 500);
            $t->string('file_nama', 255);
            $t->text('keterangan')->nullable();
            $t->string('diunggah_oleh', 150);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('jenis_dokumen');
            $t->foreign('karyawan_id')->references('id')->on('hr_data_karyawan')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // surat_hasil_psikotes  <-  sheet `SuratHasilPsikotes_Log`  (Log surat pengumuman hasil psikotes)
        Schema::create('hr_surat_hasil_psikotes', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_surat', 50)->nullable();
            $t->string('batch', 50)->nullable();
            $t->date('tanggal_psikotes')->nullable();
            $t->smallInteger('jumlah_lulus')->nullable();
            $t->text('lead_ids')->nullable();
            $t->date('tanggal_surat')->nullable();
            $t->string('pembuat_username', 150)->nullable();
            $t->string('pembuat_nama', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('hr_surat_hasil_psikotes');
        Schema::dropIfExists('hr_karyawan_dokumen');
        Schema::dropIfExists('hr_karyawan_riwayat_jabatan');
        Schema::dropIfExists('hr_karyawan_riwayat_pendidikan');
        Schema::dropIfExists('hr_karyawan_riwayat_pelatihan');
        Schema::dropIfExists('hr_data_karyawan');
        Schema::dropIfExists('hr_psikotes');
        Schema::dropIfExists('hr_master_jabatan');
    }
};
