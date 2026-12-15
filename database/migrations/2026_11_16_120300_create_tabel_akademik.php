<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Akademik — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // master_pelanggaran  <-  sheet `MasterPelanggaran`  (Master kode pelanggaran siswa + poin)
        Schema::create('akademik_master_pelanggaran', function (Blueprint $t) {
            $t->id();
            $t->smallInteger('kode');
            $t->string('deskripsi', 100);
            $t->smallInteger('poin');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kode']);
        });

        // kelas  <-  sheet `Kelas_Akademik`  (Kelas / batch pelatihan)
        Schema::create('akademik_kelas', function (Blueprint $t) {
            $t->id();
            $t->string('nama_kelas', 150);
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai_rencana');
            $t->string('pengajar', 150);
            $t->string('status', 50);
            $t->text('catatan')->nullable();
            $t->string('pic', 150);
            $t->string('level', 50);
            $t->smallInteger('urutan');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('level');
        });

        // sensei  <-  sheet `Sensei_Akademik`  (Roster sensei)
        Schema::create('akademik_sensei', function (Blueprint $t) {
            $t->id();
            $t->string('nama_sensei', 150);
            $t->string('level', 50);
            $t->string('login', 100)->nullable();
            $t->string('status', 50);
            $t->text('catatan')->nullable();
            $t->string('pic', 150);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status');
            $t->index('login');
        });

        // siswa  <-  sheet `Siswa_Akademik`  (Siswa pelatihan, berasal dari leads yang lulus psikotes)
        Schema::create('akademik_siswa', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lead_id')->nullable();
            $t->string('nama_calon', 150)->nullable();
            $t->string('kontak', 50)->nullable();
            $t->unsignedBigInteger('kelas_id')->nullable();
            $t->string('status_pelatihan', 50)->nullable();
            $t->text('catatan')->nullable();
            $t->string('pic', 150)->nullable();
            $t->dateTime('tanggal_masuk')->nullable();
            $t->string('program', 50)->nullable();
            $t->string('status_siswa', 50)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('status_pelatihan');
            $t->index('status_siswa');
            $t->index('program');
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->nullOnDelete()->cascadeOnUpdate();
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->nullOnDelete()->cascadeOnUpdate();
        });

        // absensi  <-  sheet `Absensi_Akademik`  (Absensi harian per siswa per kelas)
        Schema::create('akademik_absensi', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->nullable();
            $t->unsignedBigInteger('kelas_id');
            $t->unsignedBigInteger('siswa_id');
            $t->string('status', 50)->nullable();
            $t->text('keterangan')->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kelas_id', 'siswa_id', 'tanggal']);
            $t->index('status');
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // nilai  <-  sheet `Nilai_Akademik`  (Nilai checkpoint per siswa)
        Schema::create('akademik_nilai', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('kelas_id');
            $t->unsignedBigInteger('siswa_id');
            $t->string('checkpoint', 50)->nullable();
            $t->date('tanggal_ujian')->nullable();
            $t->decimal('huruf_kosakata', 6, 2)->nullable();
            $t->decimal('ekspresi', 6, 2)->nullable();
            $t->decimal('bacaan', 6, 2)->nullable();
            $t->decimal('mendengar', 6, 2)->nullable();
            $t->decimal('percakapan', 6, 2)->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kelas_id', 'siswa_id', 'checkpoint']);
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // tes_kotoba  <-  sheet `TesKotoba_Akademik`  (Nilai tes kotoba per level & bab)
        Schema::create('akademik_tes_kotoba', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('kelas_id');
            $t->string('level', 50)->nullable();
            $t->string('bab', 50)->nullable();
            $t->unsignedBigInteger('siswa_id');
            $t->date('tanggal')->nullable();
            $t->decimal('nilai', 6, 2)->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->unique(['kelas_id', 'siswa_id', 'level', 'bab']);
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // ujian_akhir  <-  sheet `UjianAkhir_Akademik`  (Nilai ujian akhir pelatihan)
        Schema::create('akademik_ujian_akhir', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('kelas_id');
            $t->unsignedBigInteger('siswa_id');
            $t->date('tanggal_ujian')->nullable();
            $t->decimal('moji_goi', 6, 2)->nullable();
            $t->decimal('kaiwa_hyougen', 6, 2)->nullable();
            $t->decimal('dokkai', 6, 2)->nullable();
            $t->decimal('choukai', 6, 2)->nullable();
            $t->string('pewawancara', 150)->nullable();
            $t->decimal('persen_absensi', 6, 2)->nullable();
            $t->text('catatan')->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // ujian_sertifikasi  <-  sheet `UjianSertifikasi_Akademik`  (Ujian JFT Basic A2 & SSW, gerbang ke Job Matching)
        Schema::create('akademik_ujian_sertifikasi', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('siswa_id');
            $t->unsignedBigInteger('lead_id')->nullable();
            $t->string('nama_siswa', 150)->nullable();
            $t->string('kontak', 50)->nullable();
            $t->string('jenis_ujian', 50)->nullable();
            $t->string('bidang_ssw', 100)->nullable();
            $t->date('tanggal_ujian')->nullable();
            $t->string('hasil', 50)->nullable();
            $t->decimal('poin', 6, 2)->nullable();
            $t->string('id_prometric', 100)->nullable();
            $t->string('password_prometric', 100)->nullable();
            $t->text('catatan')->nullable();
            $t->string('pic', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('jenis_ujian');
            $t->index('hasil');
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('lead_id')->references('id')->on('marketing_leads')->nullOnDelete()->cascadeOnUpdate();
        });

        // laporan_harian  <-  sheet `LaporanHarian_Akademik`  (Jurnal harian sensei per kelas)
        Schema::create('akademik_laporan_harian', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->nullable();
            $t->unsignedBigInteger('kelas_id');
            $t->string('level', 50)->nullable();
            $t->string('nama_sensei', 150)->nullable();
            $t->text('materi')->nullable();
            $t->text('kendala')->nullable();
            $t->text('catatan')->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // catatan_laporan  <-  sheet `CatatanLaporan_Akademik`  (Catatan sensei & orang tua per siswa per nomor laporan)
        Schema::create('akademik_catatan_laporan', function (Blueprint $table) {
            $table->unsignedBigInteger('siswa_id');
            $table->string('nomor_laporan', 50);
            $table->text('catatan_sensei')->nullable();
            $table->text('catatan_orang_tua')->nullable();
            $table->timestamps();

            $table->primary(['siswa_id', 'nomor_laporan']);
        });

        // pelanggaran  <-  sheet `Pelanggaran_Akademik`  (Catatan pelanggaran siswa)
        Schema::create('akademik_pelanggaran', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->nullable();
            $t->unsignedBigInteger('kelas_id');
            $t->unsignedBigInteger('siswa_id');
            $t->string('kode', 50)->nullable();
            $t->text('deskripsi')->nullable();
            $t->smallInteger('poin')->nullable();
            $t->text('catatan')->nullable();
            $t->string('dicatat_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->foreign('kelas_id')->references('id')->on('akademik_kelas')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('siswa_id')->references('id')->on('akademik_siswa')->cascadeOnDelete()->cascadeOnUpdate();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('akademik_pelanggaran');
        Schema::dropIfExists('akademik_catatan_laporan');
        Schema::dropIfExists('akademik_laporan_harian');
        Schema::dropIfExists('akademik_ujian_sertifikasi');
        Schema::dropIfExists('akademik_ujian_akhir');
        Schema::dropIfExists('akademik_tes_kotoba');
        Schema::dropIfExists('akademik_nilai');
        Schema::dropIfExists('akademik_absensi');
        Schema::dropIfExists('akademik_siswa');
        Schema::dropIfExists('akademik_sensei');
        Schema::dropIfExists('akademik_kelas');
        Schema::dropIfExists('akademik_master_pelanggaran');
    }
};
