<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\UjianSertifikasi;
use App\Services\ActivityLogger;
use App\Services\SiswaAkademikOtomatis;
use App\Support\AkademikOption;
use App\Support\MarketingOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Siswa — siswa pelatihan. Datanya otomatis dari calon siswa yang
 * Lulus Psikotes (HR); di sini Akademik menempatkan siswa ke kelas dan
 * mengatur status pelatihannya.
 */
class SiswaController extends Controller
{
    private const MODULE = 'akademik-siswa';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly SiswaAkademikOtomatis $otomatis,
    ) {}

    public function index(Request $request): Response
    {
        $this->otomatis->sinkron();

        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'kelas' => $request->string('kelas')->value(),
            'status' => $request->string('status')->value(),
            'program' => $request->string('program')->value(),
        ];

        $semua = Siswa::query()->with(['kelas:id,nama_kelas,level,pengajar', 'lead:id,batch,jenis_kelamin,kota_kabupaten'])->get();

        $lulus = UjianSertifikasi::lulusPerSiswa();

        $daftar = $semua
            ->filter(fn (Siswa $s) => ! $filters['cari'] || str_contains(mb_strtolower($s->nama_calon.' '.$s->kontak), mb_strtolower($filters['cari'])))
            ->filter(fn (Siswa $s) => ! $filters['kelas'] || ($filters['kelas'] === 'tanpa' ? ! $s->kelas_id : (string) $s->kelas_id === $filters['kelas']))
            ->filter(fn (Siswa $s) => ! $filters['status'] || $s->status_pelatihan === $filters['status'])
            ->filter(fn (Siswa $s) => ! $filters['program'] || $s->program === $filters['program'])
            ->sortBy([
                fn ($a, $b) => array_search($a->status_pelatihan, AkademikOption::statusSiswa()) <=> array_search($b->status_pelatihan, AkademikOption::statusSiswa()),
                fn ($a, $b) => strcasecmp((string) $a->nama_calon, (string) $b->nama_calon),
            ])
            ->values()
            ->map(fn (Siswa $s): array => [
                'lulus_jft' => $lulus->get($s->id)['jft'] ?? false,
                'lulus_ssw' => $lulus->get($s->id)['ssw'] ?? false,
                'siap_jm' => UjianSertifikasi::siapJobMatching($s->program, $lulus->get($s->id)),
                'id' => $s->id,
                'nama' => $s->nama_calon,
                'kontak' => $s->kontak,
                'program' => $s->program,
                'batch' => $s->lead?->batch,
                'asal' => $s->lead?->kota_kabupaten,
                'jenis_kelamin' => $s->lead?->jenis_kelamin,
                'kelas_id' => $s->kelas_id ? (string) $s->kelas_id : '',
                'kelas' => $s->kelas?->nama_kelas,
                'level' => $s->kelas?->level,
                'sensei' => $s->kelas?->pengajar,
                'status' => $s->status_pelatihan ?: AkademikOption::SISWA_MENUNGGU,
                'catatan' => $s->catatan,
                'masuk' => $s->tanggal_masuk?->locale('id')->translatedFormat('d M Y'),
            ]);

        return Inertia::render('Akademik/Siswa/Index', [
            'daftar' => $daftar,
            'filters' => $filters,
            'ringkasan' => collect(AkademikOption::statusSiswa())
                ->mapWithKeys(fn ($st) => [$st => $semua->where('status_pelatihan', $st)->count()]),
            'opsi' => [
                'kelas' => $this->opsiKelas(),
                'status' => AkademikOption::opsi(AkademikOption::statusSiswa()),
                'program' => AkademikOption::opsi(MarketingOption::program()),
                'warna' => AkademikOption::warna(),
            ],
        ]);
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('akademik_kelas', 'id')],
            'status_pelatihan' => ['required', Rule::in(AkademikOption::statusSiswa())],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [], ['kelas_id' => 'kelas', 'status_pelatihan' => 'status pelatihan']);

        $data['kelas_id'] = ($data['kelas_id'] ?? null) ?: null;

        if ($data['status_pelatihan'] === AkademikOption::SISWA_PELATIHAN && ! $data['kelas_id']) {
            return back()->withErrors(['kelas_id' => __('Pilih kelas dulu untuk siswa yang sedang pelatihan.')]);
        }

        $siswa->update($data);

        $this->logger->log('updated', "Ubah siswa {$siswa->nama_calon}: {$siswa->status_pelatihan}", self::MODULE, $siswa);

        return back()->with('success', __('Data siswa :nama diperbarui.', ['nama' => $siswa->nama_calon]));
    }

    /**
     * Masukkan beberapa siswa sekaligus ke satu kelas. Siswa yang masih
     * "Menunggu Kelas" otomatis jadi "Pelatihan".
     */
    public function tempatkan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('akademik_siswa', 'id')],
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
        ], ['ids.required' => __('Pilih minimal satu siswa.')], ['kelas_id' => 'kelas']);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $siswa = Siswa::query()->whereIn('id', $data['ids'])->get();

        foreach ($siswa as $s) {
            $s->update([
                'kelas_id' => $kelas->id,
                'status_pelatihan' => $s->status_pelatihan === AkademikOption::SISWA_MENUNGGU || ! $s->status_pelatihan
                    ? AkademikOption::SISWA_PELATIHAN
                    : $s->status_pelatihan,
            ]);
        }

        $this->logger->log('updated', "Tempatkan {$siswa->count()} siswa ke kelas {$kelas->nama_kelas}", self::MODULE, $kelas);

        return back()->with('success', __(':n siswa dimasukkan ke kelas :kelas.', ['n' => $siswa->count(), 'kelas' => $kelas->nama_kelas]));
    }

    /** @return list<array{value: string, label: string}> */
    private function opsiKelas(): array
    {
        return Kelas::query()
            ->whereNotIn('status', [AkademikOption::KELAS_BATAL])
            ->orderByRaw("FIELD(status, 'Berjalan', 'Persiapan', 'Selesai')")
            ->orderBy('urutan')
            ->get(['id', 'nama_kelas', 'level', 'status'])
            ->map(fn ($k) => ['value' => (string) $k->id, 'label' => "{$k->nama_kelas} · {$k->level} ({$k->status})"])
            ->all();
    }
}
