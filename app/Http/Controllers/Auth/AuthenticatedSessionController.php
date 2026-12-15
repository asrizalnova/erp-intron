<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\ActivityLogger;
use App\Services\LandingPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly LandingPageService $landing,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => false,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        $this->logger->log('login', "{$user->name} berhasil masuk ke sistem", 'auth', $user);

        // Halaman awal mengikuti divisi & hak akses user, bukan selalu dashboard umum.
        return redirect()->intended($this->landing->urlFor($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Logout otomatis dari pop-up sesi karena 10 menit tidak ada aktivitas.
        $otomatis = $request->boolean('otomatis');

        $this->logger->log('logout', $otomatis ? "{$user->name} keluar otomatis (tidak ada aktivitas)" : "{$user->name} keluar dari sistem", 'auth', $user);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $otomatis
            ? redirect()->route('login')->with('warning', __('Anda keluar otomatis karena tidak ada aktivitas selama 10 menit.'))
            : redirect()->route('login')->with('success', __('Anda telah keluar dari sistem.'));
    }
}
