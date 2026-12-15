<?php

declare(strict_types=1);

namespace App\Http\Controllers\Umum;

use App\Http\Controllers\Controller;
use App\Http\Resources\TodoResource;
use App\Models\Division;
use App\Models\TodoHarian;
use App\Support\TodoOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class TodoMonitorController extends Controller
{
    private const MODULE = 'todolist-monitor';

    /**
     * Menampilkan monitor To Do seluruh staf.
     */
    public function index(Request $request): Response
    {
        $divisi = $request->string('divisi')->value();
        $role = $request->string('role')->value();
        $tanggal = $request->string('tanggal')->value();

        $bulan = (int) ($request->integer('bulan') ?: now()->month);
        $tahun = (int) ($request->integer('tahun') ?: now()->year);

        /*
         * Menghubungkan tabel system_todo_harian dengan system_users
         * menggunakan username.
         *
         * LEFT JOIN digunakan agar tugas tetap tampil meskipun
         * username tidak ditemukan di system_users.
         */
        $items = TodoHarian::query()
            ->leftJoin(
                'system_users',
                'system_todo_harian.username',
                '=',
                'system_users.username'
            )
            ->select('system_todo_harian.*')
            ->addSelect('system_users.position as role')

            // Filter divisi
            ->when(
                $divisi,
                fn ($q, $v) => $q->where('system_todo_harian.divisi', $v)
            )

            // Filter role / posisi
            ->when(
                $role,
                fn ($q, $v) => $q->where('system_users.position', $v)
            )

            // Filter tanggal atau bulan dan tahun
            ->when(
                $tanggal,
                fn ($q, $v) => $q->tanggal($v),
                fn ($q) => $q->bulan($bulan, $tahun)
            )

            ->orderBy('system_todo_harian.divisi')
            ->orderBy('system_todo_harian.nama_staf')
            ->orderByDesc('system_todo_harian.tanggal_dibuat')
            ->get();

        return Inertia::render('Umum/Todo/Monitor', [
            'items' => $items->map(function (TodoHarian $todo): array {
                $data = TodoResource::make($todo)->resolve();

                // Tambahkan posisi dari system_users
                $data['role'] = $todo->role;

                return $data;
            }),

            'rekap' => $this->rekapPerDivisi($items),

            'filters' => [
                'divisi' => $divisi,
                'role' => $role,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'tanggal' => $tanggal,
            ],

            'opsi' => [
                // Daftar divisi
                'divisi' => Division::query()
                    ->orderBy('name')
                    ->pluck('name'),

                // Daftar role / posisi
                'role' => DB::table('system_users')
                    ->whereNotNull('position')
                    ->where('position', '<>', '')
                    ->distinct()
                    ->orderBy('position')
                    ->pluck('position'),

                'status' => TodoOption::status(),
                'warna' => TodoOption::warna(),
            ],
        ]);
    }

    /**
     * Menghapus tugas dari halaman monitor.
     */
    public function destroy(string $id): RedirectResponse
    {
        $todo = TodoHarian::query()->findOrFail($id);

        $todo->delete();

        return back()->with('success', __('Tugas berhasil dihapus.'));
    }

    /**
     * Rekap jumlah tugas dan yang selesai, per divisi.
     *
     * @param \Illuminate\Support\Collection<int, TodoHarian> $items
     * @return array<int, array{divisi: string, total: int, selesai: int}>
     */
    private function rekapPerDivisi($items): array
    {
        return $items
            ->groupBy(fn (TodoHarian $t): string => $t->divisi ?: 'Tanpa Divisi')
            ->map(fn ($grup, string $divisi): array => [
                'divisi' => $divisi,
                'total' => $grup->count(),
                'selesai' => $grup
                    ->filter(fn (TodoHarian $t): bool => $t->selesai())
                    ->count(),
            ])
            ->sortBy('divisi')
            ->values()
            ->all();
    }
}
