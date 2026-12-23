<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan bulanan per pengguna: isian pekerjaan yang tidak tercatat di sistem
 * (angka) dan catatan narasi. Angka yang ada di sistem tidak disimpan di sini,
 * selalu dihitung ulang supaya cocok dengan data aslinya.
 *
 * Menu Laporan Bulanan dibuka untuk semua role (mengisi laporan sendiri).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan_bulanan')) {
            Schema::create('laporan_bulanan', function (Blueprint $t): void {
                $t->id();
                $t->string('username', 150);
                $t->char('periode', 7); // YYYY-MM
                $t->text('pencapaian')->nullable();
                $t->text('kendala')->nullable();
                $t->text('rencana')->nullable();
                $t->timestamps();
                $t->unique(['username', 'periode']);
            });
        }

        if (! Schema::hasTable('laporan_bulanan_isian')) {
            Schema::create('laporan_bulanan_isian', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('laporan_bulanan_id')->constrained('laporan_bulanan')->cascadeOnDelete();
                $t->string('kunci', 60)->nullable(); // isian bawaan per role; null = baris tambahan pengguna
                $t->string('label', 150);
                $t->decimal('nilai', 18, 2)->default(0);
                $t->string('satuan', 30)->nullable();
                $t->unsignedSmallInteger('urutan')->default(0);
                $t->timestamps();
            });
        }

        $menu = DB::table('system_menus')->where('slug', 'laporan-bulanan')->value('id');
        if ($menu) {
            DB::table('system_menus')->where('id', $menu)->update([
                'description' => 'Laporan bulanan per pengguna (otomatis dari sistem + isian sendiri), dan rekap semua divisi untuk pimpinan.',
                'updated_at' => now(),
            ]);

            foreach (DB::table('system_roles')->where('is_superadmin', 0)->whereNull('deleted_at')->pluck('id') as $roleId) {
                $kunci = ['menu_id' => $menu, 'role_id' => $roleId];
                $hak = ['can_view' => 1, 'can_create' => 1, 'can_update' => 1, 'can_export' => 1];
                DB::table('system_menu_permissions')->where($kunci)->exists()
                    ? DB::table('system_menu_permissions')->where($kunci)->update([...$hak, 'updated_at' => now()])
                    : DB::table('system_menu_permissions')->insert([...$kunci, ...$hak, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_bulanan_isian');
        Schema::dropIfExists('laporan_bulanan');
    }
};
