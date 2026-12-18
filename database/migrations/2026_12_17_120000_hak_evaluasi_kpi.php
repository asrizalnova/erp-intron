<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Evaluasi KPI sekarang memakai hak akses menunya sendiri
 * (kpi-evaluasi), bukan Kelola Indikator KPI. Role yang selama ini bisa
 * mengelola evaluasi lewat hak Kelola Indikator diberi hak yang sama di
 * menu Evaluasi KPI, supaya tidak ada yang kehilangan akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        $evaluasi = DB::table('system_menus')->where('slug', 'kpi-evaluasi')->value('id');
        $indikator = DB::table('system_menus')->where('slug', 'kpi-indikator')->value('id');

        if (! $evaluasi || ! $indikator) {
            return;
        }

        foreach (DB::table('system_menu_permissions')->where('menu_id', $indikator)->get() as $p) {
            $hak = array_filter([
                'can_view' => $p->can_view ? 1 : null,
                'can_create' => $p->can_create ? 1 : null,
                'can_update' => $p->can_update ? 1 : null,
                'can_delete' => $p->can_delete ? 1 : null,
            ]);
            if ($hak === []) {
                continue;
            }

            $kunci = ['menu_id' => $evaluasi, 'role_id' => $p->role_id];
            if (DB::table('system_menu_permissions')->where($kunci)->exists()) {
                DB::table('system_menu_permissions')->where($kunci)->update([...$hak, 'updated_at' => now()]);
            } else {
                DB::table('system_menu_permissions')->insert([...$kunci, ...$hak, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        // Hak tambahan dibiarkan; atur lewat menu Hak Akses Role bila perlu.
    }
};
