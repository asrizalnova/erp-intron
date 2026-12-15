<?php

declare(strict_types=1);

namespace App\Http\Controllers\Umum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Umum\TodoRequest;
use App\Http\Resources\TodoResource;
use App\Models\TodoHarian;
use App\Services\ActivityLogger;
use App\Support\TodoOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * To Do List pribadi — pengganti Todoharian.gs.
 *
 * Modul lintas divisi: semua staf punya halaman ini, dan tiap orang hanya
 * melihat tugasnya sendiri. Karena itu tidak ada filter divisi di sini, dan
 * menunya tidak diletakkan di bawah grup divisi mana pun.
 */
class TodoHarianController extends Controller
{
    private const MODULE = 'todolist';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $bulan = (int) ($request->integer('bulan') ?: now()->month);
        $tahun = (int) ($request->integer('tahun') ?: now()->year);

        // Tugas aktif: apa pun yang belum Finish, tanpa batas bulan. Tugas
        // lama yang belum selesai harus tetap kelihatan, bukan hilang begitu
        // ganti bulan.
        $aktif = TodoHarian::query()
            ->milik($user->username)
            ->aktif()
            ->orderBy('tanggal_dibuat')
            ->get()
            ->map(fn (TodoHarian $t): array => TodoResource::make($t)->resolve());

        $riwayat = TodoHarian::query()
            ->milik($user->username)
            ->bulan($bulan, $tahun)
            ->orderByDesc('tanggal_dibuat')
            ->get()
            ->map(fn (TodoHarian $t): array => TodoResource::make($t)->resolve());

        return Inertia::render('Umum/Todo/Index', [
            'aktif' => $aktif,
            'riwayat' => $riwayat,
            'ringkasan' => $this->ringkasan($riwayat),
            'periode' => ['bulan' => $bulan, 'tahun' => $tahun],
            'opsi' => [
                'status' => TodoOption::status(),
                'warna' => TodoOption::warna(),
            ],
        ]);
    }

    public function store(TodoRequest $request): RedirectResponse
    {
        $user = $request->user();

        $todo = TodoHarian::create([
            'judul_tugas' => $request->validated('judul_tugas'),

            // Divisi dan nama disimpan sebagai snapshot, bukan relasi, supaya
            // riwayat tetap utuh kalau staf pindah divisi.
            'divisi' => $user->division?->name,
            'username' => $user->username,
            'nama_staf' => $user->name,

            'status' => TodoOption::BELUM_MULAI,
            'tanggal_dibuat' => now()->toDateString(),
            'tanggal_selesai' => null,
        ]);

        $this->logger->log('created', "Menambah to do: {$todo->judul_tugas}", self::MODULE, $todo);

        return back()->with('success', __('Tugas berhasil ditambahkan.'));
    }

    /**
     * Ubah status tugas.
     *
     * Tanggal selesai ikut diatur di sini, bukan diisi manual: begitu status
     * jadi Finish tanggalnya diisi hari ini, dan kalau dikembalikan ke status
     * lain tanggalnya dikosongkan lagi. Tanpa itu, tugas yang sempat Finish
     * lalu dibuka kembali akan tetap terhitung selesai di rekap bulanan.
     */
    public function ubahStatus(Request $request, TodoHarian $todo): RedirectResponse
    {
        if ($gagal = $this->tolakKalauBukanMilikSendiri($request, $todo)) {
            return $gagal;
        }

        $status = $request->validate([
            'status' => ['required', Rule::in(TodoOption::status())],
        ])['status'];

        $todo->update([
            'status' => $status,
            'tanggal_selesai' => $status === TodoOption::FINISH
                ? ($todo->tanggal_selesai ?? now()->toDateString())
                : null,
        ]);

        $this->logger->log('updated', "Status to do jadi {$status}: {$todo->judul_tugas}", self::MODULE, $todo);

        return back()->with('success', __('Status diubah jadi :status.', ['status' => __($status)]));
    }

    public function update(TodoRequest $request, TodoHarian $todo): RedirectResponse
    {
        if ($gagal = $this->tolakKalauBukanMilikSendiri($request, $todo)) {
            return $gagal;
        }

        if ($todo->selesai()) {
            return back()->with('error', __('Tugas yang sudah Finish tidak bisa diubah judulnya, karena sudah jadi riwayat.'));
        }

        $todo->update(['judul_tugas' => $request->validated('judul_tugas')]);

        $this->logger->log('updated', "Mengubah judul to do: {$todo->judul_tugas}", self::MODULE, $todo);

        return back()->with('success', __('Judul tugas berhasil diubah.'));
    }

    public function destroy(Request $request, TodoHarian $todo): RedirectResponse
    {
        if ($gagal = $this->tolakKalauBukanMilikSendiri($request, $todo)) {
            return $gagal;
        }

        if ($todo->selesai()) {
            return back()->with('error', __('Tugas yang sudah Finish tidak bisa dihapus, karena sudah jadi riwayat.'));
        }

        $judul = $todo->judul_tugas;
        $todo->delete();

        $this->logger->log('deleted', "Menghapus to do: {$judul}", self::MODULE, $todo);

        return back()->with('success', __('Tugas berhasil dihapus.'));
    }

    /**
     * Pagar kepemilikan.
     *
     * Hak akses menu cuma menentukan siapa yang boleh membuka halaman ini,
     * bukan tugas siapa yang boleh disentuh. Tanpa pengecekan ini, siapa pun
     * yang punya akses To Do List bisa mengubah tugas orang lain dengan
     * menebak id-nya.
     */
    private function tolakKalauBukanMilikSendiri(Request $request, TodoHarian $todo): ?RedirectResponse
    {
        if ($todo->username === $request->user()->username) {
            return null;
        }

        return back()->with('error', __('Tugas ini bukan milik Anda.'));
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $items
     * @return array<int, array{status: string, jumlah: int}>
     */
    private function ringkasan($items): array
    {
        return array_map(
            static fn (string $status): array => [
                'status' => $status,
                'jumlah' => $items->where('status', $status)->count(),
            ],
            TodoOption::status(),
        );
    }
}