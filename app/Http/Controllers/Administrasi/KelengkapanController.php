<?php

declare(strict_types=1);

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\KelengkapanRequest;
use App\Http\Resources\KelengkapanResource;
use App\Models\KelengkapanAdministrasi;
use App\Models\Lead;
use App\Services\ActivityLogger;
use App\Support\KelengkapanOption;
use App\Support\MarketingOption;
use App\Support\SuratBiayaOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Support\FilePreview;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelengkapan Data Siswa — pengganti Administrasi.gs.
 *
 * Daftarnya bukan tabel kelengkapan, melainkan daftar calon siswa yang sudah
 * "Lulus Psikotes", digabung dengan berkas kelengkapannya kalau sudah pernah
 * diisi. Calon siswa yang belum pernah didata tetap muncul dengan semua
 * dokumen kosong, karena justru merekalah yang perlu dikejar Administrasi.
 */
class KelengkapanController extends Controller
{
    private const MODULE = 'administrasi';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();
        $statusFilter = $request->string('kelengkapan')->value();

        $leads = Lead::query()
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->with('kelengkapan')
            ->search($search)
            ->orderBy('nama_calon')
            ->get()
            ->map(fn (Lead $lead): array => KelengkapanResource::make($lead)->resolve());

        // Filter lengkap/belum dilakukan setelah data terkumpul, karena
        // statusnya hasil hitungan (dan bergantung pada penitipan ijazah),
        // bukan kolom yang bisa di-WHERE langsung.
        if ($statusFilter === 'lengkap') {
            $leads = $leads->filter(fn (array $r): bool => $r['kelengkapan']['lengkap']);
        } elseif ($statusFilter === 'belum') {
            $leads = $leads->filter(fn (array $r): bool => ! $r['kelengkapan']['lengkap']);
        }

        $leads = $leads->values();

