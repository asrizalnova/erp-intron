<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Mail\RfaNotifikasiMail;
use App\Models\User;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Pengiriman email notifikasi bersama (RFA, LPJ, Psikotes).
 *
 * Email dikirim SETELAH respons terkirim (defer) dan kegagalannya hanya
 * dicatat ke log: server email yang mati tidak boleh menggagalkan proses.
 * Pengirim memakai email akun Superadmin.
 */
trait KirimEmailNotifikasi
{
    /**
     * @param  Collection<int, User>  $penerima
     * @param  array<string, mixed>  $isi  judul, kode, status, paragraf, ringkasan, tabel, tombol, tautan, [kategori], [lampiran]
     */
    private function kirim(Collection $penerima, array $isi): void
    {
        $penerima = $penerima->filter(fn (User $u) => filter_var($u->email, FILTER_VALIDATE_EMAIL))
            ->unique(fn (User $u) => mb_strtolower($u->email));

        if ($penerima->isEmpty()) {
            return;
        }

        $pengirim = $this->pengirim();
        $paragraf = array_values(array_filter($isi['paragraf']));

        $kirim = function () use ($penerima, $isi, $paragraf, $pengirim): void {
            // Lampiran (mis. PDF LPJ) disusun sekali untuk semua penerima, dan
            // gagal menyusunnya tidak boleh membatalkan emailnya.
            $lampiran = [];
            if (isset($isi['lampiran'])) {
                try {
                    $lampiran = ($isi['lampiran'])();
                } catch (Throwable $e) {
                    report($e);
                }
            }

            foreach ($penerima as $user) {
                try {
                    Mail::to($user->email, $user->name)->send(new RfaNotifikasiMail(
                        judul: $isi['judul'],
                        kode: $isi['kode'],
                        namaPenerima: $user->name,
                        paragraf: $paragraf,
                        status: $isi['status'],
                        ringkasan: $isi['ringkasan'],
                        tabel: $isi['tabel'],
                        tombol: $isi['tombol'],
                        tautan: $isi['tautan'],
                        pengirim: $pengirim,
                        lampiran: $lampiran,
                        kategori: $isi['kategori'] ?? 'Notifikasi Keuangan',
                    ));

                    // Jejak di storage/logs/laravel.log, supaya "emailnya terkirim belum?" bisa dicek.
                    Log::info("Email notifikasi terkirim: {$isi['judul']} – {$isi['kode']} -> {$user->email}");
                } catch (Throwable $e) {
                    Log::warning("Email notifikasi GAGAL: {$isi['judul']} – {$isi['kode']} -> {$user->email}: {$e->getMessage()}");
                    report($e);
                }
            }
        };

        // Bawaan: dikirim setelah respons (cepat). Di hosting yang mematikan proses
        // setelah respons (mis. Wasmer), set NOTIFIKASI_EMAIL_LANGSUNG=true.
        config('notifikasi.email_langsung') ? $kirim() : defer($kirim);
    }

    /**
     * Pengguna aktif (bukan Superadmin) yang role-nya punya hak approve di menu itu.
     *
     * @return Collection<int, User>
     */
    private function pemegangApprove(string $menuSlug): Collection
    {
        $roleIds = DB::table('system_menu_permissions as p')
            ->join('system_menus as m', 'm.id', '=', 'p.menu_id')
            ->where('m.slug', $menuSlug)
            ->where('p.can_approve', true)
            ->pluck('p.role_id');

        return User::query()
            ->where('is_active', true)
            ->whereIn('role_id', $roleIds)
            ->whereHas('role', fn ($q) => $q->where('is_superadmin', false))
            ->get(['id', 'name', 'email', 'role_id']);
    }

    /**
     * Pengguna aktif di divisi dengan kode tertentu (mis. "MKT").
     *
     * @return Collection<int, User>
     */
    private function anggotaDivisi(string $kode): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('division', fn ($q) => $q->where('code', $kode))
            ->get(['id', 'name', 'email']);
    }

    /**
     * Email akun Superadmin sebagai pengirim; kalau kosong, pakai MAIL_FROM di .env.
     */
    private function pengirim(): ?Address
    {
        $admin = User::query()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->whereHas('role', fn ($q) => $q->where('is_superadmin', true))
            ->orderBy('id')
            ->first(['name', 'email']);

        return $admin && filter_var($admin->email, FILTER_VALIDATE_EMAIL)
            ? new Address($admin->email, config('app.name'))
            : null;
    }

    private function e(?string $teks): string
    {
        return e((string) $teks);
    }
}
