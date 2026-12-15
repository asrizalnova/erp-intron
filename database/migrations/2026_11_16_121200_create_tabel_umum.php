<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Umum — hasil konversi dari Apps Script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // todo_harian  <-  sheet `ToDoHarian`  (To do list harian semua divisi)
        Schema::create('system_todo_harian', function (Blueprint $t) {
            $t->id();
            $t->string('divisi', 50);
            $t->string('username', 150);
            $t->string('nama_staf', 150);
            $t->text('judul_tugas');
            $t->string('status', 50);
            $t->date('tanggal_dibuat');
            $t->date('tanggal_selesai')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index('divisi');
            $t->index('username');
            $t->index('status');
            $t->index('tanggal_dibuat');
        });

        // activity_logs_legacy  <-  sheet `Activity_Log`  (Log aktivitas hasil migrasi dari Apps Script)
        Schema::create('system_activity_logs_legacy', function (Blueprint $t) {
            $t->id();
            $t->string('username', 150);
            $t->string('divisi', 50);
            $t->string('aksi', 100);
            $t->text('detail');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('system_activity_logs_legacy');
        Schema::dropIfExists('system_todo_harian');
    }
};
