<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar batch yang dikelola Superadmin. Role lain cukup memilih batch dari
 * dropdown di form calon siswa, tidak perlu menyusun nomor, bulan, dan tahun.
 * Diisi awal dari batch yang sudah dipakai calon siswa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_batch', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('nomor');
            $t->string('bulan', 20);
            $t->unsignedSmallInteger('tahun');
            $t->string('nama', 50)->unique(); // "Batch 1 - Februari 2027", sama dengan marketing_leads.batch
            $t->string('status', 20)->default('Aktif');
            $t->timestamps();
        });

        $terpakai = DB::table('marketing_leads')->whereNotNull('batch')->where('batch', '!=', '')->distinct()->pluck('batch');
        foreach ($terpakai as $nama) {
            if (preg_match('/^Batch\s+(\d+)\s*-\s*(\S+)\s+(\d{4})$/u', trim($nama), $m)) {
                DB::table('marketing_batch')->insertOrIgnore([
                    'nomor' => (int) $m[1], 'bulan' => $m[2], 'tahun' => (int) $m[3], 'nama' => trim($nama),
                    'status' => 'Aktif', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_batch');
    }
};
