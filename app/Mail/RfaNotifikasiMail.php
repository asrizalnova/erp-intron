<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Satu template email untuk semua pemberitahuan (RFA, LPJ, Psikotes).
 *
 * Isinya (judul, paragraf, ringkasan, tabel rincian, tombol) disusun oleh
 * RfaNotifier; kelas ini hanya membungkusnya ke tampilan yang sama.
 */
class RfaNotifikasiMail extends Mailable
{
    /**
     * @param  array<int, string>  $paragraf  HTML yang sudah di-escape
     * @param  array<string, string>  $ringkasan  label => nilai
     * @param  array{kolom: array<int, string>, kanan: array<int, int>, baris: array<int, array<int, string>>, total: array<string, string>}|null  $tabel
     * @param  array<string, string>  $lampiran  nama berkas PDF => isi
     */
    public function __construct(
        public readonly string $judul,
        public readonly string $kode,
        public readonly string $namaPenerima,
        public readonly array $paragraf,
        public readonly string $status,
        public readonly array $ringkasan,
        public readonly ?array $tabel,
        public readonly string $tombol,
        public readonly string $tautan,
        public readonly ?Address $pengirim = null,
        public readonly array $lampiran = [],
        public readonly string $kategori = 'Notifikasi Keuangan',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->pengirim,
            subject: $this->judul.' – '.$this->kode,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rfa-notifikasi', text: 'emails.rfa-notifikasi-text');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return collect($this->lampiran)
            ->map(fn (string $isi, string $nama) => Attachment::fromData(fn () => $isi, $nama)->withMime('application/pdf'))
            ->values()
            ->all();
    }
}
