<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul JobMatching — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // master_job_matching  <-  sheet `MasterJobMatching`  (Master data Job Matching, 1 baris = 1 pilihan per kategori)
        Schema::create('jobmatching_master_job_matching', function (Blueprint $t) {
            $t->id();
            $t->string('kategori', 100);
            $t->string('nilai', 100);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('kategori');
        });

        // kandidat_job_matching  <-  sheet `Kandidat_JobMatching`  (Data kandidat job matching dari interview sampai tiba di Jepang)
        Schema::create('jobmatching_kandidat', function (Blueprint $t) {
            $t->id();
            $t->string('nama_kandidat', 150)->nullable();
            $t->string('jenis_kelamin', 50)->nullable();
            $t->dateTime('tanggal_lahir')->nullable();
            $t->string('nomor_paspor', 50)->nullable();
            $t->dateTime('tanggal_terbit_paspor')->nullable();
            $t->dateTime('tanggal_expired_paspor')->nullable();
            $t->string('no_telepon', 50)->nullable();
            $t->string('job', 100)->nullable();
            $t->string('penempatan', 100)->nullable();
            $t->string('asal_lpk', 150)->nullable();
            $t->string('nama_perusahaan', 150)->nullable();
            $t->string('nama_tsk', 150)->nullable();
            $t->string('status_kandidat', 50)->nullable();
            $t->string('email_perusahaan', 150)->nullable();
            $t->string('web_perusahaan', 500)->nullable();
            $t->dateTime('tanggal_interview')->nullable();
            $t->dateTime('tanggal_mcu')->nullable();
            $t->dateTime('tanggal_hasil_mcu')->nullable();
            $t->string('kontrak_turun', 20)->nullable();
            $t->string('kontrak_terkumpul', 20)->nullable();
            $t->string('kontrak_kirim_ke_tsk', 20)->nullable();
            $t->dateTime('tanggal_pendaftaran_coe')->nullable();
            $t->string('status_coe', 50)->nullable();
            $t->dateTime('tanggal_terbit_coe')->nullable();
            $t->dateTime('tanggal_diterima_coe')->nullable();
            $t->dateTime('tanggal_expired_coe')->nullable();
            $t->dateTime('tanggal_pendaftaran_e_ktln')->nullable();
            $t->string('status_e_ktln', 50)->nullable();
            $t->dateTime('tanggal_terima_e_ktln')->nullable();
            $t->string('status_bpjs_pmi', 50)->nullable();
            $t->dateTime('tanggal_terkumpul_dokumen_visa')->nullable();
            $t->dateTime('tanggal_daftar_visa')->nullable();
            $t->dateTime('tanggal_terbit_visa')->nullable();
            $t->dateTime('tanggal_diterima_visa')->nullable();
            $t->dateTime('tanggal_pengiriman_dokumen_visa')->nullable();
            $t->dateTime('tanggal_pembelian_tiket')->nullable();
            $t->string('status_tiket', 50)->nullable();
            $t->dateTime('tanggal_berangkat_ke_bandara')->nullable();
            $t->string('status_penerbangan', 50)->nullable();
            $t->dateTime('tanggal_masuk_jepang')->nullable();
            $t->string('status_siswa_di_jepang', 50)->nullable();
            $t->decimal('biaya_awal', 15, 2)->nullable();
            $t->decimal('cashback_mitra', 15, 2)->nullable();
            $t->text('keterangan')->nullable();
            $t->string('madoguchi', 150)->nullable();
            $t->decimal('kick_back', 15, 2)->nullable();
            $t->string('nama_pic_lpk', 150)->nullable();
            $t->string('dibuat_oleh', 150)->nullable();
            $t->string('diperbarui_oleh', 150)->nullable();
            $t->unsignedBigInteger('siswa_id')->nullable();
            $t->text('alasan_beda_data_diri')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status_kandidat');
            $t->index('job');
            $t->index('nama_perusahaan');
            $t->index('asal_lpk');
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->nullOnDelete()->cascadeOnUpdate();
        });

        // lpk_reward_events  <-  sheet `LpkRewardEvents_JobMatching`  (Poin reward LPK mitra)
        Schema::create('jobmatching_lpk_reward_events', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->nullable();
            $t->string('nama_lpk', 150)->nullable();
            $t->string('nama_kandidat', 150)->nullable();
            $t->string('jenis', 50)->nullable();
            $t->decimal('poin', 6, 2)->nullable();
            $t->text('keterangan')->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->string('job', 100)->nullable();
            $t->unsignedBigInteger('kandidat_id');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('kandidat_id')->references('id')->on('jobmatching_kandidat')->cascadeOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('jobmatching_lpk_reward_events');
        Schema::dropIfExists('jobmatching_kandidat');
        Schema::dropIfExists('jobmatching_master_job_matching');
    }
};
