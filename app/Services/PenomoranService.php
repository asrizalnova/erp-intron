<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Jabatan;
use App\Models\KodeDokumen;
use App\Models\PenomoranCounter;
use App\Models\PenomoranLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penomoran dokumen terpusat — pengganti generateNomorDokumen_ (Penomoran.gs).
 *
 * Format: {KODE}-{KodeJabatan}-{KodeStaf}/{MM}/{YY}/{NNNN}
 * Contoh: DSS-CC-ABD/11/26/0007
 *
 * Dipakai bersama oleh Suggestion System, RFA, dan Evaluasi KPI, jadi
 * perubahan format cukup di satu tempat.
 *
 * Kode Staf dan Kode Jabatan dibuat SEKALI lalu disimpan permanen, bukan
 * dihitung ulang tiap kali. Kalau dihitung ulang, mengganti nama orang atau
 * nama jabatan akan mengubah kodenya, dan nomor dokumen lama jadi tidak
 * cocok lagi dengan pemiliknya.
 */
class PenomoranService
{
    /** Dipakai kalau jabatan tidak ketemu di master. */
    private const KODE_JABATAN_CADANGAN = 'XX';

    /**
     * Kode jabatan cadangan per divisi, dipakai untuk akun yang belum punya
     * jabatan. Disalin dari ROLES_FALLBACK_KODE_JABATAN di Config.gs.
     *
     * @var array<string, string>
     */
    private const KODE_DIVISI = [
        'Superadmin' => 'SA',
        'Administrasi' => 'AD',
        'Akademik' => 'AK',
        'Marketing' => 'MK',
        'Finance' => 'FN',
        'HR' => 'HR',
        'GA' => 'GA',
        'Sensei' => 'SS',
        'Job Matching' => 'JM',
    ];

    /**
     * Terbitkan satu nomor dokumen dan catat di log.
     *
     * Seluruhnya dibungkus satu transaksi: counter naik, nomor terbentuk, dan
     * lognya tertulis bersama-sama. Kalau lognya gagal, counter ikut dibatalkan,
     * supaya tidak ada nomor yang "hangus" tanpa pemilik.
     *
     * @throws RuntimeException kalau kode dokumen belum terdaftar.
     */
    public function terbitkan(User $user, string $kodeDokumen, string $modul, int|string $referensiId): string
    {
        // Sengaja TIDAK menyaring status Aktif. Kode dokumen di sini konstanta
        // milik modul, bukan pilihan user, jadi satu klik Nonaktif di Kelola
        // Kode Dokumen tidak boleh memblokir seluruh pengajuan perusahaan.
        $kodeAda = KodeDokumen::query()->where('kode', $kodeDokumen)->exists();

        if (! $kodeAda) {
            throw new RuntimeException(
                "Kode Dokumen \"{$kodeDokumen}\" belum ada di Master Kode Dokumen. "
                .'Tambahkan dulu lewat menu Penomoran Dokumen.'
            );
        }

        $user->loadMissing(['jabatan', 'division']);

        $bulan = now()->format('m');
        $tahun = now()->format('y');

        return DB::transaction(function () use ($user, $kodeDokumen, $modul, $referensiId, $bulan, $tahun): string {
            $kodeStaf = $this->kodeStaf($user);
            $kodeJabatan = $this->kodeJabatan($user);

            $urut = $this->naikkanCounter($kodeDokumen, $bulan, $tahun);

            $nomor = sprintf(
                '%s-%s-%s/%s/%s/%04d',
                $kodeDokumen, $kodeJabatan, $kodeStaf, $bulan, $tahun, $urut,
            );

            PenomoranLog::create([
                'nomor_lengkap' => $nomor,
                'kode_dokumen' => $kodeDokumen,
                'kode_jabatan' => $kodeJabatan,
                'kode_staf' => $kodeStaf,
                'username' => $user->username,
                'nama' => $user->name,
                'divisi' => $user->division?->name ?? '',
                'modul' => $modul,
                'referensi_id' => (string) $referensiId,
            ]);

            return $nomor;
        });
    }

    /**
     * Kode staf 3 huruf, diturunkan dari nama lalu disimpan di kolom
     * `staff_code` supaya tidak berubah lagi seumur akun.
     */
    public function kodeStaf(User $user): string
    {
        if (filled($user->staff_code)) {
            return mb_strtoupper($user->staff_code);
        }

        $dipakai = User::query()
            ->whereNotNull('staff_code')
            ->where('id', '!=', $user->id)
            ->pluck('staff_code')
            ->all();

        $kode = $this->kodeUnik($this->inisial($user->name, 3), 3, $dipakai, 'Kode Staf');

        $user->forceFill(['staff_code' => $kode])->save();

        return $kode;
    }

