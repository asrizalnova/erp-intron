<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use App\Support\PermissionAction;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipakai sebagai: ->middleware('permission:{slug-menu},{aksi}')
 * Contoh: ->middleware('permission:master-users,create')
 * Beberapa menu (cukup salah satu): ->middleware('permission:kpi-saya|kpi-resume,view')
 */
class CheckMenuPermission
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function handle(Request $request, Closure $next, string $menu, string $action = PermissionAction::VIEW): Response
    {
        $boleh = collect(explode('|', $menu))
            ->contains(fn (string $slug): bool => $this->permissions->allows($request->user(), trim($slug), $action));

        abort_unless(
            $boleh,
            403,
            __('Anda tidak memiliki hak akses untuk tindakan ini.'),
        );

        return $next($request);
    }
}
