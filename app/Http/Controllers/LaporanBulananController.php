<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\LaporanBulananService;
use App\Services\LaporanPribadiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Laporan Bulanan.
 *
 *  - Semua pengguna: laporan pribadinya sendiri (angka otomatis dari data yang
 *    dia input di sistem + isian pekerjaan lain + catatan), bisa diunduh PDF.
 *  - Direktur, Manajer, Superadmin: boleh membuka laporan pribadi staf lain
 *    (hanya baca) dan rekap "Semua Divisi".
 */
class LaporanBulananController extends Controller
{
    public function __construct(
        private readonly LaporanBulananService $divisi,
        private readonly LaporanPribadiService $pribadi,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): Response
    {
        $saya = $request->user();
        $pimpinan = $this->pimpinan($saya);
        $tab = $pimpinan && $request->string('tab')->value() === 'divisi' ? 'divisi' : 'saya';
        $bulan = $this->bulan($request);
        $target = $this->target($request);

        return Inertia::render('Laporan/Bulanan', [
            'tab' => $tab,
            'pimpinan' => $pimpinan,
            'bolehUbah' => $target->is($saya),
            'laporan' => $tab === 'saya' ? $this->pribadi->susun($target, $bulan) : null,
            'laporanDivisi' => $tab === 'divisi' ? $this->divisi->susun($bulan) : null,
            'opsi' => [
                'periode' => $this->divisi->pilihanPeriode(),
                'periode_terpilih' => $bulan->format('Y-m'),
                'pengguna' => $pimpinan
                    ? User::query()->with('role:id,name')->where('is_active', true)->orderBy('name')->get(['id', 'username', 'name', 'role_id'])
                        ->map(fn (User $u): array => ['value' => $u->username, 'label' => $u->name.($u->role ? " ({$u->role->name})" : '')])->all()
                    : [],
                'username' => $target->username,
            ],
        ]);
    }

    /** Simpan isian pekerjaan lain + catatan, hanya untuk laporan sendiri. */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'otomatis' => ['array', 'max:50'],
            'otomatis.*.kunci' => ['required', 'string', 'max:60'],
            'otomatis.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'manual' => ['array', 'max:50'],
            'manual.*.kunci' => ['nullable', 'string', 'max:60'],
            'manual.*.label' => ['nullable', 'string', 'max:150'],
            'manual.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'manual.*.satuan' => ['nullable', 'string', 'max:30'],
            'pencapaian' => ['nullable', 'string', 'max:5000'],
            'kendala' => ['nullable', 'string', 'max:5000'],
            'rencana' => ['nullable', 'string', 'max:5000'],
        ], [], ['manual.*.nilai' => 'jumlah']);

        $this->pribadi->simpan($request->user(), $data['periode'], $data);

        $this->logger->log('updated', "Mengisi laporan bulanan {$data['periode']}", 'laporan-bulanan');

        return back()->with('success', __('Laporan bulanan tersimpan.'));
    }

    public function pdf(Request $request): HttpResponse
    {
        $bulan = $this->bulan($request);
        $kop = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/kop-surat-intron.jpg')));
        $cetak = ['pencetak' => $request->user()->name, 'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y H:i'), 'kop' => $kop];

        if ($request->string('jenis')->value() === 'divisi') {
            abort_unless($this->pimpinan($request->user()), 403);
            $data = $this->divisi->susun($bulan);
            $this->logger->log('exported', "Unduh Laporan Bulanan Semua Divisi {$data['judul']}", 'laporan-bulanan');

            return app('dompdf.wrapper')->loadView('laporan.bulanan', ['l' => $data, ...$cetak])
                ->setPaper('a4')->download('Laporan_Bulanan_Semua_Divisi_'.$data['periode'].'.pdf');
        }

        $target = $this->target($request);
        $data = $this->pribadi->susun($target, $bulan);
        $this->logger->log('exported', "Unduh Laporan Bulanan {$target->name} {$data['judul']}", 'laporan-bulanan');

        return app('dompdf.wrapper')->loadView('laporan.bulanan-pribadi', ['l' => $data, ...$cetak])
            ->setPaper('a4')->download('Laporan_Bulanan_'.preg_replace('/[^A-Za-z0-9]+/', '-', $target->name).'_'.$data['periode'].'.pdf');
    }

    private function pimpinan(User $user): bool
    {
        $user->loadMissing('role');

        return $user->isSuperAdmin() || in_array($user->role?->slug, ['direktur', 'manajer'], true);
    }

    /** Pengguna yang laporannya dibuka: diri sendiri, atau staf pilihan untuk pimpinan. */
    private function target(Request $request): User
    {
        $saya = $request->user();
        $username = $request->string('username')->value();

        if ($username === '' || ! $this->pimpinan($saya)) {
            return $saya;
        }

        return User::query()->where('username', $username)->first() ?? $saya;
    }

    /** Periode dari ?periode=YYYY-MM; bawaan bulan berjalan. */
    private function bulan(Request $request): Carbon
    {
        $p = $request->string('periode')->value();

        return preg_match('/^\d{4}-\d{2}$/', $p)
            ? Carbon::createFromFormat('Y-m-d', $p.'-01')->startOfMonth()
            : now()->startOfMonth();
    }
}
