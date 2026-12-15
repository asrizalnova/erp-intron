<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Batch berjalan": satu batch yang diatur Superadmin dan otomatis dipakai
 * setiap calon siswa baru. Awalnya diisi batch yang paling banyak dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_batch', function (Blueprint $t) {
            $t->boolean('berjalan')->default(false)->after('status');
        });

        $terbanyak = DB::table('marketing_leads')->whereNotNull('batch')->where('batch', '!=', '')
            ->selectRaw('batch, COUNT(*) AS n')->groupBy('batch')->orderByDesc('n')->value('batch');
        if ($terbanyak) {
            DB::table('marketing_batch')->where('nama', $terbanyak)->update(['berjalan' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('marketing_batch', function (Blueprint $t) {
            $t->dropColumn('berjalan');
        });
    }
};
