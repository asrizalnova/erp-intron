<?php

namespace App\Http\Controllers;

use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Services\LandingPageService;
use App\Services\MenuService;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly LandingPageService $landing,
        private readonly MenuService $menus,
    ) {}

    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        // User divisi yang punya dashboard sendiri (mis. Marketing) langsung
        // diarahkan ke sana. Superadmin tetap melihat dashboard umum.
        if (! $user->isSuperAdmin() && ($url = $this->landing->dashboardDivisi($user))) {
            return redirect()->to($url);
        }

        $canSeeUsers = $this->permissions->allows($user, 'master-users');
        $canSeeLogs = $this->permissions->allows($user, 'master-activity-logs');

        // Statistik sistem (user, role, divisi, menu) hanya untuk yang
        // diberi akses Master Data. User lain cukup melihat menu miliknya.
        $canSeeSystem = $user->isSuperAdmin()
            || $this->permissions->allows($user, 'master-users')
            || $this->permissions->allows($user, 'master-roles')
            || $this->permissions->allows($user, 'master-divisions');

        if (! $canSeeSystem) {
            return Inertia::render('Dashboard', [
                'canSeeSystem' => false,
                'shortcuts' => $this->shortcuts($this->menus->navigationFor($user)),
                'me' => [
                    'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
                ],
            ]);
        }

        return Inertia::render('Dashboard', [
            'canSeeSystem' => true,
            'shortcuts' => [],
            'stats' => [
                'users' => User::count(),
                'users_active' => User::active()->count(),
                'roles' => Role::count(),
                'divisions' => Division::count(),
                'menus' => Menu::count(),
            ],

            'divisionBreakdown' => Division::query()
                ->withCount('users')
                ->orderByDesc('users_count')
                ->take(8)
                ->get()
                ->map(fn (Division $division): array => [
                    'name' => $division->name,
                    'code' => $division->code,
                    'users_count' => $division->users_count,
                ]),

            'roleBreakdown' => Role::query()
                ->withCount('users')
                ->orderByDesc('users_count')
                ->take(8)
                ->get()
                ->map(fn (Role $role): array => [
                    'name' => $role->name,
                    'users_count' => $role->users_count,
                ]),

            'recentUsers' => $canSeeUsers
                ? UserResource::collection(
                    User::with(['role', 'division'])->latest()->take(5)->get()
                )->resolve()
                : [],

            'recentLogs' => $canSeeLogs
                ? ActivityLogResource::collection(
                    ActivityLog::query()->latest()->take(8)->get()
                )->resolve()
                : [],

            ...($canSeeLogs ? $this->grafikAktivitas() : []),

            'me' => [
                'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Grafik aktivitas: tren 14 hari (semua aktivitas vs login), modul paling
     * sibuk dan jenis aktivitas 30 hari terakhir.
     *
     * @return array<string, mixed>
     */
    private function grafikAktivitas(): array
    {
        $mulai = now()->subDays(13)->startOfDay();

        $harian = ActivityLog::query()
            ->where('created_at', '>=', $mulai)
            ->selectRaw("DATE(created_at) AS tgl, COUNT(*) AS total, SUM(event = 'login') AS login")
            ->groupBy('tgl')
            ->get()
            ->keyBy('tgl');

        $tren = collect(range(0, 13))->map(function (int $i) use ($mulai, $harian): array {
            $tgl = $mulai->copy()->addDays($i);
            $baris = $harian->get($tgl->toDateString());

            return [
                'bulan' => $tgl->toDateString(),
                'label' => $tgl->locale('id')->translatedFormat('d M'),
                'jumlah' => (int) ($baris->total ?? 0),
                'lulus' => (int) ($baris->login ?? 0),
            ];
        });

        $sebulan = ActivityLog::query()->where('created_at', '>=', now()->subDays(30));

        // Nama modul diambil dari nama menu bila slug-nya cocok; beberapa
        // controller mencatat modul dengan nama sendiri.
        $namaMenu = Menu::query()->pluck('name', 'slug')->merge([
            'rfa-review' => 'RFA - Review Finance',
            'rfa-saya' => 'RFA Saya',
            'lpj-review' => 'Review LPJ',
            'lpj-saya' => 'LPJ Saya',
        ]);

        $namaEvent = [
            'login' => 'Login', 'logout' => 'Logout', 'created' => 'Tambah data', 'updated' => 'Ubah data',
            'deleted' => 'Hapus data', 'exported' => 'Ekspor', 'approved' => 'Setujui', 'rejected' => 'Tolak',
        ];

        $modul = (clone $sebulan)
            ->where('module', '!=', 'auth')
            ->selectRaw('module, COUNT(*) AS n')
            ->groupBy('module')
            ->orderByDesc('n')
            ->limit(8)
            ->get()
            ->map(fn ($r): array => [
                'label' => $namaMenu[$r->module] ?? Str::headline((string) $r->module),
                'jumlah' => (int) $r->n,
            ]);

        $jenis = (clone $sebulan)
            ->selectRaw('event, COUNT(*) AS n')
            ->groupBy('event')
            ->orderByDesc('n')
            ->get()
            ->map(fn ($r): array => ['label' => $namaEvent[$r->event] ?? Str::headline((string) $r->event), 'jumlah' => (int) $r->n]);

        return [
            'aktivitasHarian' => $tren,
            'aktivitasModul' => $modul,
            'aktivitasJenis' => $jenis,
        ];
    }

    /**
     * Menu yang boleh dibuka user (selain dashboard ini), untuk pintasan.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{name: string, icon: ?string, url: string, group: ?string, group_icon: ?string, description: ?string}>
     */
    private function shortcuts(array $items, ?string $group = null, ?string $groupIcon = null): array
    {
        $hasil = [];

        foreach ($items as $item) {
            if (! empty($item['url']) && $item['slug'] !== 'dashboard') {
                $hasil[] = [
                    'name' => $item['name'],
                    'icon' => $item['icon'],
                    'url' => $item['url'],
                    'group' => $group,
                    'group_icon' => $groupIcon,
                    'description' => $item['description'] ?? null,
                ];
            }

            if (! empty($item['children'])) {
                $hasil = [...$hasil, ...$this->shortcuts($item['children'], $item['name'], $item['icon'] ?? null)];
            }
        }

        return $hasil;
    }
}
