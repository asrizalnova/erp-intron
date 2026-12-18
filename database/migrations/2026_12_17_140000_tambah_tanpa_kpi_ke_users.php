<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda "tidak dinilai KPI" (mis. Manajer yang memang tidak punya KPI).
 * Hanya Superadmin yang bisa mengubahnya, lewat form Pengguna.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('system_users', 'tanpa_kpi')) {
            Schema::table('system_users', function (Blueprint $table): void {
                $table->boolean('tanpa_kpi')->default(false)->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('system_users', 'tanpa_kpi')) {
            Schema::table('system_users', fn (Blueprint $table) => $table->dropColumn('tanpa_kpi'));
        }
    }
};
