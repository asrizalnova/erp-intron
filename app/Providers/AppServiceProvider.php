<?php

namespace App\Providers;

use App\Auth\LegacyUserProvider;
use App\Services\ActivityLogger;
use App\Services\MenuService;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PermissionService::class);
        $this->app->singleton(MenuService::class);
        $this->app->singleton(ActivityLogger::class);
    }

    public function boot(): void
    {
        Auth::provider('legacy', function ($app, array $config) {
            return new LegacyUserProvider(
                $app['hash'],
                $config['model'],
            );
        });

        // Pesan validasi kustom dan nama atribut ditulis dalam bahasa Indonesia di
        // setiap FormRequest. Diterjemahkan di sini lewat lang/ja.json, sekali untuk semua.
        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) => new \Illuminate\Validation\Validator(
            $translator,
            $data,
            $rules,
            array_map(fn ($pesan) => is_string($pesan) ? __($pesan) : $pesan, $messages),
            array_map(fn ($nama) => is_string($nama) ? __($nama) : $nama, $attributes),
        ));
    }
}