        return Inertia::render('Administrasi/Kelengkapan/Index', [
            'siswa' => $leads,
            'filters' => ['search' => $search, 'kelengkapan' => $statusFilter],
            'ringkasan' => [
                'total' => $leads->count(),
                'lengkap' => $leads->filter(fn (array $r): bool => $r['kelengkapan']['lengkap'])->count(),
            ],
            'opsi' => [
                'dokumen' => KelengkapanOption::DOKUMEN,
                'wajib' => KelengkapanOption::WAJIB,
                'status_perkawinan' => KelengkapanOption::statusPerkawinan(),
                'golongan_darah' => KelengkapanOption::golonganDarah(),
                'jenis_sekolah' => KelengkapanOption::jenisSekolah(),
                'titip' => [KelengkapanOption::TITIP_YA, KelengkapanOption::TITIP_TIDAK],
            ],
        ]);
    }

    /**
     * Simpan kelengkapan satu siswa.
     *
     * Dipakai untuk pengisian pertama maupun perubahan, karena satu calon
     * siswa hanya punya satu baris kelengkapan. Karena itu updateOrCreate,
     * bukan store dan update terpisah.
     */
    public function simpan(KelengkapanRequest $request, Lead $lead): RedirectResponse
    {
        if ($lead->status !== MarketingOption::STATUS_LULUS_PSIKOTES) {
            return back()->with('error', __(':nama_calon belum berstatus "Lulus Psikotes", jadi kelengkapannya belum bisa didata.', ['nama_calon' => $lead->nama_calon]));
        }

        $data = $request->validated();
        $namaBaru = trim((string) Arr::pull($data, 'nama_calon'));

        if ($namaBaru !== '' && $namaBaru !== $lead->nama_calon) {
            $this->gantiNama($lead, $namaBaru);
        }

        $kelengkapan = KelengkapanAdministrasi::updateOrCreate(
            ['lead_id' => $lead->id],
            [
                ...$data,

                // Nama dan kontak disalin dari lead supaya berkas ini tetap
                // terbaca sendiri walau lead-nya kelak diperbaiki.
                'nama_calon' => $lead->nama_calon,
                'kontak' => $lead->kontak,
                'pic' => $request->user()->username,
            ],
        );

        $status = $kelengkapan->statusKelengkapan();

        $this->logger->log(
            'updated',
            "Memperbarui kelengkapan {$lead->nama_calon} ({$status['jumlah']}/{$status['total']} dokumen wajib)",
            self::MODULE,
            $kelengkapan,
        );

        return back()->with('success', $status['lengkap']
            ? __('Kelengkapan :nama sudah lengkap.', ['nama' => $lead->nama_calon])
            : __('Kelengkapan :nama tersimpan, :jumlah dari :total dokumen wajib.', [
                'nama' => $lead->nama_calon,
                'jumlah' => $status['jumlah'],
                'total' => $status['total'],
            ]));
    }

    /** Folder berkas di disk privat: kelengkapan/{lead_id}/... */
    private const FOLDER = 'kelengkapan';

    private const MAKS_BERKAS_KB = 6144;

    private const EKSTENSI_BERKAS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /**
     * Unggah scan/foto satu dokumen siswa. Berkas lama untuk dokumen yang
     * sama diganti. Kalau tanggal terima dokumen itu masih kosong, diisi
     * hari ini karena dokumennya jelas sudah diterima.
     */
    public function unggahBerkas(Request $request, Lead $lead, string $dokumen): RedirectResponse|JsonResponse
    {
        if ($lead->status !== MarketingOption::STATUS_LULUS_PSIKOTES) {
            return $this->balas($request, false, __(':nama_calon belum berstatus "Lulus Psikotes", jadi kelengkapannya belum bisa didata.', ['nama_calon' => $lead->nama_calon]));
        }

        $request->validate([
            'berkas' => ['required', 'file', 'max:'.self::MAKS_BERKAS_KB, 'mimes:'.implode(',', self::EKSTENSI_BERKAS), 'extensions:'.implode(',', self::EKSTENSI_BERKAS)],
        ], [
            'berkas.required' => __('Pilih berkas yang akan diunggah.'),
            'berkas.max' => __('Ukuran berkas maksimal :mb MB.', ['mb' => self::MAKS_BERKAS_KB / 1024]),
            'berkas.mimes' => __('Berkas harus berupa foto (JPG, PNG, WebP) atau PDF.'),
            'berkas.extensions' => __('Berkas harus berupa foto (JPG, PNG, WebP) atau PDF.'),
        ]);

        $file = $request->file('berkas');
        $path = $file->storeAs(self::FOLDER.'/'.$lead->id, $dokumen.'-'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension()));
        $info = [
            'path' => $path,
            'nama' => $file->getClientOriginalName(),
            'ukuran' => $file->getSize(),
            'diunggah' => now()->format('Y-m-d H:i'),
            'oleh' => $request->user()->name,
        ];

        // Beberapa dokumen bisa diunggah bersamaan, jadi baris dikunci saat
        // daftar berkas (JSON) diperbarui supaya tidak saling menimpa.
        [$kelengkapan, $lama] = DB::transaction(function () use ($lead, $dokumen, $info, $request): array {
            KelengkapanAdministrasi::createOrFirst(
                ['lead_id' => $lead->id],
                ['nama_calon' => $lead->nama_calon, 'kontak' => $lead->kontak, 'pic' => $request->user()->username],
            );

            $k = KelengkapanAdministrasi::query()->whereKey($lead->id)->lockForUpdate()->firstOrFail();
            $berkas = $k->berkas ?? [];
            $lama = $berkas[$dokumen]['path'] ?? null;
            $berkas[$dokumen] = $info;
            $k->berkas = $berkas;

            if (! $k->{'terima_'.$dokumen}) {
                $k->{'terima_'.$dokumen} = now()->toDateString();
            }

            $k->save();

            return [$k, $lama];
        });

        $berkas = $kelengkapan->berkas;

        if ($lama && $lama !== $path) {
            Storage::delete($lama);
        }

        $label = KelengkapanOption::DOKUMEN[$dokumen];
        $this->logger->log('updated', "Unggah berkas {$label} {$lead->nama_calon}", self::MODULE, $kelengkapan);

        return $this->balas($request, true, __('Berkas :dok :nama tersimpan.', ['dok' => __($label), 'nama' => $lead->nama_calon]), [
            'berkas' => [
                'nama' => $berkas[$dokumen]['nama'],
                'ukuran' => (int) $berkas[$dokumen]['ukuran'],
                'diunggah' => now()->format('d/m/Y H:i'),
                'oleh' => $berkas[$dokumen]['oleh'],
                'url' => "/administrasi/kelengkapan/{$lead->id}/berkas/{$dokumen}",
            ],
            'terima' => $kelengkapan->{'terima_'.$dokumen}?->format('Y-m-d'),
        ]);
    }

    /**
     * Unggah/hapus berkas dipanggil di latar belakang (fetch) supaya beberapa
     * dokumen bisa diunggah sekaligus tanpa halaman dimuat ulang. Kalau
     * dipanggil sebagai kunjungan biasa, tetap kembali ke halaman sebelumnya.
     *
     * @param  array<string, mixed>  $data
     */
    private function balas(Request $request, bool $berhasil, string $pesan, array $data = []): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['pesan' => $pesan, ...$data], $berhasil ? 200 : 422);
        }

        return back()->with($berhasil ? 'success' : 'error', $pesan);
    }

    /** Buka berkas dokumen di tab baru (PDF/gambar tampil langsung). */
    public function lihatBerkas(Lead $lead, string $dokumen): StreamedResponse
    {
        $info = KelengkapanAdministrasi::query()->find($lead->id)?->berkas[$dokumen] ?? null;

        abort_unless($info && Storage::exists($info['path']), 404, __('Berkas tidak ditemukan.'));

        $ekstensi = pathinfo($info['path'], PATHINFO_EXTENSION);

        return FilePreview::response($info['path'], Str::slug(KelengkapanOption::DOKUMEN[$dokumen].' '.$lead->nama_calon).'.'.$ekstensi);
    }

    /** Hapus berkas. Tanggal terima tidak diubah: dokumen fisiknya bisa saja tetap ada. */
    public function hapusBerkas(Request $request, Lead $lead, string $dokumen): RedirectResponse|JsonResponse
    {
        $kelengkapan = DB::transaction(function () use ($lead, $dokumen): ?KelengkapanAdministrasi {
            $k = KelengkapanAdministrasi::query()->whereKey($lead->id)->lockForUpdate()->first();
            $berkas = $k?->berkas ?? [];

            if (! isset($berkas[$dokumen])) {
                return null;
            }

            Storage::delete($berkas[$dokumen]['path']);
            unset($berkas[$dokumen]);
            $k->update(['berkas' => $berkas ?: null]);

            return $k;
        });

        if (! $kelengkapan) {
            return $this->balas($request, false, __('Berkas tidak ditemukan.'));
        }

        $label = KelengkapanOption::DOKUMEN[$dokumen];
        $this->logger->log('deleted', "Hapus berkas {$label} {$lead->nama_calon}", self::MODULE, $kelengkapan);

        return $this->balas($request, true, __('Berkas :dok :nama dihapus.', ['dok' => __($label), 'nama' => $lead->nama_calon]));
    }

    /**
     * Betulkan nama siswa. Nama utama ada di data calon siswa (Marketing);
     * tabel lain yang menyimpan salinan nama ikut diperbarui supaya semua
     * menu menampilkan nama yang sama. Surat biaya yang sudah terbit tidak
     * diubah karena isinya sudah dibekukan.
     */
    private function gantiNama(Lead $lead, string $nama): void
    {
        $lama = $lead->nama_calon;

        DB::transaction(function () use ($lead, $nama): void {
            $lead->update(['nama_calon' => $nama]);

            foreach (['hr_psikotes', 'marketing_tanda_jadi', 'finance_pembayaran_pelatihan', 'finance_dana_talang', 'akademik_siswa'] as $tabel) {
                DB::table($tabel)->where('lead_id', $lead->id)->update(['nama_calon' => $nama]);
            }

            DB::table('finance_surat_biaya')->where('lead_id', $lead->id)
                ->where('status', SuratBiayaOption::DRAFT)->update(['nama_calon' => $nama]);
        });

        $this->logger->log('updated', "Ganti nama siswa \"{$lama}\" menjadi \"{$nama}\"", self::MODULE, $lead);
    }
}
