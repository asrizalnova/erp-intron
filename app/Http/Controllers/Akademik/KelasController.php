<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Sensei;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Kelas — kelas/batch pelatihan bahasa Jepang, levelnya, jadwal,
 * sensei pengajar, dan siswa di dalamnya.
 */
class KelasController extends Controller
{
    private const MODULE = 'akademik-kelas';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'level' => $request->string('level')->value(),
        ];

        $kelas = Kelas::query()
            ->withCount([
                'siswa',
                'siswa as siswa_aktif_count' => fn ($q) => $q->where('status_pelatihan', AkademikOption::SISWA_PELATIHAN),
            ])
            ->withExists(['absensi', 'nilai'])
            ->when($filters['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->where('nama_kelas', 'like', "%{$v}%")->orWhere('pengajar', 'like', "%{$v}%")))
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['level'], fn ($q, $v) => $q->where('level', $v))
            ->orderByRaw("FIELD(status, 'Berjalan', 'Persiapan', 'Selesai', 'Batal')")
            ->orderBy('urutan')
            ->orderByDesc('tanggal_mulai')
            ->get()
            ->map(fn (Kelas $k): array => [
                ...$this->baris($k),
                'siswa' => $k->siswa_count,
                'siswa_aktif' => $k->siswa_aktif_count,
                'boleh_dihapus' => $k->siswa_count === 0 && ! $k->absensi_exists && ! $k->nilai_exists,
            ]);

        return Inertia::render('Akademik/Kelas/Index', [
            'daftar' => $kelas,
            'filters' => $filters,
            'ringkasan' => collect(AkademikOption::statusKelas())
                ->mapWithKeys(fn ($s) => [$s => Kelas::query()->where('status', $s)->count()]),
            'opsi' => [
                'level' => AkademikOption::level(),
                'status' => AkademikOption::opsi(AkademikOption::statusKelas()),
                'warna' => AkademikOption::warna(),
                'sensei' => Sensei::query()->where('status', AkademikOption::SENSEI_AKTIF)->orderBy('nama_sensei')
                    ->pluck('nama_sensei')->map(fn ($n) => ['value' => $n, 'label' => $n]),
                'urutan_berikut' => (int) Kelas::query()->max('urutan') + 1,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kelas = Kelas::create([...$this->validasi($request), 'pic' => $request->user()->username]);

        $this->logger->log('created', "Tambah kelas {$kelas->nama_kelas}", self::MODULE, $kelas);

        return back()->with('success', __('Kelas :nama ditambahkan.', ['nama' => $kelas->nama_kelas]));
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $kelas->update($this->validasi($request, $kelas));

        $this->logger->log('updated', "Ubah kelas {$kelas->nama_kelas}", self::MODULE, $kelas);

        return back()->with('success', __('Kelas :nama diperbarui.', ['nama' => $kelas->nama_kelas]));
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->siswa()->exists() || $kelas->absensi()->exists() || $kelas->nilai()->exists()) {
            return back()->with('error', __('Kelas ini sudah punya siswa atau catatan absensi/nilai, jadi tidak bisa dihapus. Ubah statusnya jadi Selesai atau Batal.'));
        }

        $nama = $kelas->nama_kelas;
        $this->logger->log('deleted', "Hapus kelas {$nama}", self::MODULE, $kelas);
        $kelas->delete();

        return back()->with('success', __('Kelas :nama dihapus.', ['nama' => $nama]));
    }

    /** @return array<string, mixed> */
    public static function baris(Kelas $k): array
    {
        $mulai = $k->tanggal_mulai;
        $selesai = $k->tanggal_selesai_rencana;
        $persen = 0;

        if ($mulai && $selesai && $selesai->gt($mulai)) {
            $total = $mulai->diffInDays($selesai);
            $jalan = max(0, min($total, $mulai->diffInDays(now()->startOfDay(), false)));
            $persen = (int) round($jalan / $total * 100);
        }

        if ($k->status === AkademikOption::KELAS_SELESAI) {
            $persen = 100;
        }

        return [
            'id' => $k->id,
            'nama_kelas' => $k->nama_kelas,
            'level' => $k->level,
            'pengajar' => $k->pengajar,
            'status' => $k->status,
            'urutan' => $k->urutan,
            'catatan' => $k->catatan,
            'tanggal_mulai' => $mulai?->format('Y-m-d'),
            'tanggal_selesai_rencana' => $selesai?->format('Y-m-d'),
            'periode' => trim(self::tgl($mulai).' – '.self::tgl($selesai), ' –'),
            'minggu' => $mulai && $selesai ? (int) ceil($mulai->diffInDays($selesai) / 7) : null,
            'persen' => $persen,
        ];
    }

    private static function tgl(?Carbon $d): string
    {
        return $d?->locale('id')->translatedFormat('d M Y') ?? '';
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request, ?Kelas $kelas = null): array
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:150', Rule::unique('akademik_kelas', 'nama_kelas')->ignore($kelas?->id)],
            'level' => ['required', Rule::in(AkademikOption::levelNilai())],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            // Dibandingkan sebagai teks: PHP server 32-bit tidak kuat tanggal > 2038.
            'tanggal_selesai_rencana' => ['required', 'date_format:Y-m-d', function ($attr, $value, $gagal) use ($request): void {
                if ((string) $value <= (string) $request->input('tanggal_mulai')) {
                    $gagal(__('Rencana selesai harus setelah tanggal mulai.'));
                }
            }],
            'pengajar' => ['required', 'string', 'max:150', Rule::exists('akademik_sensei', 'nama_sensei')],
            'status' => ['required', Rule::in(AkademikOption::statusKelas())],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'pengajar.exists' => __('Sensei tidak ditemukan. Pilih dari daftar sensei.'),
            'level.in' => __('Level tidak dikenal.'),
        ], [
            'nama_kelas' => 'nama kelas', 'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai_rencana' => 'rencana selesai', 'pengajar' => 'sensei pengajar',
        ]);

        return [...$data, 'urutan' => (int) ($data['urutan'] ?? 0)];
    }
}
