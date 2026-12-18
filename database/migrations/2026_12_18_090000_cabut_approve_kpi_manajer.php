<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tahap Evaluasi Pimpinan hanya untuk Direktur. Manajer menilai sebagai atasan
 * saja, jadi hak Approve-nya di Resume KPI (KPI Staff) dan KPI Saya dicabut.
 */
return new class extends Migration
{
    public function up(): void
    {
        $role = DB::table('system_roles')->where('slug', 'manajer')->value('id');
        $menu = DB::table('system_menus')->whereIn('slug', ['kpi-resume', 'kpi-saya'])->pluck('id');

        if ($role && $menu->isNotEmpty()) {
            DB::table('system_menu_permissions')->where('role_id', $role)->whereIn('menu_id', $menu)
                ->update(['can_approve' => 0, 'updated_at' => now()]);
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        // Tidak dikembalikan otomatis; atur lewat menu Hak Akses Role bila perlu.
    }
};
