<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Aktifkan menu Absensi & Nilai Checkpoint (Akademik). Hak akses Japanese Teacher sudah ada. */
return new class extends Migration
{
    private const ROUTE = [
        'akademik-absensi' => 'akademik.absensi.index',
        'akademik-nilai' => 'akademik.nilai.index',
    ];

    public function up(): void
    {
        foreach (self::ROUTE as $slug => $route) {
            DB::table('system_menus')->where('slug', $slug)->update(['route' => $route, 'is_active' => 1, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('system_menus')->whereIn('slug', array_keys(self::ROUTE))->update(['route' => null]);
    }
};
