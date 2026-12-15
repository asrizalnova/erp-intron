<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => 'username',
            'password' => 'password',
        ];
    }

    /**
     * Lakukan autentikasi.
     *
     * @throws ValidationException
     */
    
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // 1. Periksa apakah username terdaftar.
        // Kolasi MySQL tidak membedakan huruf besar/kecil, jadi hasilnya
        // dicocokkan ulang persis: "andi" tidak boleh masuk sebagai "Andi".
        $username = (string) $this->input('username');
        $user = User::where('username', $username)->first();

        if ($user && ! hash_equals((string) $user->username, $username)) {
            $user = null;
        }

        if (! $user) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'username' => __('Username salah atau tidak terdaftar.'),
            ]);
        }

        // 2. Periksa password menggunakan LegacyUserProvider
        $credentials = [
            'username' => $user->username,
            'password' => $this->input('password'),
        ];

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'password' => __('Password salah.'),
            ]);
        }

        // 3. Periksa status akun
        if (! $user->is_active) {
            RateLimiter::clear($this->throttleKey());

            throw ValidationException::withMessages([
                'username' => __('Akun Anda sedang tidak aktif. Hubungi administrator.'),
            ]);
        }

        // 4. Login pengguna
        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => __('Terlalu banyak percobaan login. Silakan coba lagi dalam :seconds detik.', ['seconds' => $seconds]),
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('username')).'|'.$this->ip()
        );
    }
}
