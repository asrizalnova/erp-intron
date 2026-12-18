<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\Division;
use App\Models\Jabatan;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const MODULE = 'master-users';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
            'role_id' => $request->integer('role_id') ?: null,
            'division_id' => $request->integer('division_id') ?: null,
            'status' => $request->string('status')->value(),
        ];

        $users = User::query()
            ->with(['role', 'division', 'jabatan', 'atasan'])
            ->search($filters['search'])
            ->when($filters['role_id'], fn ($query, $roleId) => $query->where('role_id', $roleId))
            ->when($filters['division_id'], fn ($query, $divisionId) => $query->where('division_id', $divisionId))
            ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user): array => UserResource::make($user)->resolve());

        return Inertia::render('Master/Users/Index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::assignable()->orderBy('sort_order')->orderBy('name')
                ->get(['id', 'name', 'is_superadmin']),
            'divisions' => Division::active()->orderBy('sort_order')->orderBy('name')
                ->get(['id', 'name', 'code']),

            // Dipakai dropdown Jabatan dan Atasan di form pengguna. Keduanya
            // menentukan KPI: jabatan memilih indikator mana yang dipakai,
            // atasan menentukan siapa penilai tahap kedua.
            'jabatan' => Jabatan::query()->where('status', 'Aktif')
                ->orderBy('nama')->get(['id', 'nama']),
            'atasan' => User::query()->active()->orderBy('name')
                ->get(['id', 'name', 'username']),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $this->hanyaSuperadminTanpaKpi($request, $this->selaraskanJabatan($request->validated()));

        $this->guardSuperadminRole($request, (int) $data['role_id']);

        $user = User::create($data);

        $this->logger->log('created', "Menambah pengguna {$user->name}", self::MODULE, $user);

        return back()->with('success', __('Pengguna :name berhasil ditambahkan.', ['name' => $user->name]));
    }

    /**
     * Penanda "tidak dinilai KPI" hanya boleh diubah Superadmin.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function hanyaSuperadminTanpaKpi(UserRequest $request, array $data): array
    {
        if (! $request->user()->isSuperAdmin()) {
            unset($data['tanpa_kpi']);
        }

        return $data;
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->guardManageTarget($request, $user);

        $data = $this->hanyaSuperadminTanpaKpi($request, $this->selaraskanJabatan($request->validated()));

        $this->guardSuperadminRole($request, (int) $data['role_id']);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // Jangan sampai superadmin terakhir menonaktifkan dirinya sendiri.
        if ($user->id === $request->user()->id && ! $data['is_active']) {
            return back()->with('error', __('Anda tidak bisa menonaktifkan akun sendiri.'));
        }

        $user->update($data);

        $this->logger->log('updated', "Memperbarui pengguna {$user->name}", self::MODULE, $user);

        return back()->with('success', __('Pengguna :name berhasil diperbarui.', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardManageTarget($request, $user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', __('Anda tidak bisa menghapus akun sendiri.'));
        }

        if ($this->isLastSuperadmin($user)) {
            return back()->with('error', __('Minimal harus ada satu akun superadmin yang aktif.'));
        }

        $name = $user->name;
        $user->delete();

        $this->logger->log('deleted', "Menghapus pengguna {$name}", self::MODULE, $user);

        return back()->with('success', __('Pengguna :name berhasil dihapus.', ['name' => $name]));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->guardManageTarget($request, $user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', __('Anda tidak bisa mengubah status akun sendiri.'));
        }

        if ($user->is_active && $this->isLastSuperadmin($user)) {
            return back()->with('error', __('Minimal harus ada satu akun superadmin yang aktif.'));
        }

        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan'; // diterjemahkan di pesan flash

        $this->logger->log('updated', "Akun {$user->name} {$status}", self::MODULE, $user);

        return back()->with('success', __('Akun :name berhasil :status.', ['name' => $user->name, 'status' => __($status)]));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->guardManageTarget($request, $user);

        $password = Str::password(10, symbols: false);

        $user->update(['password' => $password]);

        $this->logger->log('updated', "Mereset password pengguna {$user->name}", self::MODULE, $user);

        return back()->with('warning', __('Password :name direset menjadi: :password (catat dan berikan ke yang bersangkutan).', ['name' => $user->name, 'password' => $password]));
    }

    /**
     * Samakan kolom `position` dengan jabatan yang dipilih.
     *
     * Ada dua kolom jabatan di tabel users. `position` berupa teks bebas,
     * warisan versi lama, dan masih dipakai tabel pengguna serta halaman
     * profil. `jabatan_id` menunjuk ke Master Jabatan dan itulah yang dibaca
     * KPI untuk menentukan indikator seseorang. Form hanya mengisi jabatan_id,
     * lalu teksnya disalin di sini supaya kedua kolom tidak pernah berbeda isi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function selaraskanJabatan(array $data): array
    {
        $data['position'] = blank($data['jabatan_id'] ?? null)
            ? null
            : Jabatan::find($data['jabatan_id'])?->nama;

        return $data;
    }

    /**
     * Hanya superadmin yang boleh mengelola akun superadmin lain.
     */
    private function guardManageTarget(Request $request, User $user): void
    {
        abort_if(
            $user->loadMissing('role')->isSuperAdmin() && ! $request->user()->isSuperAdmin(),
            403,
            __('Hanya superadmin yang boleh mengelola akun superadmin.'),
        );
    }

    /**
     * Hanya superadmin yang boleh memberikan role superadmin.
     */
    private function guardSuperadminRole(Request $request, int $roleId): void
    {
        $role = Role::find($roleId);

        abort_if(
            (bool) $role?->is_superadmin && ! $request->user()->isSuperAdmin(),
            403,
            __('Hanya superadmin yang boleh memberikan role superadmin.'),
        );
    }

    private function isLastSuperadmin(User $user): bool
    {
        if (! $user->loadMissing('role')->isSuperAdmin()) {
            return false;
        }

        $remaining = User::query()
            ->active()
            ->where('id', '!=', $user->id)
            ->whereHas('role', fn ($query) => $query->where('is_superadmin', true))
            ->count();

        return $remaining === 0;
    }
}