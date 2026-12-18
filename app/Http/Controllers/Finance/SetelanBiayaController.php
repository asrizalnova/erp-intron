<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\SetelanBiaya;
use App\Services\ActivityLogger;
use App\Services\PembayaranService;
use App\Services\SuratBiayaOtomatis;
use App\Support\PembayaranOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Setelan Biaya — CRUD nominal biaya, harganya bisa berbeda per skema.
 *
 * Kolom harga per skema yang dikosongkan berarti biaya itu tidak berlaku di
 * skema tersebut. Tanda Jadi dan Uang Seragam wajib diisi untuk semua skema
 * (dasar perhitungan Sisa Biaya Pelatihan). Tiga biaya inti tidak bisa
 * dihapus atau diganti namanya; biaya tambahan bebas.
 */
class SetelanBiayaController extends Controller
{
    private const MODULE = 'finance-setelan-biaya';

    /** Biaya inti: label, wajib diisi semua skema? */
    private const INTI = [
        PembayaranOption::KUNCI_TANDA_JADI => ['Tanda Jadi', true],
        PembayaranOption::KUNCI_UANG_SERAGAM => ['Uang Seragam', true],
        PembayaranOption::KUNCI_HARI_ORIENTASI => ['Pembayaran Hari Orientasi', false],
        PembayaranOption::KUNCI_TOTAL_BIAYA_PELATIHAN => ['Total Biaya Pelatihan', false],
        PembayaranOption::KUNCI_BIAYA_KEBERANGKATAN => ['Biaya Keberangkatan', false],
    ];

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PembayaranService $pembayaran,
        private readonly SuratBiayaOtomatis $suratBiaya,
    ) {}

    public function index(): Response
    {
        $tersimpan = SetelanBiaya::query()->get()->keyBy('kunci');
        $nilai = $this->pembayaran->setelan();

        $inti = collect(self::INTI)->map(function (array $d, string $kunci) use ($tersimpan, $nilai): array {
            $baris = $tersimpan->get($kunci);

            // Belum punya harga per skema: tampilkan aturan lama.
            $harga = $baris?->nilai_skema ?? match ($kunci) {
                PembayaranOption::KUNCI_BIAYA_KEBERANGKATAN => ['Skema 1' => $nilai[$kunci]],
                // Biaya baru: kosong (belum berlaku) sampai Finance mengisinya.
                PembayaranOption::KUNCI_HARI_ORIENTASI, PembayaranOption::KUNCI_TOTAL_BIAYA_PELATIHAN => [],
                default => array_fill_keys(PembayaranOption::skema(), $nilai[$kunci]),
            };

            return [
                'kunci' => $kunci,
                'nama' => $d[0],
                'inti' => true,
                'wajib' => $d[1],
                'keterangan' => match ($kunci) {
                    PembayaranOption::KUNCI_TOTAL_BIAYA_PELATIHAN => 'Total keseluruhan biaya (mis. 16.000.000). Sisa Biaya Pelatihan dihitung otomatis.',
                    PembayaranOption::KUNCI_HARI_ORIENTASI => 'Dibayar pada saat Hari Orientasi.',
                    default => 'Biaya inti',
                },
                'harga' => $this->hargaUrut($harga),
                'tersimpan' => $baris !== null,
                ...$this->jejak($baris),
            ];
        })->values();

        $tambahan = collect($this->pembayaran->biayaTambahan())->map(fn (SetelanBiaya $s): array => [
            'kunci' => $s->kunci,
            'nama' => $s->nama,
            'inti' => false,
            'wajib' => false,
            'harga' => $this->hargaUrut($s->nilai_skema ?? []),
            'tersimpan' => true,
            ...$this->jejak($s),
        ]);

        return Inertia::render('Finance/SetelanBiaya/Index', [
            'setelan' => $inti->concat($tambahan)->values(),
            'opsi' => ['skema' => PembayaranOption::skema()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $nama = $this->validasiNama($request);
        $peta = $this->validasiHarga($request, false);

        $biaya = SetelanBiaya::create([
            'kunci' => 'tambahan-'.Str::lower((string) Str::ulid()),
            'nama' => $nama,
            ...$this->isiHarga($peta),
            'diupdate_oleh' => $request->user()->name,
        ]);

        $this->selesai('created', "Tambah biaya {$biaya->nama} ".$this->ringkas($peta));

        return back()->with('success', __(':nama ditambahkan ke tagihan.', ['nama' => $biaya->nama]));
    }

    public function update(Request $request, string $kunci): RedirectResponse
    {
        if (isset(self::INTI[$kunci])) {
            [$nama, $wajib] = self::INTI[$kunci];
            $peta = $this->validasiHarga($request, $wajib);

            SetelanBiaya::query()->updateOrCreate(['kunci' => $kunci], [
                'nama' => $nama,
                ...$this->isiHarga($peta),
                'diupdate_oleh' => $request->user()->name,
            ]);
        } else {
            $biaya = SetelanBiaya::query()->tambahan()->findOrFail($kunci);
            $nama = $this->validasiNama($request, $kunci);
            $peta = $this->validasiHarga($request, false);

            $biaya->update([
                'nama' => $nama,
                ...$this->isiHarga($peta),
                'diupdate_oleh' => $request->user()->name,
            ]);
        }

        $this->selesai('updated', "Ubah biaya {$nama} ".$this->ringkas($peta));

        return back()->with('success', __(':nama diperbarui. Draft surat biaya ikut menyesuaikan.', ['nama' => $nama]));
    }

    public function destroy(string $kunci): RedirectResponse
    {
        if (isset(self::INTI[$kunci])) {
            return back()->with('error', __('Biaya inti tidak bisa dihapus. Kosongkan harganya kalau tidak dipakai.'));
        }

        $biaya = SetelanBiaya::query()->tambahan()->findOrFail($kunci);
        $nama = $biaya->nama;
        $biaya->delete();

        $this->selesai('deleted', "Hapus biaya {$nama}");

        return back()->with('success', __(':nama dihapus dari tagihan. Surat yang sudah terbit tidak berubah.', ['nama' => $nama]));
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    private function validasiNama(Request $request, ?string $kecuali = null): string
    {
        // Nama dipakai sebagai nama tahap tagihan, jadi tidak boleh sama
        // dengan tahap inti atau biaya tambahan lain.
        $dipakai = SetelanBiaya::query()->tambahan()->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->pluck('nama')
            ->concat(PembayaranOption::jenis())->map(fn ($n) => Str::lower((string) $n))->all();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50', function ($attr, $value, $gagal) use ($dipakai): void {
                if (in_array(Str::lower(trim((string) $value)), $dipakai, true)) {
                    $gagal(__('Nama biaya ini sudah dipakai.'));
                }
            }],
        ], [], ['nama' => 'nama biaya']);

        return trim($data['nama']);
    }

    /**
     * `harga` dikirim berurutan sesuai PembayaranOption::skema(); kosong =
     * tidak berlaku di skema itu.
     *
     * @return array<string, float>
     */
    private function validasiHarga(Request $request, bool $wajib): array
    {
        $skema = PembayaranOption::skema();
        $aturan = fn (string $s): array => [
            $wajib && in_array($s, PembayaranOption::skemaWajib(), true) ? 'required' : 'nullable',
            'numeric', 'min:0', 'max:9999999999',
        ];

        $data = $request->validate(
            ['harga' => ['array'], ...collect($skema)->mapWithKeys(fn ($s, $i) => ["harga.$i" => $aturan($s)])->all()],
            ['required' => __('Harga wajib diisi untuk Skema 1 dan Skema 2.')],
            collect($skema)->mapWithKeys(fn ($s, $i) => ["harga.$i" => "harga {$s}"])->all(),
        );

        $peta = [];

        foreach ($skema as $i => $s) {
            $v = $data['harga'][$i] ?? null;

            if ($v !== null && $v !== '') {
                $peta[$s] = (float) $v;
            }
        }

        if (! $wajib && $peta === [] && ! $this->bolehKosong($request)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['harga' => __('Isi harga minimal untuk satu skema.')]);
        }

        return $peta;
    }

    /** Biaya ini boleh dikosongkan semua (tidak ditagih di skema mana pun). */
    private function bolehKosong(Request $request): bool
    {
        return in_array($request->route('kunci'), [
            PembayaranOption::KUNCI_BIAYA_KEBERANGKATAN,
            PembayaranOption::KUNCI_HARI_ORIENTASI,
            PembayaranOption::KUNCI_TOTAL_BIAYA_PELATIHAN,
        ], true);
    }

    /**
     * `nilai` disimpan sebagai harga bawaan (dipakai tampilan lama yang butuh
     * satu angka, mis. nominal Tanda Jadi di Verifikasi): Skema 1 atau harga pertama.
     *
     * @param  array<string, float>  $peta
     * @return array{nilai: float, nilai_skema: array<string, float>}
     */
    private function isiHarga(array $peta): array
    {
        return ['nilai' => $peta['Skema 1'] ?? (reset($peta) ?: 0.0), 'nilai_skema' => $peta];
    }

    /**
     * @param  array<string, float|int|string>  $peta
     * @return array<int, float|null> urut sesuai PembayaranOption::skema()
     */
    private function hargaUrut(array $peta): array
    {
        return array_map(fn (string $s): ?float => array_key_exists($s, $peta) ? (float) $peta[$s] : null, PembayaranOption::skema());
    }

    /** @param  array<string, float>  $peta */
    private function ringkas(array $peta): string
    {
        return $peta === [] ? '(tidak berlaku)' : collect($peta)->map(fn ($v, $s) => "{$s} Rp ".number_format($v, 0, ',', '.'))->implode(', ');
    }

    /** @return array{diupdate_oleh: ?string, diupdate: ?string} */
    private function jejak(?SetelanBiaya $s): array
    {
        return [
            'diupdate_oleh' => $s?->diupdate_oleh,
            'diupdate' => $s?->updated_at?->locale('id')->translatedFormat('d M Y H:i'),
        ];
    }

    /** Log + segarkan draft surat biaya supaya memakai nominal terbaru. */
    private function selesai(string $aksi, string $pesan): void
    {
        $this->suratBiaya->sinkron();
        $this->logger->log($aksi, $pesan, self::MODULE);
    }
}
