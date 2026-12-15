<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\UjianSertifikasi;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use App\Support\AkademikOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Ujian JFT Basic A2 & tes keterampilan SSW per siswa (jadwal, skor, hasil,
 * akun Prometric). Lulus keduanya = siap masuk Job Matching.
 * Hasil JFT ditentukan dari skor (lulus >= 200); hasil SSW dipilih manual
 * karena batas lulusnya beda per bidang.
 */
class UjianSertifikasiController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-ujiansertifikasi';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $f = $this->filter($request);
        $daftar = $this->daftarKelas($f['level']);
        // Password Prometric hanya dikirim ke yang boleh mengubah data.
        $lihatPassword = (bool) app(PermissionService::class)->allows($request->user(), self::MODULE, 'update');

        $ujian = $this->query($f)
            ->with('siswa:id,nama_calon,kelas_id', 'siswa.kelas:id,nama_kelas,level')
            ->orderByRaw('tanggal_ujian IS NULL')->orderByDesc('tanggal_ujian')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Ringkasan per siswa (sesuai filter): siapa saja yang sudah lulus JFT / SSW.
        $lulus = $this->query($f)->where('hasil', AkademikOption::SERT_LULUS)->get(['siswa_id', 'jenis_ujian']);
        $lulusJft = $lulus->where('jenis_ujian', AkademikOption::JFT)->pluck('siswa_id')->unique();
        $lulusSsw = $lulus->where('jenis_ujian', AkademikOption::SSW)->pluck('siswa_id')->unique();

        return Inertia::render('Akademik/UjianSertifikasi/Index', [
            'data' => $ujian->through(fn (UjianSertifikasi $u): array => [
                'id' => $u->id,
                'siswa_id' => $u->siswa_id,
                'nama' => $u->siswa?->nama_calon ?? $u->nama_siswa,
                'kelas_id' => $u->siswa?->kelas_id,
                'kelas' => $u->siswa?->kelas?->nama_kelas,
                'level' => $u->siswa?->kelas?->level,
                'jenis_ujian' => $u->jenis_ujian,
                'bidang_ssw' => $u->bidang_ssw,
                'tanggal_ujian' => $u->tanggal_ujian?->format('Y-m-d'),
                'tanggal_label' => $u->tanggal_ujian?->locale('id')->translatedFormat('d M Y'),
                'akan_datang' => $u->tanggal_ujian && $u->tanggal_ujian->toDateString() >= now()->toDateString(),
                'hasil' => $u->hasil ?: AkademikOption::SERT_TERJADWAL,
                'poin' => $u->poin === null ? null : (float) $u->poin,
                'id_prometric' => $u->id_prometric,
                'password_prometric' => $lihatPassword ? $u->password_prometric : null,
                'catatan' => $u->catatan,
                'pic' => $u->pic,
            ]),
            'filter' => $f,
            'ringkasan' => [
                'total' => $this->query($f)->count(),
                'terjadwal' => $this->query($f)->where('tanggal_ujian', '>=', now()->toDateString())->where(fn ($q) => $q->whereNull('hasil')->orWhere('hasil', AkademikOption::SERT_TERJADWAL))->count(),
                'lulus_jft' => $lulusJft->count(),
                'lulus_ssw' => $lulusSsw->count(),
                'siap' => $this->siapJobMatching($f),
            ],
            // Siswa lulus SSW per bidang (ikut filter level/kelas/tanggal/cari), urut terbanyak.
            'per_bidang' => $this->lulusPerBidang($f),
            'opsi' => [
                'level' => AkademikOption::level(),
                'kelas' => $this->opsiKelas($daftar),
                'jenis' => AkademikOption::opsi([AkademikOption::JFT, AkademikOption::SSW]),
                'hasil' => AkademikOption::opsi(AkademikOption::hasilSertifikasi()),
                'bidang' => AkademikOption::opsi(AkademikOption::BIDANG_SSW),
                // Form: pilih kelas lalu siswanya (siswa yang keluar tidak ditampilkan).
                'kelas_form' => $this->opsiKelas($this->daftarKelas()),
                'siswa' => Siswa::query()->whereNotNull('kelas_id')->where('status_pelatihan', '!=', AkademikOption::SISWA_KELUAR)
                    ->orderBy('nama_calon')->get(['id', 'nama_calon', 'kelas_id'])
                    ->map(fn (Siswa $s) => ['value' => (string) $s->id, 'label' => $s->nama_calon, 'kelas_id' => (string) $s->kelas_id])->all(),
                'jft_lulus' => AkademikOption::JFT_LULUS,
                'jft_maks' => AkademikOption::JFT_SKOR_MAKS,
                'hari_ini' => now()->toDateString(),
                'lihat_password' => $lihatPassword,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $ujian = UjianSertifikasi::create([...$data, 'pic' => $request->user()->name]);

        $this->logger->log('created', "Ujian {$ujian->jenis_ujian} {$ujian->nama_siswa}", self::MODULE, $ujian);

        return back()->with('success', __('Ujian :jenis :nama tersimpan.', ['jenis' => $ujian->jenis_ujian, 'nama' => $ujian->nama_siswa]));
    }

    public function update(Request $request, UjianSertifikasi $ujian): RedirectResponse
    {
        $data = $this->validasi($request, $ujian);
        $ujian->update([...$data, 'pic' => $request->user()->name]);

        $this->logger->log('updated', "Ubah ujian {$ujian->jenis_ujian} {$ujian->nama_siswa}", self::MODULE, $ujian);

        return back()->with('success', __('Ujian :jenis :nama diperbarui.', ['jenis' => $ujian->jenis_ujian, 'nama' => $ujian->nama_siswa]));
    }

    public function destroy(UjianSertifikasi $ujian): RedirectResponse
    {
        $label = "{$ujian->jenis_ujian} {$ujian->nama_siswa}";
        $ujian->delete();

        $this->logger->log('deleted', "Hapus ujian {$label}", self::MODULE);

        return back()->with('success', __('Ujian :label dihapus.', ['label' => $label]));
    }

    public function ekspor(Request $request): HttpResponse
    {
        return $this->unduhExcel($request, ...$this->rekap($request));
    }

    public function pdf(Request $request): HttpResponse
    {
        return $this->unduhPdf($request, ...$this->rekap($request));
    }

    /**
     * Siswa siap Job Matching (di antara siswa yang tercatat sesuai filter):
     * Program TG minimal satu LULUS JFT Basic A2 dan satu LULUS SSW; Program GJ selalu siap.
     */
    private function siapJobMatching(array $f): int
    {
        $siswa = $this->query($f)->distinct()->pluck('siswa_id');
        $lulus = UjianSertifikasi::lulusPerSiswa($siswa);

        return Siswa::query()->whereIn('id', $siswa)->pluck('program', 'id')
            ->filter(fn ($program, $id) => UjianSertifikasi::siapJobMatching($program, $lulus->get($id)))
            ->count();
    }

    /** @return list<array{bidang: string, jumlah: int}> */
    private function lulusPerBidang(array $f): array
    {
        $jumlah = $this->query([...$f, 'jenis' => AkademikOption::SSW, 'hasil' => AkademikOption::SERT_LULUS])
            ->get(['siswa_id', 'bidang_ssw'])
            ->groupBy('bidang_ssw')
            ->map(fn ($g) => $g->pluck('siswa_id')->unique()->count());

        return collect(AkademikOption::BIDANG_SSW)
            ->map(fn ($b) => ['bidang' => $b, 'jumlah' => (int) ($jumlah[$b] ?? 0)])
            ->sortByDesc('jumlah')->values()->all(); // urutan stabil: yang sama tetap urut daftar
    }

    /** Rekap sesuai filter untuk Excel & PDF, satu tabel per kelas. Password Prometric tidak pernah ikut. */
    private function rekap(Request $request): array
    {
        $f = $this->filter($request);
        $daftar = $this->kelasPdf($request);
        $ujian = $this->query($f)->with('siswa:id,nama_calon,kelas_id')
            ->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $daftar->pluck('id')))
            ->orderBy('tanggal_ujian')->orderBy('id')->get();

        $bagian = $daftar->map(fn (Kelas $k): array => [
            'judul' => $k->nama_kelas,
            'sub' => "Level {$k->level} · Sensei {$k->pengajar} · Status kelas {$k->status}",
            'kolom' => ['No', 'Siswa', 'Ujian', 'Bidang SSW', 'Tanggal', 'Skor', 'Hasil', 'ID Prometric', 'Catatan', 'PIC'],
            'kiri' => [3, 8, 9],
            'baris' => $ujian->filter(fn ($u) => (int) $u->siswa?->kelas_id === (int) $k->id)->values()->map(fn (UjianSertifikasi $u, int $i): array => [
                $i + 1, $u->siswa?->nama_calon ?? $u->nama_siswa, $u->jenis_ujian ?: '-', $u->bidang_ssw ?: '-',
                $u->tanggal_ujian?->format('d/m/Y') ?? '-', $u->poin === null ? '-' : (float) $u->poin,
                $u->hasil ?: AkademikOption::SERT_TERJADWAL, $u->id_prometric ?: '-', $u->catatan ?: '-', $u->pic ?: '-',
            ])->all(),
            'catatan' => 'JFT Basic A2 lulus mulai skor '.AkademikOption::JFT_LULUS.' dari '.AkademikOption::JFT_SKOR_MAKS.'. Siap Job Matching: Program TG lulus JFT & SSW, Program GJ selalu siap.',
        ])
            ->filter(fn ($b) => $b['baris'] !== [] || $request->integer('kelas'))
            ->values()->all();

        $kelas = $daftar->count() === 1 && $request->integer('kelas') ? $daftar->first()->nama_kelas : null;

        return ['Ujian JFT & SSW', [
            $f['level'] ? "Level {$f['level']}" : 'Semua level',
            $kelas ? "Kelas {$kelas}" : 'Semua kelas',
            $f['jenis'] ?: 'Semua ujian',
            $f['hasil'] ? "Hasil {$f['hasil']}" : 'Semua hasil',
            $this->labelRentang($f['dari'], $f['hingga']),
            $f['cari'] ? "Kata kunci \"{$f['cari']}\"" : '',
        ], $bagian, 'Ujian-JFT-SSW'];
    }

    /** @return array{level: string, kelas: string, jenis: string, hasil: string, dari: string, hingga: string, cari: string} */
    private function filter(Request $request): array
    {
        [$dari, $hingga] = $this->rentang($request);
        $pilih = fn (string $kunci, array $boleh): string => in_array($v = $request->string($kunci)->value(), $boleh, true) ? $v : '';

        return [
            'level' => $this->levelTerpilih($request),
            'kelas' => $request->integer('kelas') ? (string) $request->integer('kelas') : '',
            'jenis' => $pilih('jenis', [AkademikOption::JFT, AkademikOption::SSW]),
            'hasil' => $pilih('hasil', AkademikOption::hasilSertifikasi()),
            'dari' => $dari,
            'hingga' => $hingga,
            'cari' => $request->string('cari')->trim()->value(),
        ];
    }

    private function query(array $f): Builder
    {
        return UjianSertifikasi::query()
            ->when($f['level'], fn ($q, $v) => $q->whereHas('siswa.kelas', fn ($k) => $k->where('level', $v)))
            ->when($f['kelas'], fn ($q, $v) => $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', (int) $v)))
            ->when($f['jenis'], fn ($q, $v) => $q->where('jenis_ujian', $v))
            ->when($f['hasil'] === AkademikOption::SERT_TERJADWAL, fn ($q) => $q->where(fn ($w) => $w->whereNull('hasil')->orWhere('hasil', AkademikOption::SERT_TERJADWAL)))
            ->when($f['hasil'] && $f['hasil'] !== AkademikOption::SERT_TERJADWAL, fn ($q) => $q->where('hasil', $f['hasil']))
            ->when($f['dari'], fn ($q, $v) => $q->where('tanggal_ujian', '>=', $v))
            ->when($f['hingga'], fn ($q, $v) => $q->where('tanggal_ujian', '<=', $v))
            ->when($f['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->where('nama_siswa', 'like', "%{$v}%")
                ->orWhere('id_prometric', 'like', "%{$v}%")->orWhere('bidang_ssw', 'like', "%{$v}%")
                ->orWhereHas('siswa', fn ($s) => $s->where('nama_calon', 'like', "%{$v}%"))));
    }

    private function validasi(Request $request, ?UjianSertifikasi $ujian = null): array
    {
        $jft = $request->input('jenis_ujian') === AkademikOption::JFT;

        $data = $request->validate([
            'siswa_id' => ['required', 'integer', Rule::exists('akademik_siswa', 'id')],
            'jenis_ujian' => ['required', Rule::in([AkademikOption::JFT, AkademikOption::SSW])],
            'bidang_ssw' => [Rule::requiredIf(! $jft), 'nullable', Rule::in(AkademikOption::BIDANG_SSW)],
            'tanggal_ujian' => ['required', 'date_format:Y-m-d'],
            'hasil' => ['required', Rule::in(AkademikOption::hasilSertifikasi())],
            'poin' => ['nullable', 'numeric', 'min:0', 'max:'.($jft ? AkademikOption::JFT_SKOR_MAKS : 100)],
            'id_prometric' => ['nullable', 'string', 'max:100'],
            'password_prometric' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'siswa_id.required' => __('Siswa wajib dipilih.'),
            'bidang_ssw.required' => __('Bidang SSW wajib dipilih.'),
            'bidang_ssw.in' => __('Bidang SSW tidak ada di daftar.'),
            'poin.max' => $jft ? __('Skor JFT maksimal :maks.', ['maks' => AkademikOption::JFT_SKOR_MAKS]) : __('Skor SSW diisi dalam persen (0–100).'),
        ], ['tanggal_ujian' => 'tanggal ujian', 'poin' => 'skor']);

        // Hasil (selain Terjadwal) baru bisa diisi kalau ujiannya sudah lewat.
        if ($data['hasil'] !== AkademikOption::SERT_TERJADWAL && $data['tanggal_ujian'] > now()->toDateString()) {
            throw ValidationException::withMessages(['hasil' => __('Hasil baru bisa diisi setelah tanggal ujian.')]);
        }

        $data['poin'] ??= null; // field skor tidak selalu dikirim

        // JFT: hasil mengikuti skor.
        if ($jft && $data['poin'] !== null && in_array($data['hasil'], [AkademikOption::SERT_LULUS, AkademikOption::SERT_TIDAK_LULUS], true)) {
            $data['hasil'] = (float) $data['poin'] >= AkademikOption::JFT_LULUS ? AkademikOption::SERT_LULUS : AkademikOption::SERT_TIDAK_LULUS;
        }

        if ($data['hasil'] === AkademikOption::SERT_TERJADWAL || $data['hasil'] === AkademikOption::SERT_TIDAK_HADIR) {
            $data['poin'] = null; // belum/tidak ujian = tidak ada skor
        }

        $siswa = Siswa::query()->findOrFail($data['siswa_id']);
        $data['nama_siswa'] = $siswa->nama_calon;
        $data['kontak'] = $siswa->kontak;
        $data['lead_id'] = $siswa->lead_id;
        $data['bidang_ssw'] = $jft ? null : $data['bidang_ssw'];
        foreach (['id_prometric', 'catatan'] as $k) {
            $data[$k] = trim((string) ($data[$k] ?? '')) ?: null;
        }
        // Password dikosongkan di form = tetap pakai yang lama (form tidak selalu menampilkannya).
        $pw = trim((string) ($data['password_prometric'] ?? ''));
        $data['password_prometric'] = $pw !== '' ? $pw : $ujian?->password_prometric;

        return $data;
    }
}
