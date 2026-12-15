<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRequest;
use App\Http\Requests\ProfileRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function edit(Request $request): Response
    {
        $user = $request->user()->load(['role', 'division']);

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'position' => $user->position,
                'employee_number' => $user->employee_number,
                'role' => $user->role?->name,
                'division' => $user->division?->name,
                'joined_at' => $user->joined_at?->format('d/m/Y'),
                'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update($request->validated());

        $this->logger->log('updated', 'Memperbarui data profil sendiri', 'profile', $user);

        return back()->with('success', __('Profil berhasil diperbarui.'));
    }

    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update(['password' => $request->validated()['password']]);

        $this->logger->log('updated', 'Mengubah password sendiri', 'profile', $user);

        return back()->with('success', __('Password berhasil diubah.'));
    }
}