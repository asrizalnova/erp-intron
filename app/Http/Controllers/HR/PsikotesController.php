<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\HR\PsikotesRequest;
use App\Http\Resources\LeadResource;
use App\Http\Resources\PsikotesResource;
use App\Models\Lead;
use App\Models\Psikotes;
use App\Services\ActivityLogger;
use App\Support\MarketingOption;
use App\Support\PsikotesOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Psikotes calon siswa — pengganti HR.gs.
 *
 * Halaman ini adalah gerbang antara Marketing dan seluruh proses setelahnya.
 * Alurnya:
 *
 *   Marketing menandai calon siswa "Siap Psikotes"
 *     -> muncul di antrian HR di halaman ini
 *       -> HR mencatat hasilnya
 *         -> Lulus       : status lead jadi "Lulus Psikotes"
 *            Tidak Lulus : status lead jadi "Tidak Lanjut"
 *
 * Perubahan status lead SELALU lewat sini, tidak pernah diketik manual oleh
 * Marketing. Itu sebabnya LeadController menolak status "Lulus Psikotes"
 * yang datang dari form Marketing.
 */
class PsikotesController extends Controller
{
    private const MODULE = 'hr';

    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();
        $hasil = $request->string('hasil')->value();

        // Antrian: lead berstatus "Siap Psikotes" yang belum punya catatan
        // psikotes sama sekali. Lead yang sudah pernah dicatat tapi mau
        // diulang akan muncul lagi setelah catatan lamanya dihapus.
        $antrian = Lead::query()
            ->where('status', PsikotesOption::STATUS_ANTRIAN)
            ->whereDoesntHave('psikotes')
            ->search($search)
            ->orderBy('tanggal_masuk')
            ->get()
            ->map(fn (Lead $lead): array => LeadResource::make($lead)->resolve());

