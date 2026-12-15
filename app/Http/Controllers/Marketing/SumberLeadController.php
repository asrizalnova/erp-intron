<?php

declare(strict_types=1);

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\SumberLeadRequest;
use App\Http\Resources\SumberLeadResource;
use App\Models\Lead;
use App\Models\SumberLead;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola Sumber Leads — pengganti bagian master sumber di Marketing.gs.
 *
 * Pola yang dipertahankan dari portal lama: "nonaktifkan, bukan hapus".
 * Sumber yang sudah pernah dipakai tidak boleh hilang, karena kolom
 * `leads.sumber` menyimpan namanya sebagai teks dan riwayat lead lama harus
 * tetap terbaca.
 */
class SumberLeadController extends Controller
{
    private const MODULE = 'marketing-sumber';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        // Hitung pemakaian sekali lewat subquery, bukan satu query per baris.
        $pemakaian = Lead::query()
            ->selectRaw('sumber, COUNT(*) AS jumlah')
            ->groupBy('sumber')
            ->pluck('jumlah', 'sumber');

        $sumber = SumberLead::query()
            ->search($search)
            ->orderBy('nama')
            ->get()
            ->each(function (SumberLead $item) use ($pemakaian): void {
                $item->dipakai = (int) ($pemakaian[$item->nama] ?? 0);
            })
            ->map(fn (SumberLead $item): array => SumberLeadResource::make($item)->resolve());

        return Inertia::render('Marketing/Sumber/Index', [
            'sumber' => $sumber,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(SumberLeadRequest $request): RedirectResponse
    {
        $sumber = SumberLead::create([
            'nama' => $request->validated('nama'),
            'status' => SumberLead::AKTIF,
        ]);

        $this->logger->log('created', "Menambah sumber leads {$sumber->nama}", self::MODULE, $sumber);

        return back()->with('success', __('Sumber :nama berhasil ditambahkan.', ['nama' => $sumber->nama]));
    }

    /**
     * Ganti nama sumber, sekaligus perbarui semua lead yang memakainya.
     *
     * Keduanya dibungkus satu transaksi: kalau pembaruan lead gagal, nama
     * sumber juga tidak jadi berubah. Tanpa itu, bisa muncul lead yang
     * menunjuk nama sumber yang sudah tidak ada.
     */
    public function update(SumberLeadRequest $request, SumberLead $sumber): RedirectResponse
    {
        if ($sumber->terkunci()) {
            return back()->with('error', __('Sumber ":nama" adalah nilai bawaan dan tidak bisa diubah.', ['nama' => $sumber->nama]));
        }

        $namaLama = $sumber->nama;
        $namaBaru = $request->validated('nama');

        if ($namaLama === $namaBaru) {
            return back();
        }

        $ikutBerubah = DB::transaction(function () use ($sumber, $namaLama, $namaBaru): int {
            $sumber->update(['nama' => $namaBaru]);

            return Lead::where('sumber', $namaLama)->update(['sumber' => $namaBaru]);
        });

        $this->logger->log('updated', "Mengubah sumber leads {$namaLama} jadi {$namaBaru}", self::MODULE, $sumber);

        return back()->with('success', $ikutBerubah > 0
            ? __('Sumber diubah jadi :nama, dan :jumlah calon siswa ikut diperbarui.', ['nama' => $namaBaru, 'jumlah' => $ikutBerubah])
            : __('Sumber diubah jadi :nama.', ['nama' => $namaBaru]));
    }

    public function toggleStatus(SumberLead $sumber): RedirectResponse
    {
        if ($sumber->terkunci() && $sumber->status === SumberLead::AKTIF) {
            return back()->with('error', __('Sumber ":nama" adalah nilai bawaan dan tidak bisa dinonaktifkan.', ['nama' => $sumber->nama]));
        }

        $sumber->update([
            'status' => $sumber->status === SumberLead::AKTIF ? SumberLead::NONAKTIF : SumberLead::AKTIF,
        ]);

        $this->logger->log('updated', "Sumber {$sumber->nama} jadi {$sumber->status}", self::MODULE, $sumber);

        return back()->with('success', __('Sumber :nama sekarang :status.', ['nama' => $sumber->nama, 'status' => __($sumber->status)]));
    }

    public function destroy(SumberLead $sumber): RedirectResponse
    {
        if ($sumber->terkunci()) {
            return back()->with('error', __('Sumber ":nama" adalah nilai bawaan dan tidak bisa dihapus.', ['nama' => $sumber->nama]));
        }

        $dipakai = $sumber->dipakaiOlehLead();

        if ($dipakai > 0) {
            return back()->with('error', __('Sumber :nama masih dipakai :jumlah calon siswa, jadi tidak bisa dihapus permanen. Nonaktifkan saja.', [
                'nama' => $sumber->nama,
                'jumlah' => $dipakai,
            ]));
        }

        $nama = $sumber->nama;
        $sumber->delete();

        $this->logger->log('deleted', "Menghapus sumber leads {$nama}", self::MODULE, $sumber);

        return back()->with('success', __('Sumber :nama berhasil dihapus.', ['nama' => $nama]));
    }
}
