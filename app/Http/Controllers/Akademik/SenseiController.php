<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Sensei;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Sensei — data pengajar, level yang diampu, akun login yang
 * terhubung (supaya dashboard bisa menampilkan "kelas saya"), dan beban
 * mengajarnya.
 */
class SenseiController extends Controller
{
    private const MODULE = 'akademik-sensei';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
        ];

        $kelas = Kelas::query()->withCount('siswa')->get()->groupBy('pengajar');
        $akun = User::query()->get(['username', 'name'])->keyBy('username');

        $daftar = Sensei::query()
            ->when($filters['cari'], fn ($q, $v) => $q->where('nama_sensei', 'like', "%{$v}%"))
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->orderByRaw("status = 'Aktif' DESC")
            ->orderBy('nama_sensei')
            ->get()
            ->map(function (Sensei $s) use ($kelas, $akun): array {
                $miliknya = $kelas->get($s->nama_sensei, collect());
                $aktif = $miliknya->whereIn('status', [AkademikOption::KELAS_BERJALAN, AkademikOption::KELAS_PERSIAPAN]);

                return [
                    'id' => $s->id,
                    'nama_sensei' => $s->nama_sensei,
                    'level' => $s->level,
                    'login' => $s->login,
                    'akun' => $s->login ? ($akun->get($s->login)?->name ?? null) : null,
                    'status' => $s->status,
                    'catatan' => $s->catatan,
                    'kelas_aktif' => $aktif->map(fn ($k) => ['nama' => $k->nama_kelas, 'status' => $k->status, 'siswa' => $k->siswa_count])->values(),
                    'siswa_aktif' => $aktif->sum('siswa_count'),
                    'kelas_total' => $miliknya->count(),
                ];
            });

        return Inertia::render('Akademik/Sensei/Index', [
            'daftar' => $daftar,
            'filters' => $filters,
            'opsi' => [
                'level' => AkademikOption::level(),
                'status' => AkademikOption::opsi(AkademikOption::statusSensei()),
                'warna' => AkademikOption::warna(),
                'akun' => User::query()->where('is_active', true)->orderBy('name')->get(['username', 'name'])
                    ->map(fn ($u) => ['value' => $u->username, 'label' => "{$u->name} ({$u->username})"]),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $sensei = Sensei::create([...$this->validasi($request), 'pic' => $request->user()->username]);

        $this->logger->log('created', "Tambah sensei {$sensei->nama_sensei}", self::MODULE, $sensei);

        return back()->with('success', __('Sensei :nama ditambahkan.', ['nama' => $sensei->nama_sensei]));
    }

    public function update(Request $request, Sensei $sensei): RedirectResponse
    {
        $data = $this->validasi($request, $sensei);
        $namaLama = $sensei->nama_sensei;

        DB::transaction(function () use ($sensei, $data, $namaLama): void {
            $sensei->update($data);

            // Kelas menyimpan nama pengajar, jadi ikut diganti bila nama sensei berubah.
            if ($namaLama !== $sensei->nama_sensei) {
                Kelas::query()->where('pengajar', $namaLama)->update(['pengajar' => $sensei->nama_sensei]);
            }
        });

        $this->logger->log('updated', "Ubah sensei {$sensei->nama_sensei}", self::MODULE, $sensei);

        return back()->with('success', __('Sensei :nama diperbarui.', ['nama' => $sensei->nama_sensei]));
    }

    public function destroy(Sensei $sensei): RedirectResponse
    {
        if (Kelas::query()->where('pengajar', $sensei->nama_sensei)->exists()) {
            return back()->with('error', __('Sensei ini tercatat sebagai pengajar kelas, jadi tidak bisa dihapus. Nonaktifkan saja.'));
        }

        $nama = $sensei->nama_sensei;
        $this->logger->log('deleted', "Hapus sensei {$nama}", self::MODULE, $sensei);
        $sensei->delete();

        return back()->with('success', __('Sensei :nama dihapus.', ['nama' => $nama]));
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request, ?Sensei $sensei = null): array
    {
        $data = $request->validate([
            'nama_sensei' => ['required', 'string', 'max:150', Rule::unique('akademik_sensei', 'nama_sensei')->ignore($sensei?->id)],
            'level' => ['required', Rule::in(AkademikOption::levelNilai())],
            'login' => ['nullable', 'string', 'max:100', Rule::exists('system_users', 'username'), Rule::unique('akademik_sensei', 'login')->ignore($sensei?->id)],
            'status' => ['required', Rule::in(AkademikOption::statusSensei())],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'login.unique' => __('Akun ini sudah terhubung ke sensei lain.'),
            'login.exists' => __('Akun login tidak ditemukan.'),
            'level.in' => __('Level tidak dikenal.'),
        ], [
            'nama_sensei' => 'nama sensei', 'login' => 'akun login',
        ]);

        return [...$data, 'login' => ($data['login'] ?? null) ?: null];
    }
}