    /**
     * Kode jabatan 2 huruf, disimpan di `hr_jabatan.kode_jabatan`.
     *
     * Akun tanpa jabatan tidak dianggap error: dia jatuh ke kode divisinya,
     * lalu ke XX. Modul lain tidak boleh gagal menyimpan cuma karena data
     * jabatan belum rapi.
     */
    public function kodeJabatan(User $user): string
    {
        $jabatan = $user->jabatan;

        if ($jabatan === null) {
            return self::KODE_DIVISI[$user->division?->name] ?? self::KODE_JABATAN_CADANGAN;
        }

        if (filled($jabatan->kode_jabatan)) {
            return mb_strtoupper($jabatan->kode_jabatan);
        }

        $dipakai = Jabatan::query()
            ->whereNotNull('kode_jabatan')
            ->where('id', '!=', $jabatan->id)
            ->pluck('kode_jabatan')
            ->all();

        $kode = $this->kodeUnik($this->kandidatJabatan($jabatan->nama), 2, $dipakai, 'Kode Jabatan');

        $jabatan->forceFill(['kode_jabatan' => $kode])->save();

        return $kode;
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    /**
     * Naikkan counter bulan berjalan dan kembalikan nomor urutnya.
     *
     * lockForUpdate menahan baris counter sampai transaksi selesai, supaya dua
     * pengajuan yang bersamaan tidak sama-sama membaca angka lama lalu
     * menerbitkan nomor kembar.
     */
    private function naikkanCounter(string $kodeDokumen, string $bulan, string $tahun): int
    {
        $cari = fn () => PenomoranCounter::query()
            ->where('kode_dokumen', $kodeDokumen)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->first();

        if ($baris = $cari()) {
            $baris->increment('counter_terakhir');

            return (int) $baris->counter_terakhir;
        }

        try {
            PenomoranCounter::create([
                'kode_dokumen' => $kodeDokumen,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'counter_terakhir' => 1,
            ]);

            return 1;
        } catch (QueryException) {
            // Transaksi lain menyisipkan baris counter yang sama lebih dulu.
            // Unique index-nya menangkap itu, jadi tinggal baca ulang dan naikkan.
            $baris = $cari();

            if ($baris === null) {
                throw new RuntimeException('Gagal menyiapkan counter penomoran. Coba ulangi.');
            }

            $baris->increment('counter_terakhir');

            return (int) $baris->counter_terakhir;
        }
    }

    /**
     * Inisial dari tiap kata, dilanjutkan huruf kata terakhir kalau masih kurang.
     *
     * "Andi Budi Doni" -> ABD, "Siti" -> SIT.
     */
    private function inisial(?string $nama, int $panjang): string
    {
        $kata = preg_split('/[^A-Z]+/', mb_strtoupper((string) $nama), -1, PREG_SPLIT_NO_EMPTY) ?: ['X'];

        $hasil = '';

        foreach ($kata as $k) {
            if (mb_strlen($hasil) >= $panjang) {
                break;
            }

            $hasil .= mb_substr($k, 0, 1);
        }

        $terakhir = $kata[count($kata) - 1];
        $i = 1;

        while (mb_strlen($hasil) < $panjang && $i < mb_strlen($terakhir)) {
            $hasil .= mb_substr($terakhir, $i, 1);
            $i++;
        }

        return mb_substr(str_pad($hasil, $panjang, 'X'), 0, $panjang);
    }

    /**
     * Kandidat kode jabatan 2 huruf.
     *
     * Jabatan yang kata pertamanya sudah berupa singkatan dua huruf ("HR
     * Generalist Staff", "IT Staff") memakai singkatan itu apa adanya, karena
     * itulah yang orang kenali.
     */
    private function kandidatJabatan(?string $nama): string
    {
        $kata = preg_split('/[^A-Z]+/', mb_strtoupper((string) $nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($kata === []) {
            return self::KODE_JABATAN_CADANGAN;
        }

        if (mb_strlen($kata[0]) <= 2) {
            return mb_strlen($kata[0]) === 2
                ? $kata[0]
                : $kata[0].(isset($kata[1]) ? mb_substr($kata[1], 0, 1) : 'X');
        }

        if (count($kata) >= 2) {
            return mb_substr($kata[0], 0, 1).mb_substr($kata[1], 0, 1);
        }

        return mb_substr($kata[0].'X', 0, 2);
    }

    /**
     * Cari kode yang belum dipakai. Kalau bentrok, huruf terakhir diganti
     * angka 1 sampai 9.
     *
     * @param  array<int, string|null>  $dipakai
     */
    private function kodeUnik(string $kandidat, int $panjang, array $dipakai, string $label): string
    {
        $dipakai = array_filter(array_map(
            fn ($k): string => mb_strtoupper((string) $k),
            $dipakai,
        ));

        if (! in_array($kandidat, $dipakai, true)) {
            return $kandidat;
        }

        for ($digit = 1; $digit <= 9; $digit++) {
            $alternatif = mb_substr($kandidat, 0, $panjang - 1).$digit;

            if (! in_array($alternatif, $dipakai, true)) {
                return $alternatif;
            }
        }

        throw new RuntimeException(
            "Tidak bisa membuat {$label} unik otomatis dari \"{$kandidat}\". Isi manual lewat menu terkait."
        );
    }
}