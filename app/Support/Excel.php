<?php

declare(strict_types=1);

namespace App\Support;

use Shuchkin\SimpleXLSXGen;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembantu ekspor .xlsx berbasis SimpleXLSXGen (tidak butuh ekstensi zip).
 *
 * Teks dari pengguna selalu lewat teks() supaya tidak dibaca sebagai tag
 * format atau ditebak jadi angka/tanggal oleh library.
 */
final class Excel
{
    /** Baris judul + keterangan, baris kosong, lalu header tabel. */
    public static function kepala(string $judul, string $keterangan, array $kolom): array
    {
        return [
            ['<b><style font-size="14">'.self::aman($judul).'</style></b>'],
            [self::teks($keterangan)],
            [],
            array_map(fn (string $k) => '<style bgcolor="#E9EDF2" border="thin"><b><center>'.self::aman($k).'</center></b></style>', $kolom),
        ];
    }

    public static function teks(mixed $v): string
    {
        return "\0".(string) ($v ?? '');
    }

    /** Angka rupiah tetap numerik (bisa dijumlah di Excel), tampil 1.234.567. */
    public static function rupiah(float|int|null $n): string
    {
        return '<style nf="#,##0">'.round((float) $n).'</style>';
    }

    public static function tebal(string $teks): string
    {
        return '<b>'.self::aman($teks).'</b>';
    }

    public static function totalRupiah(float|int $n): string
    {
        return '<b><style nf="#,##0">'.round((float) $n).'</style></b>';
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheet  nama sheet => baris
     */
    public static function unduh(array $sheet, string $namaBerkas): Response
    {
        $xlsx = null;

        foreach ($sheet as $nama => $baris) {
            $xlsx = $xlsx === null ? SimpleXLSXGen::fromArray($baris, $nama) : $xlsx->addSheet($baris, $nama);
            $xlsx->freezePanes('A5'); // header tabel tetap terlihat saat digulir
            $xlsx->setColWidth('A', 6); // kolom No; tanpa ini ikut melebar karena judul di A1
        }

        $xlsx->setDefaultFont('Calibri')->setDefaultFontSize(11);

        return response((string) $xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$namaBerkas.'"',
        ]);
    }

    /** Teks milik sendiri yang dibungkus tag: buang karakter yang mengganggu tag. */
    private static function aman(string $s): string
    {
        return str_replace(['<', '>'], ['(', ')'], $s);
    }
}
