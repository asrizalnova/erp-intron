<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kirim berkas tersimpan supaya dibuka langsung di tab browser (preview),
 * bukan diunduh.
 *
 * Hanya tipe yang aman ditampilkan browser yang dibuka inline: PDF dan
 * gambar raster. Tipe lain (Word, Excel, dll.) tetap diunduh karena browser
 * memang tidak bisa menampilkannya. SVG/HTML sengaja TIDAK dibuka inline,
 * karena bisa menjalankan skrip di domain aplikasi.
 */
final class FilePreview
{
    /** @var array<string, string> ekstensi => MIME */
    private const INLINE = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];

    public static function response(string $path, ?string $nama = null): StreamedResponse
    {
        $nama = $nama ?: basename($path);
        $ekstensi = strtolower(pathinfo($nama, PATHINFO_EXTENSION) ?: pathinfo($path, PATHINFO_EXTENSION));
        $mime = self::INLINE[$ekstensi] ?? null;

        // Pastikan isi berkas memang sesuai ekstensinya sebelum dibuka inline.
        if ($mime !== null && Storage::mimeType($path) !== $mime) {
            $mime = null;
        }

        if ($mime === null) {
            return Storage::download($path, $nama, ['X-Content-Type-Options' => 'nosniff']);
        }

        return Storage::response($path, $nama, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ], 'inline');
    }

    /** Data impor portal lama menyimpan tautan (Google Drive) di kolom path berkas. */
    public static function tautan(?string $path): bool
    {
        return (bool) preg_match('#^https?://#i', (string) $path);
    }

    /** Nama tampilan bukti: nama asli, label tautan, atau nama berkas dari path. */
    public static function namaBukti(?string $path, ?string $nama = null): ?string
    {
        if (blank($path)) {
            return null;
        }
        if (filled($nama)) {
            return $nama;
        }
        if (self::tautan($path)) {
            return str_contains((string) $path, 'drive.google.com') ? 'Bukti (Google Drive)' : 'Bukti (tautan)';
        }

        return basename((string) $path);
    }
}
