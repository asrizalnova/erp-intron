<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul KPI — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // kpi_indikator  <-  sheet `Indikator_KPI`  (Indikator KPI per jabatan)
        Schema::create('kpi_indikator', function (Blueprint $t) {
            $t->id();
            $t->string('jabatan', 100);
            $t->string('jenis', 50);
            $t->string('area_fokus', 100);
            $t->text('kpi_target');
            $t->decimal('bobot', 6, 2);
            $t->smallInteger('urutan');
            $t->string('status', 50);
            $t->string('diubah_oleh', 150);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('jabatan');
            $t->index('jenis');
            $t->index('status');
        });

        // kpi_evaluasi  <-  sheet `Evaluasi_KPI`  (Periode evaluasi KPI per karyawan, 3 tahap penilaian)
        Schema::create('kpi_evaluasi', function (Blueprint $t) {
            $t->id();
            $t->string('username', 150);
            $t->string('nama_karyawan', 150);
            $t->string('jabatan', 100);
            $t->string('periode', 50);
            $t->string('nomor_dokumen', 50);
            $t->string('atasan_username', 150);
            $t->string('status', 50);
            $t->string('dibuat_oleh', 150);
            $t->dateTime('tanggal_mandiri_diisi')->nullable();
            $t->dateTime('tanggal_atasan_diisi')->nullable();
            $t->dateTime('tanggal_pimpinan_diisi')->nullable();
            $t->string('diselesaikan_oleh', 150)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('periode');
            $t->index('status');
            $t->index('username');
            $t->index('atasan_username');
        });

        // kpi_skor  <-  sheet `Skor_KPI`  (Skor per indikator dalam satu evaluasi)
        Schema::create('kpi_skor', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('kpi_evaluasi_id');
            $t->unsignedBigInteger('kpi_indikator_id')->nullable();

            $t->string('jenis', 50);
            $t->string('area_fokus', 100);
            $t->text('kpi_target');
            $t->decimal('bobot', 6, 2);

            $t->text('realisasi')->nullable();
            $t->decimal('skor_mandiri', 6, 2)->nullable();
            $t->decimal('skor_atasan', 6, 2)->nullable();
            $t->decimal('skor_pimpinan', 6, 2)->nullable();

            $t->string('bukti_file_url', 500)->nullable();
            $t->string('bukti_file_nama', 255)->nullable();
            $t->string('bukti_diterima', 10)->nullable();
            $t->string('bukti_keterangan', 100)->nullable();

            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();

            $t->unique(['kpi_evaluasi_id', 'kpi_indikator_id']);
            $t->index('jenis');

            $t->foreign('kpi_evaluasi_id')
                ->references('id')
                ->on('kpi_evaluasi')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $t->foreign('kpi_indikator_id')
                ->references('id')
                ->on('kpi_indikator')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });


        // suggestion_system  <-  sheet `SuggestionSystem_KPI`  (Suggestion System (Kaizen) karyawan)
        Schema::create('kpi_suggestion_system', function (Blueprint $t) {
            $t->id();
            $t->date('tgl_efektif')->nullable();
            $t->string('no_registrasi_ss', 50);
            $t->string('kriteria_ss', 50);
            $t->string('username', 150);
            $t->string('nama_pengaju', 150);
            $t->string('jabatan_pengaju', 150);
            $t->string('judul_ss', 255);
            $t->string('bukti_sebelum_url', 500)->nullable();
            $t->string('bukti_sebelum_nama', 150)->nullable();
            $t->string('bukti_setelah_url', 500)->nullable();
            $t->string('bukti_setelah_nama', 150)->nullable();
            $t->longText('keterangan_hasil');
            $t->string('status_reward', 50);
            $t->text('catatan_hr')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('username');
            $t->index('kriteria_ss');
            $t->index('status_reward');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_suggestion_system');
        Schema::dropIfExists('kpi_skor');
        Schema::dropIfExists('kpi_evaluasi');
        Schema::dropIfExists('kpi_indikator');
    }
};
