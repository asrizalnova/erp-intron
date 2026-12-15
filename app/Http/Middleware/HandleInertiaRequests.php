<?php

namespace App\Http\Middleware;

use App\Services\MenuService;
use App\Services\PermissionService;
use App\Support\PermissionAction;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly PermissionService $permissions,
        private readonly MenuService $menus,
    ) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props yang dibagikan ke seluruh halaman.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $user?->loadMissing(['role', 'division']);

        return [
            ...parent::share($request),

            'app' => [
                'name' => config('app.name'),
            ],

            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $user->initials(),
                    'position' => $user->position,
                    'phone' => $user->phone,
                    'employee_number' => $user->employee_number,
                    'is_super_admin' => $user->isSuperAdmin(),
                    'role' => $user->role ? [
                        'id' => $user->role->id,
                        'name' => $user->role->name,
                        'slug' => $user->role->slug,
                    ] : null,
                    'division' => $user->division ? [
                        'id' => $user->division->id,
                        'name' => $user->division->name,
                        'code' => $user->division->code,
                    ] : null,
                ] : null,

                // Matriks hak akses untuk menyembunyikan tombol di frontend.
                'permissions' => $user && ! $user->isSuperAdmin()
                    ? $this->permissions->matrixFor($user)
                    : [],

                'actions' => PermissionAction::labels(),
            ],

            'navigation' => fn () => $this->menus->navigationFor($user),

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
        ];
    }
}
