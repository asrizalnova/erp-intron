<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Menu;
use App\Models\User;

/**
 * Menentukan halaman pertama yang dibuka user setelah login.
 *
 * Urutan:
 *  1. Superadmin            -> dashboard umum.
 *  2. Dashboard divisi      -> kalau divisinya punya dashboard sendiri
 *                              DAN hak akses menu itu sudah diberikan.
 *  3. Menu pertama di sidebar yang boleh dibuka (urutan sort_order),
 *     jadi otomatis mengikuti pengaturan Hak Akses Role.
 *  4. Halaman profil, kalau user sama sekali belum punya akses menu.
 */
class LandingPageService
{
    /**
     * Kode divisi => slug menu dashboard divisi tersebut.
     * Tambahkan baris di sini setiap kali divisi lain punya dashboard sendiri.
     */
    private const DASHBOARD_DIVISI = [
        'MKT' => 'marketing-dashboard',
        'FIN' => 'finance-dashboard',
        'HRD' => 'hr-dashboard',
        'AKD' => 'akademik-dashboard',
        'GA' => 'ga',
        'ADM' => 'administrasi-dashboard',
    ];

    public function __construct(
        private readonly PermissionService $permissions,
        private readonly MenuService $menus,
    ) {}

    public function urlFor(User $user): string
    {
        $user->loadMissing(['role', 'division']);

        if ($user->isSuperAdmin()) {
            return route('dashboard');
        }

        if ($url = $this->dashboardDivisi($user)) {
            return $url;
        }

        return $this->menuPertama($this->menus->navigationFor($user)) ?? route('profile.edit');
    }

    /**
     * URL dashboard milik divisi user, kalau ada dan boleh diakses.
     */
    public function dashboardDivisi(User $user): ?string
    {
        // Direktur & Manajer: Dashboard Eksekutif (pemantauan semua divisi).
        $slug = in_array($user->role?->slug, ['direktur', 'manajer'], true)
            ? 'dashboard-eksekutif'
            : (self::DASHBOARD_DIVISI[$user->division?->code ?? ''] ?? null);

        if (! $slug || ! $this->permissions->allows($user, $slug)) {
            return null;
        }

        return Menu::query()->active()->where('slug', $slug)->first()?->url();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function menuPertama(array $items): ?string
    {
        foreach ($items as $item) {
            if (! empty($item['url'])) {
                return $item['url'];
            }

            if ($url = $this->menuPertama($item['children'] ?? [])) {
                return $url;
            }
        }

        return null;
    }
}
