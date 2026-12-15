<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('is_superadmin', true)->firstOrFail();
        $division = Division::where('code', 'MGT')->first();

        $email = env('SUPERADMIN_EMAIL', 'superadmin@intronglobal.co.id');
        $username = env('SUPERADMIN_USERNAME', 'superadmin');

        // Cari akun lama berdasarkan username atau email.
        $user = User::where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if (!$user) {
            // Buat akun hanya jika memang belum tersedia.
            $user = new User();

            $user->username = $username;
            $user->name = env('SUPERADMIN_NAME', 'Super Administrator');
            $user->email = $email;
            $user->employee_number = 'IGI-0001';
            $user->position = 'Super Administrator';
            $user->password = Hash::make(
                env('SUPERADMIN_PASSWORD', 'Superadmin123!')
            );
            $user->joined_at = now()->toDateString();
            $user->email_verified_at = now();
        } else {
            // Pertahankan username, nama, nomor karyawan,
            // dan password akun lama.
            if (blank($user->email)) {
                $user->email = $email;
            }

            if (blank($user->position)) {
                $user->position = 'Super Administrator';
            }

            if (blank($user->joined_at)) {
                $user->joined_at = now()->toDateString();
            }

            if (blank($user->email_verified_at)) {
                $user->email_verified_at = now();
            }
        }

        // Pastikan akun tetap terhubung dengan role Super Admin.
        $user->role_id = $role->id;
        $user->division_id = $division?->id;
        $user->is_active = true;

        $user->save();
    }
}
