<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Suggestion System (Kaizen) dibuka untuk semua staf: setiap role (kecuali
 * Superadmin yang sudah otomatis penuh) boleh mengajukan, melihat, mengubah dan
 * membatalkan usulannya sendiri. Controller sudah membatasi ubah/hapus ke milik
 * sendiri yang belum dinilai, dan daftar semua usulan hanya untuk hak approve.
 * HRD diberi hak approve untuk meninjau.
 */
return new class extends Migration
{
    public function up(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'suggestion-system')->value('id');
        $grup = DB::table('system_menus')->where('slug', 'kpi-grup')->value('id');
        if (! $menu) {
            return;
        }

        $roles = DB::table('system_roles')->where('is_superadmin', 0)->whereNull('deleted_at')->pluck('id', 'slug');

        foreach ($roles as $slug => $roleId) {
            $hak = ['can_view' => 1, 'can_create' => 1, 'can_update' => 1, 'can_delete' => 1];
            if ($slug === 'hrd') {
                $hak['can_approve'] = 1;
            }
            $this->beri($menu, $roleId, $hak);
            if ($grup) {
                $this->beri($grup, $roleId, ['can_view' => 1]);
            }
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        // Tidak dikembalikan otomatis; atur lewat menu Hak Akses Role bila perlu.
    }

    /** Tambah hak tanpa mencabut hak lain yang sudah ada. */
    private function beri(int $menuId, int $roleId, array $hak): void
    {
        $kunci = ['menu_id' => $menuId, 'role_id' => $roleId];
        if (DB::table('system_menu_permissions')->where($kunci)->exists()) {
            DB::table('system_menu_permissions')->where($kunci)->update([...$hak, 'updated_at' => now()]);
        } else {
            DB::table('system_menu_permissions')->insert([...$kunci, ...$hak, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
};
