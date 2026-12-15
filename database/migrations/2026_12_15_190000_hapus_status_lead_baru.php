<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Status calon siswa "Baru" dihapus: semua lead berstatus Baru dipindah ke
 * "Dihubungi", dan lead baru sekarang dimulai dari Dihubungi.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('marketing_leads')->where('status', 'Baru')->update(['status' => 'Dihubungi', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Tidak bisa dikembalikan: setelah digabung, lead yang dulunya Baru tidak bisa dibedakan lagi.
    }
};
