<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * IT Staff dan Content Creator mendapat hak akses yang sama persis dengan
 * Digital Marketing (hak lama kedua role itu diganti).
 */
return new class extends Migration
{
    private const TUJUAN = ['it', 'content-creator'];

    public function up(): void
    {
        $sumber = DB::table('system_roles')->where('slug', 'digital-marketing')->value('id');

        if (! $sumber) {
            return;
        }

        $izin = DB::table('system_menu_permissions')->where('role_id', $sumber)->get();

        foreach (DB::table('system_roles')->whereIn('slug', self::TUJUAN)->pluck('id') as $role) {
            DB::table('system_menu_permissions')->where('role_id', $role)->delete();

            DB::table('system_menu_permissions')->insert($izin->map(fn ($p): array => [
                'menu_id' => $p->menu_id,
                'role_id' => $role,
                'can_view' => $p->can_view,
                'can_create' => $p->can_create,
                'can_update' => $p->can_update,
                'can_delete' => $p->can_delete,
                'can_export' => $p->can_export,
                'can_approve' => $p->can_approve,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        }
    }

    public function down(): void
    {
        // Hak akses lama tidak disimpan; atur ulang lewat menu Role & Hak Akses bila perlu.
    }
};
