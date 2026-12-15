
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_users', function (Blueprint $table) {
            $table->string('username', 50)
                ->nullable()
                ->unique()
                ->after('name');
        });

        // Mengisi username untuk user yang sudah ada.
        DB::table('system_users')
            ->orderBy('id')
            ->get(['id'])
            ->each(function ($user) {
                DB::table('system_users')
                    ->where('id', $user->id)
                    ->update([
                        'username' => 'user_' . $user->id,
                    ]);
            });

        // Setelah seluruh user memiliki username,
        // ubah kolom menjadi wajib diisi.
        Schema::table('system_users', function (Blueprint $table) {
            $table->string('username', 50)
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('system_users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
