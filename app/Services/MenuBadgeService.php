<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Controllers\Marketing\TandaJadiController;
use App\Models\KpiEvaluasi;
use App\Models\Lead;
use App\Models\Siswa;
use App\Models\LpjLaporan;
use App\Models\RfaKategoriBiaya;
use App\Models\RfaPengajuan;
use App\Models\SuratBiaya;
use App\Models\TandaJadi;
use App\Models\TodoHarian;
use App\Models\User;
use App\Support\AkademikOption;
use App\Support\KpiOption;
use App\Support\LpjOption;
use App\Support\MarketingOption;
use App\Support\PsikotesOption;
use App\Support\RfaOption;
use App\Support\SuratBiayaOption;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Angka "belum diproses" di samping nama menu sidebar.
 *
 * Hanya dihitung untuk menu yang memang tampil bagi user, jadi orang yang
 * tidak punya akses ke RFA Direktur tidak ikut menjalankan query-nya.
 */
class MenuBadgeService
{
    /**
     * @param  list<string>  $slugs  menu yang tampil di sidebar user
     * @return array<string, int>  slug => jumlah (hanya yang > 0)
     */
    public function untuk(User $user, array $slugs): array
    {
        $hitung = $this->penghitung($user);
        $hasil = [];

        foreach (array_intersect($slugs, array_keys($hitung)) as $slug) {
            try {
                $n = (int) $hitung[$slug]();
            } catch (Throwable $e) {
                // Badge cuma pelengkap: jangan sampai seluruh halaman gagal karenanya.
                Log::warning("Badge menu {$slug} gagal dihitung: {$e->getMessage()}");
                $n = 0;
            }

            if ($n > 0) {
                $hasil[$slug] = $n;
            }
        }

        return $hasil;
    }

    /** @return array<string, callable(): int> */
    private function penghitung(User $user): array
    {
        return [
            // Antrian kerja per divisi
            'hr' => fn () => Lead::query()->where('status', PsikotesOption::STATUS_ANTRIAN)->whereDoesntHave('psikotes')->count(),
            'tanda-jadi' => fn () => TandaJadi::query()->menunggu()->count(),
            'rfa-finance' => fn () => RfaPengajuan::query()->whereIn('status', [RfaOption::MENUNGGU_FINANCE, RfaOption::DISETUJUI])->count(),
            'rfa-direktur' => fn () => RfaPengajuan::query()->where('status', RfaOption::MENUNGGU_DIREKTUR)->count(),
            'lpj-finance' => fn () => LpjLaporan::query()->where('status', LpjOption::MENUNGGU_REVIEW)->count(),
            'akademik-siswa' => fn () => Siswa::query()->where('status_pelatihan', AkademikOption::SISWA_MENUNGGU)->count(),
            'finance-surat-biaya' => fn () => SuratBiaya::query()->where('status', SuratBiayaOption::DRAFT)->count(),

            // Marketing: calon siswa yang masih tahap Dihubungi, Tanda Jadi yang perlu
            // diinput (belum / ditolak Finance), surat biaya terbit yang belum dikirim.
            'marketing' => fn () => Lead::query()->where('status', MarketingOption::STATUS_AWAL)->count(),
            'marketing-tanda-jadi' => fn () => app(TandaJadiController::class)->jumlahPerluInput(),
            'marketing-surat-biaya' => fn () => SuratBiaya::query()->where('status', SuratBiayaOption::TERBIT)->count(),

            // Pekerjaan pribadi
            'lpj-saya' => fn () => RfaPengajuan::query()
                ->milik($user->username)
                ->where('status', RfaOption::DANA_DICAIRKAN)
                ->whereNotIn('kategori_biaya', RfaKategoriBiaya::query()
                    ->where('perlu_lpj', RfaKategoriBiaya::TIDAK_PERLU_LPJ)->select('nama'))
                ->whereDoesntHave('lpj', fn ($q) => $q->aktif())
                ->count(),
            'todolist' => fn () => TodoHarian::query()->milik($user->username)->aktif()->count(),

            // KPI: staf -> di KPI Saya, KPI yang perlu diisi (penilaian mandiri, plus
            // menilai tim kalau dia atasan). Direktur & Manajer -> di Resume KPI,
            // KPI yang perlu dinilai. Superadmin tidak diberi angka.
            'kpi-saya' => fn () => $this->pimpinan($user) ? 0 : $this->kpiPerluDitangani($user),
            'kpi-resume' => fn () => $this->pimpinan($user) ? $this->kpiPerluDitangani($user) : 0,
        ];
    }

    private function pimpinan(User $user): bool
    {
        return in_array($user->role?->slug, ['direktur', 'manajer'], true);
    }

    private function kpiPerluDitangani(User $user): int
    {
        if ($user->isSuperAdmin()) {
            return 0;
        }

        $menilaiTim = KpiEvaluasi::query()->menungguAtasan($user->username)->count();

        if ($this->pimpinan($user)) {
            return $menilaiTim + KpiEvaluasi::query()->menungguPimpinan()->count();
        }

        return $menilaiTim + KpiEvaluasi::query()->milik($user->username)->where('status', KpiOption::MENUNGGU_MANDIRI)->count();
    }
}
