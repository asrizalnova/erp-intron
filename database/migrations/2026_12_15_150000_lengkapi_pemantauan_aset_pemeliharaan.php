<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lengkapi tabel Pemantauan Aset & Pemeliharaan Fasilitas GA (keduanya masih kosong)
 * supaya cocok dengan model, lalu aktifkan menunya.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Pemantauan aset: kondisi per tanggal.
        Schema::table('ga_pemantauan_aset', function (Blueprint $t) {
            $t->renameColumn('tanggal_pemantauan', 'tanggal');
        });
        Schema::table('ga_pemantauan_aset', function (Blueprint $t) {
            $t->string('kondisi', 30)->change();
            $t->string('dicatat_oleh', 150)->nullable()->after('catatan');
            $t->index(['aset_id', 'tanggal']);
        });

        // Pemeliharaan fasilitas: laporan kerusakan -> dikerjakan -> selesai.
        Schema::table('ga_pemeliharaan_fasilitas', function (Blueprint $t) {
            $t->renameColumn('tanggal_pemeliharaan', 'tanggal_lapor');
        });
        Schema::table('ga_pemeliharaan_fasilitas', function (Blueprint $t) {
            $t->unsignedBigInteger('aset_id')->nullable()->after('area_id');
            $t->string('prioritas', 20)->default('Sedang')->after('deskripsi');
            $t->string('pelapor', 150)->nullable()->after('prioritas');
            $t->string('status', 20)->default('Dilaporkan')->change();
            $t->date('tanggal_mulai')->nullable()->after('status');
            $t->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            $t->text('catatan')->nullable()->after('tanggal_selesai'); // penanganan / hasil perbaikan
            $t->decimal('biaya', 15, 2)->nullable()->after('catatan');
            $t->string('dicatat_oleh', 150)->nullable()->after('biaya');
            $t->index('status');
            $t->foreign('aset_id')->references('id')->on('ga_master_aset')->nullOnDelete()->cascadeOnUpdate();
        });

        DB::table('system_menus')->where('slug', 'ga-aset')->update(['route' => 'ga.pemantauan.index', 'is_active' => 1, 'updated_at' => now()]);
        DB::table('system_menus')->where('slug', 'ga-pemeliharaan')->update(['route' => 'ga.pemeliharaan.index', 'is_active' => 1, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('system_menus')->whereIn('slug', ['ga-aset', 'ga-pemeliharaan'])->update(['route' => null]);
    }
};