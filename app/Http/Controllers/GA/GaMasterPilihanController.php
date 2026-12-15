<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\GaBarangInventaris;
use App\Models\GaMasterPilihan;
use App\Models\GaPengajuanInventaris;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Data GA: kategori barang, satuan, lokasi simpan.
 * Dipakai sebagai dropdown di Inventaris & Pengadaan. Barang menyimpan namanya
 * sebagai teks, jadi mengganti nama di sini ikut mengganti di barang yang memakainya.
 */
class GaMasterPilihanController extends Controller
{
    private const MODULE = 'ga-masterdata';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request, string $jenis): Response
    {
        abort_unless(isset(GaMasterPilihan::JENIS[$jenis]), 404);
        $cari = $request->string('cari')->trim()->value();
        $kolom = GaMasterPilihan::JENIS[$jenis][1];
        $dipakai = GaBarangInventaris::query()->whereNotNull($kolom)->selectRaw("{$kolom} AS nama, COUNT(*) AS n")->groupBy($kolom)->pluck('n', 'nama');

        return Inertia::render('GA/Pilihan/Index', [
            'jenis' => $jenis,
            'judul' => GaMasterPilihan::JENIS[$jenis][0],
            'cari' => $cari,
            'data' => GaMasterPilihan::query()->where('jenis', $jenis)
                ->when($cari, fn ($q, $v) => $q->where('nama', 'like', "%{$v}%"))
                ->orderByRaw("status = 'Aktif' DESC")->orderBy('nama')->get()
                ->map(fn (GaMasterPilihan $p) => [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'keterangan' => $p->keterangan,
                    'aktif' => $p->status === 'Aktif',
                    'dipakai' => (int) ($dipakai[$p->nama] ?? 0),
                ]),
        ]);
    }

    public function simpan(Request $request, string $jenis, ?GaMasterPilihan $pilihan = null): RedirectResponse
    {
        abort_unless(isset(GaMasterPilihan::JENIS[$jenis]) && (! $pilihan || $pilihan->jenis === $jenis), 404);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('ga_master_pilihan', 'nama')->where('jenis', $jenis)->ignore($pilihan?->id)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], ['nama.unique' => __(':nama sudah ada di daftar.', ['nama' => $request->input('nama')])]);
        $data['nama'] = trim($data['nama']);
        $data['keterangan'] = trim((string) ($data['keterangan'] ?? '')) ?: null;
        $judul = __(GaMasterPilihan::JENIS[$jenis][0]);

        if (! $pilihan) {
            $pilihan = GaMasterPilihan::create([...$data, 'jenis' => $jenis, 'status' => 'Aktif']);
            $this->logger->log('created', "Tambah {$jenis} GA: {$pilihan->nama}", self::MODULE, $pilihan);

            return back()->with('success', __(':nama ditambahkan ke :daftar.', ['nama' => $pilihan->nama, 'daftar' => $judul]));
        }

        $lama = $pilihan->nama;
        DB::transaction(function () use ($pilihan, $data, $lama, $jenis): void {
            $pilihan->update($data);
            if ($lama !== $data['nama']) {
                // Nama baru ikut dipakai di barang & pengajuan yang memakai nama lama.
                $kolom = GaMasterPilihan::JENIS[$jenis][1];
                GaBarangInventaris::query()->where($kolom, $lama)->update([$kolom => $data['nama']]);
                if ($jenis === 'satuan') {
                    GaPengajuanInventaris::query()->where('satuan', $lama)->update(['satuan' => $data['nama']]);
                }
            }
        });
        $this->logger->log('updated', "Ubah {$jenis} GA: {$lama} -> {$pilihan->nama}", self::MODULE, $pilihan);

        return back()->with('success', __(':nama diperbarui.', ['nama' => $pilihan->nama]));
    }

    public function status(string $jenis, GaMasterPilihan $pilihan): RedirectResponse
    {
        abort_unless($pilihan->jenis === $jenis, 404);
        $pilihan->update(['status' => $pilihan->status === 'Aktif' ? 'Nonaktif' : 'Aktif']);
        $this->logger->log('updated', "{$jenis} GA {$pilihan->nama} jadi {$pilihan->status}", self::MODULE, $pilihan);

        return back()->with('success', __(':nama sekarang :status.', ['nama' => $pilihan->nama, 'status' => __($pilihan->status)]));
    }

    public function hapus(string $jenis, GaMasterPilihan $pilihan): RedirectResponse
    {
        abort_unless($pilihan->jenis === $jenis, 404);
        $kolom = GaMasterPilihan::JENIS[$jenis][1];
        $n = GaBarangInventaris::query()->where($kolom, $pilihan->nama)->count();
        if ($n > 0) {
            return back()->with('error', __(':nama masih dipakai :n barang. Nonaktifkan saja supaya tidak muncul lagi di pilihan.', ['nama' => $pilihan->nama, 'n' => $n]));
        }

        $nama = $pilihan->nama;
        $pilihan->delete();
        $this->logger->log('deleted', "Hapus {$jenis} GA: {$nama}", self::MODULE);

        return back()->with('success', __(':nama dihapus.', ['nama' => $nama]));
    }
}
