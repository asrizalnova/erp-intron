<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyiapkan tabel `users` untuk menampung 12 akun staf dari portal Apps Script.
 *
 * Dua hal yang perlu diubah dari skema users yang sekarang:
 *
 * 1. Kolom `email` saat ini NOT NULL + unique. Data portal lama melanggar
 *    keduanya: tiga akun Marketing (Aditya, Rizal, Asrizal) memakai
 *    marketing.intronglobal@gmail.com yang sama karena itu mailbox divisi,
 *    dan tiga akun lain (superadmin, ga1, riska) tidak punya email sama
 *    sekali. Jadi email dibuat nullable dan unique-nya dilepas. Ini aman
 *    karena login di project ini memang sudah memakai `username`, bukan
 *    email, dan `username` tetap unique.
 *
 * 2. Password lama berupa SHA-256(password + salt) dari Apps Script, bukan
 *    bcrypt. Hash itu disimpan di kolom legacy supaya staf tidak perlu
 *    diberi password baru. Lihat App\Auth\LegacyUserProvider.
 *
 * Kolom `atasan_id` dipakai KPI: penilaian tahap kedua dilakukan atasan
 * langsung, mengikuti kolom AtasanUsername di sheet Evaluasi_KPI.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Lepas unique email lebih dulu, sebelum kolomnya diubah.
        $this->dropIndexJikaAda('users', 'users_email_unique');

        DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(150) NULL');

        Schema::table('system_users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'atasan_id')) {
                $t->foreignId('atasan_id')
                    ->nullable()
                    ->after('division_id')
                    ->constrained('system_users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'jabatan_id')) {
                $t->unsignedBigInteger('jabatan_id')
                    ->nullable()
                    ->after('atasan_id');

                $t->foreign('jabatan_id')->references('id')->on('hr_master_jabatan')->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'staff_code')) {
                // Tiga huruf inisial staf untuk nomor dokumen,
                // contoh RFA-HR-ASH/11/26/0004. Lihat Penomoran.gs.
                $t->string('staff_code', 10)->nullable()->after('employee_number');
            }

            if (! Schema::hasColumn('users', 'legacy_password_hash')) {
                $t->char('legacy_password_hash', 64)->nullable();
                $t->char('legacy_password_salt', 32)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('system_users', function (Blueprint $t) {
            $t->dropForeign(['jabatan_id']);
            $t->dropForeign(['atasan_id']);
            $t->dropColumn([
                'atasan_id', 'jabatan_id', 'staff_code',
                'legacy_password_hash', 'legacy_password_salt',
            ]);
        });

        // Email dikembalikan wajib + unique. Hanya berhasil kalau data yang
        // melanggar sudah dibersihkan lebih dulu, dan itu memang disengaja.
        DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(150) NOT NULL');

        Schema::table('system_users', function (Blueprint $t) {
            $t->unique('email');
        });
    }

    private function dropIndexJikaAda(string $tabel, string $index): void
    {
        $ada = DB::selectOne(
            'SELECT 1 AS ada FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?
             LIMIT 1',
            [$tabel, $index],
        );

        if ($ada) {
            DB::statement("ALTER TABLE `{$tabel}` DROP INDEX `{$index}`");
        }
    }
};
