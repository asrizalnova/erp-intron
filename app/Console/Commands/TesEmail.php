<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Cek pengiriman email dari server: tampilkan setelan mail yang aktif (tanpa
 * password), lalu kirim satu email percobaan dan tampilkan error aslinya.
 *
 *   php artisan email:tes alamat@contoh.com
 */
class TesEmail extends Command
{
    protected $signature = 'email:tes {alamat : Alamat email tujuan}';

    protected $description = 'Kirim email percobaan dan tampilkan setelan mail yang aktif';

    public function handle(): int
    {
        $mailer = (string) config('mail.default');
        $smtp = config('mail.mailers.smtp', []);

        $this->table(['Setelan', 'Nilai'], [
            ['MAIL_MAILER', $mailer],
            ['MAIL_HOST : PORT', ($smtp['host'] ?? '-').' : '.($smtp['port'] ?? '-')],
            ['MAIL_USERNAME', $smtp['username'] ?? '-'],
            ['MAIL_PASSWORD', filled($smtp['password'] ?? null) ? 'terisi ('.strlen((string) $smtp['password']).' karakter)' : 'KOSONG'],
            ['MAIL_FROM_ADDRESS', (string) config('mail.from.address')],
            ['NOTIFIKASI_EMAIL_LANGSUNG', config('notifikasi.email_langsung') ? 'true' : 'false'],
        ]);

        if ($mailer === 'log' || $mailer === 'array') {
            $this->warn("MAIL_MAILER = {$mailer}: email TIDAK dikirim sungguhan, hanya dicatat. Set MAIL_MAILER=smtp di environment server.");
        }

        try {
            Mail::raw('Email percobaan dari '.config('app.name').' ('.config('app.url').') pada '.now()->format('d/m/Y H:i:s').'.', function ($m): void {
                $m->to($this->argument('alamat'))->subject('[TES] Email percobaan '.config('app.name'));
            });
        } catch (Throwable $e) {
            $this->error('GAGAL: '.get_class($e));
            $this->line($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Terkirim ke '.$this->argument('alamat').'. Cek kotak masuk / spam.');

        return self::SUCCESS;
    }
}
