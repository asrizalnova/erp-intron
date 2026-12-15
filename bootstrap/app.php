<?php

use App\Http\Middleware\CheckMenuPermission;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Services\LandingPageService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(
            fn (Request $request) => app(LandingPageService::class)->urlFor($request->user()),
        );

        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'permission' => CheckMenuPermission::class,
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return back()->with('error', __('Sesi Anda telah berakhir. Silakan coba lagi.'));
            }

            // Tampilkan halaman error versi Inertia untuk permintaan halaman biasa.
            $wantsPage = $request->header('X-Inertia') || $request->acceptsHtml();

            $renderable = in_array($status, [403, 404, 503], true)
                || ($status === 500 && ! app()->hasDebugModeEnabled());

            if ($wantsPage && $renderable) {
                return Inertia::render('Error', [
                    'status' => $status,
                    'detail' => $status === 403 ? $exception->getMessage() : null,
                ])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
