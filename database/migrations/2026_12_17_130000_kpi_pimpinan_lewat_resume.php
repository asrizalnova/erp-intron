<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Direktur & Manajer: menu KPI mereka cukup "Resume KPI" (gabungan Penilaian,
 * Daftar Evaluasi, dan Resume). Menu KPI Saya dan Evaluasi KPI ditutup untuk
 * keduanya. Direktur diberi Approve di Resume KPI untuk tahap Evaluasi Pimpinan.
 */
return new class extends Migration
{
    private const NOL = ['can_view' => 0, 'can_create' => 0, 'can_update' => 0, 'can_delete' => 0, 'can_export' => 0, 'can_approve' => 0];

    public function up(): void
    {
        $menu = fn (string $slug) => DB::table('system_menus')->where('slug', $slug)->value('id');
        $roles = DB::table('system_roles')->whereIn('slug', ['direktur', 'manajer'])->pluck('id', 'slug');

        foreach ($roles as $slug => $roleId) {
            foreach (['kpi-saya', 'kpi-evaluasi'] as $tutup) {
                if ($id = $menu($tutup)) {
                    DB::table('system_menu_permissions')->where(['menu_id' => $id, 'role_id' => $roleId])->update([...self::NOL, 'updated_at' => now()]);
                }
            }

            $this->beri($menu('kpi-grup'), $roleId, ['can_view' => 1]);
            $this->beri($menu('kpi-resume'), $roleId, ['can_view' => 1, ...($slug === 'direktur' ? ['can_approve' => 1] : [])]);
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        // Tidak dikembalikan otomatis; atur lewat menu Hak Akses Role bila perlu.
    }

    private function beri(?int $menuId, int $roleId, array $hak): void
    {
        if (! $menuId) {
            return;
        }
        $kunci = ['menu_id' => $menuId, 'role_id' => $roleId];
        if (DB::table('system_menu_permissions')->where($kunci)->exists()) {
            DB::table('system_menu_permissions')->where($kunci)->update([...$hak, 'updated_at' => now()]);
        } else {
            DB::table('system_menu_permissions')->insert([...$kunci, ...$hak, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
};
