<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berkas hasil scan/foto dokumen siswa (KTP, KK, ijazah, dst.).
 * Format: {"ktp": {"path": "...", "nama": "ktp.pdf", "ukuran": 12345, "diunggah": "2026-12-04 10:00", "oleh": "Rania"}, ...}
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('administrasi_kelengkapan_administrasi', 'berkas')) {
            Schema::table('administrasi_kelengkapan_administrasi', function (Blueprint $t): void {
                $t->json('berkas')->nullable()->after('ambil_ijazah');
            });
        }
    }

    public function down(): void
    {
        Schema::table('administrasi_kelengkapan_administrasi', function (Blueprint $t): void {
            $t->dropColumn('berkas');
        });
    }
};