        // Riwayat: semua hasil yang pernah dicatat, terbaru di atas.
        $riwayat = Psikotes::query()
            ->with('lead:id,status')
            ->search($search)
            ->when($hasil, fn ($q, $v) => $q->where('hasil', $v))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Psikotes $item): array => PsikotesResource::make($item)->resolve());

        return Inertia::render('HR/Psikotes/Index', [
            'antrian' => $antrian,
            'riwayat' => $riwayat,
            'filters' => ['search' => $search, 'hasil' => $hasil],
            'opsi' => ['hasil' => PsikotesOption::hasil()],
            'surat' => fn () => SuratPsikotesController::pilihan($request->user()),
        ]);
    }

    /**
     * Catat hasil psikotes, sekaligus perbarui status calon siswa.
     *
     * Dua tulisan itu dibungkus satu transaksi. Kalau pembaruan status gagal,
     * catatan psikotesnya juga tidak jadi tersimpan. Tanpa itu, bisa muncul
     * calon siswa yang sudah punya hasil "Lulus" tapi statusnya masih
     * "Siap Psikotes", dan dia akan nongol lagi di antrian.
     */
    public function store(PsikotesRequest $request, Lead $lead): RedirectResponse
    {
        if ($lead->status !== PsikotesOption::STATUS_ANTRIAN) {
            return back()->with('error', __('Status :nama_calon bukan lagi "Siap Psikotes", jadi hasilnya tidak bisa dicatat di sini.', ['nama_calon' => $lead->nama_calon]));
        }

        $data = $request->validated();

        $psikotes = DB::transaction(fn (): Psikotes => $this->catat($lead, $data, $request->user()->username));

        $this->logger->log(
            'created',
            "Mencatat hasil psikotes {$lead->nama_calon}: {$data['hasil']}",
            self::MODULE,
            $psikotes,
        );

        return back()->with('success', __('Hasil psikotes :nama_calon berhasil dicatat.', ['nama_calon' => $lead->nama_calon]));
    }

    /**
     * Catat hasil yang sama untuk beberapa calon siswa sekaligus (centang di
     * antrian). Tiap siswa dicatat persis seperti "Catat Hasil" satu per satu;
     * yang statusnya sudah bukan "Siap Psikotes" dilewati.
     */
    public function storeMassal(PsikotesRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $ids = $request->validate([
            'lead_ids' => ['required', 'array', 'min:1', 'max:200'],
            'lead_ids.*' => ['integer'],
        ], ['lead_ids.required' => __('Pilih minimal satu calon siswa.')])['lead_ids'];

        $leads = Lead::query()->whereIn('id', $ids)->where('status', PsikotesOption::STATUS_ANTRIAN)->get();

        if ($leads->isEmpty()) {
            return back()->with('error', __('Tidak ada calon siswa terpilih yang masih berstatus "Siap Psikotes".'));
        }

        DB::transaction(function () use ($leads, $data, $request): void {
            foreach ($leads as $lead) {
                $psikotes = $this->catat($lead, $data, $request->user()->username);
                $this->logger->log('created', "Mencatat hasil psikotes {$lead->nama_calon}: {$data['hasil']} (massal)", self::MODULE, $psikotes);
            }
        });

        $dilewati = count(array_unique($ids)) - $leads->count();

        return back()->with('success', __(':jumlah calon siswa dicatat :hasil.', ['jumlah' => $leads->count(), 'hasil' => __($data['hasil'])])
            .($dilewati > 0 ? ' '.__(':jumlah dilewati karena statusnya sudah bukan "Siap Psikotes".', ['jumlah' => $dilewati]) : ''));
    }

    /**
     * Satu catatan psikotes + status lead. Dipanggil di dalam transaksi. (Draft Surat Biaya
     * dibuat dari Surat Pengumuman Hasil Psikotes, bukan per hasil.)
     *
     * @param  array<string, mixed>  $data
     */
    private function catat(Lead $lead, array $data, string $pic): Psikotes
    {
        $psikotes = Psikotes::create([
            'lead_id' => $lead->id,

            // Nama dan kontak disalin sebagai snapshot, sama seperti
            // portal lama. Kalau lead-nya kelak diperbaiki namanya,
            // surat pengumuman yang sudah terbit tetap cocok.
            'nama_calon' => $lead->nama_calon,
            'kontak' => $lead->kontak,

            'tanggal_psikotes' => $data['tanggal_psikotes'] ?? now(),
            'hasil' => $data['hasil'],
            'catatan' => $data['catatan'] ?? null,
            'pic' => $pic,
        ]);

        $lead->update(['status' => PsikotesOption::statusLeadDari($data['hasil'])]);

        return $psikotes;
    }

    /**
     * Koreksi hasil yang salah catat.
     *
     * Hanya boleh pada catatan TERAKHIR milik lead tersebut. Mengubah catatan
     * lama yang sudah ditimpa psikotes ulang akan menyinkronkan status lead
     * ke hasil yang sebenarnya sudah tidak berlaku.
     */
    public function update(PsikotesRequest $request, Psikotes $psikotes): RedirectResponse
    {
        if (! $psikotes->catatanTerakhir()) {
            return back()->with('error', __('Catatan ini sudah ditimpa psikotes yang lebih baru, jadi tidak bisa diubah. Koreksi catatan terbarunya saja.'));
        }

        $data = $request->validated();

        DB::transaction(function () use ($psikotes, $data): void {
            $psikotes->update([
                'tanggal_psikotes' => $data['tanggal_psikotes'] ?? $psikotes->tanggal_psikotes,
                'hasil' => $data['hasil'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            $psikotes->lead?->update(['status' => PsikotesOption::statusLeadDari($data['hasil'])]);
        });

        $this->logger->log(
            'updated',
            "Mengubah hasil psikotes {$psikotes->nama_calon} jadi {$data['hasil']}",
            self::MODULE,
            $psikotes,
        );

        return back()->with('success', __('Hasil psikotes :nama_calon berhasil diubah.', ['nama_calon' => $psikotes->nama_calon]));
    }

    /**
     * Batalkan hasil yang salah catat: catatan dihapus dan calon siswa
     * kembali ke antrian. Hanya untuk catatan terakhir, dengan pengaman
     * yang sama seperti hapus.
     */
    public function kembalikan(Psikotes $psikotes): RedirectResponse
    {
        if (! $psikotes->catatanTerakhir()) {
            return back()->with('error', __('Catatan ini sudah ditimpa psikotes yang lebih baru, jadi tidak bisa dikembalikan ke antrian.'));
        }

        $bergantung = $psikotes->prosesLanjutan();

        if ($bergantung !== []) {
            return back()->with('error', __('Sudah ada data :data yang bergantung ke hasil psikotes ini, jadi tidak bisa dikembalikan ke antrian.', [
                'data' => implode(', ', $bergantung),
            ]));
        }

        $nama = $psikotes->nama_calon;

        DB::transaction(function () use ($psikotes): void {
            $psikotes->lead?->update(['status' => PsikotesOption::STATUS_ANTRIAN]);
            $psikotes->delete();
        });

        $this->logger->log('updated', "Mengembalikan {$nama} ke antrian psikotes (hasil {$psikotes->hasil} dibatalkan)", self::MODULE, $psikotes);

        return back()->with('success', __(':nama dikembalikan ke antrian psikotes.', ['nama' => $nama]));
    }

    /**
     * Hapus catatan hasil psikotes.
     *
     * Ditolak kalau Finance, Administrasi, atau Akademik sudah terlanjur
     * memproses lead ini: begitu dipakai di sana, hasil psikotes bukan lagi
     * sekadar catatan, tapi dasar proses lanjutan.
     */
    public function destroy(Psikotes $psikotes): RedirectResponse
    {
        $bergantung = $psikotes->prosesLanjutan();

        if ($bergantung !== []) {
            return back()->with('error', __('Sudah ada data :data yang bergantung ke hasil psikotes ini, jadi tidak bisa dihapus.', [
                'data' => implode(', ', $bergantung),
            ]));
        }

        $nama = $psikotes->nama_calon;
        $terakhir = $psikotes->catatanTerakhir();
        $lead = $psikotes->lead;

        DB::transaction(function () use ($psikotes, $terakhir, $lead): void {
            $psikotes->delete();

            // Kalau yang dihapus adalah catatan terakhir, lead dikembalikan
            // ke antrian supaya bisa dipsikotes ulang.
            if ($terakhir && $lead) {
                $lead->update(['status' => PsikotesOption::STATUS_ANTRIAN]);
            }
        });

        $this->logger->log('deleted', "Menghapus hasil psikotes {$nama}", self::MODULE, $psikotes);

        return back()->with('success', $terakhir
            ? __('Hasil psikotes :nama dihapus, dan calon siswa dikembalikan ke antrian.', ['nama' => $nama])
            : __('Hasil psikotes :nama berhasil dihapus.', ['nama' => $nama]));
    }
}
