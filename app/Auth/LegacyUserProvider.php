<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * Menerima password staf dari portal Apps Script tanpa perlu reset.
 *
 * Apps Script menyimpan password sebagai SHA-256(password + salt). Laravel
 * memakai bcrypt. Provider ini menambal celah itu: kalau bcrypt gagal tapi
 * hash lama cocok, password langsung ditulis ulang sebagai bcrypt dan kolom
 * legacy-nya dikosongkan.
 *
 * Efeknya: tidak ada staf yang perlu dibagikan password baru saat pindah
 * sistem, dan hash SHA-256 yang lemah itu hilang sendiri begitu tiap orang
 * sudah login sekali. Setelah semua kolom legacy kosong, file ini boleh
 * dihapus dan config/auth.php dikembalikan ke driver 'eloquent'.
 *
 * Didaftarkan di AppServiceProvider::boot().
 */
class LegacyUserProvider extends EloquentUserProvider
{
    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        if (! is_string($password) || $password === '') {
            return false;
        }

        if (parent::validateCredentials($user, $credentials)) {
            return true;
        }

        return $this->cocokDenganHashLama($user, $password);
    }

    private function cocokDenganHashLama(Authenticatable $user, string $password): bool
    {
        $hash = $user->getAttribute('legacy_password_hash');
        $salt = $user->getAttribute('legacy_password_salt');

        if (blank($hash) || blank($salt)) {
            return false;
        }

        // hash_equals, bukan ===, supaya lama waktu bandingnya tidak
        // membocorkan berapa karakter yang sudah cocok.
        if (! hash_equals((string) $hash, hash('sha256', $password.$salt))) {
            return false;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'legacy_password_hash' => null,
            'legacy_password_salt' => null,
        ])->save();

        return true;
    }
}
