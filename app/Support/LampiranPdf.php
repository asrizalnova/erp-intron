<?php

declare(strict_types=1);

namespace App\Support;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Throwable;

/**
 * Menggabungkan PDF laporan (hasil dompdf) dengan lampiran bukti.
 *
 * - Gambar JPG/PNG ditempel langsung (FPDF membacanya sendiri, tanpa GD);
 *   GIF/WebP/BMP dicoba diubah ke PNG lewat GD bila tersedia.
 * - Bukti PDF: semua halamannya disalin utuh, diberi pita judul di atas.
 * - Berkas lain (Word/Excel, atau PDF yang rusak/terenkripsi) diberi halaman
 *   keterangan, karena tidak bisa dirender tanpa aplikasi tambahan.
 */
final class LampiranPdf
{
    private const PITA = 14; // tinggi pita judul di atas halaman PDF bukti (mm)

    private Fpdi $pdf;

    /**
     * @param  array<int, array{judul: string, nama: string, isi: string}>  $lampiran
     */
    public static function gabung(string $laporan, array $lampiran, string $footer): string
    {
        $self = new self;
        $self->pdf = new Fpdi;
        $self->pdf->SetAutoPageBreak(false);
        $self->pdf->SetTitle('Laporan RFA');

        $self->salinPdf($laporan, null);

        foreach ($lampiran as $i => $l) {
            $label = ($i + 1).'. '.$l['judul'].'  |  '.$l['nama'];
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($l['isi']);

            if ($mime === 'application/pdf') {
                try {
                    $self->salinPdf($l['isi'], $label);

                    continue;
                } catch (Throwable) {
                    $self->halamanKeterangan($label, 'Berkas PDF ini tidak bisa digabung (rusak, terenkripsi, atau formatnya tidak didukung). Buka langsung lewat menu RFA di sistem.', $footer);

                    continue;
                }
            }

            $gambar = $self->gambar($l['isi'], $mime);

            if ($gambar) {
                $self->halamanGambar($label, $gambar, $footer);
            } else {
                $self->halamanKeterangan($label, 'Berkas "'.$l['nama'].'" ('.$mime.') bukan gambar atau PDF, jadi isinya tidak bisa ditampilkan di laporan. Buka langsung lewat menu RFA di sistem.', $footer);
            }
        }

        return $self->pdf->Output('S');
    }

    /** Salin semua halaman sebuah PDF; kalau ada label, tambahkan pita judul di atasnya. */
    private function salinPdf(string $isi, ?string $label): void
    {
        $jumlah = $this->pdf->setSourceFile(StreamReader::createByString($isi));

        for ($n = 1; $n <= $jumlah; $n++) {
            $tpl = $this->pdf->importPage($n);
            ['width' => $w, 'height' => $h] = $this->pdf->getTemplateSize($tpl);

            if ($label === null) {
                $this->pdf->AddPage($w > $h ? 'L' : 'P', [$w, $h]);
                $this->pdf->useTemplate($tpl);

                continue;
            }

            $this->pdf->AddPage($w > $h + self::PITA ? 'L' : 'P', [$w, $h + self::PITA]);
            $this->pdf->SetFillColor(233, 237, 242);
            $this->pdf->Rect(0, 0, $w, self::PITA, 'F');
            $this->pdf->SetXY(6, 3);
            $this->pdf->SetFont('Helvetica', 'B', 9);
            $this->pdf->Cell($w - 12, 4, $this->teks('LAMPIRAN BUKTI'.($jumlah > 1 ? " (halaman {$n}/{$jumlah})" : '')), 0, 2);
            $this->pdf->SetFont('Helvetica', '', 8.5);
            $this->pdf->Cell($w - 12, 4.5, $this->teks($label), 0, 0);
            $this->pdf->useTemplate($tpl, 0, self::PITA, $w, $h);
        }
    }

    /** @param  array{0: string, 1: string, 2: int, 3: int}  $gambar  [path, tipe, lebar px, tinggi px] */
    private function halamanGambar(string $label, array $gambar, string $footer): void
    {
        $this->kepala($label, $footer);

        [$path, $tipe, $pw, $ph] = $gambar;
        $maksW = 267;
        $maksH = 158;
        $skala = min($maksW / $pw, $maksH / $ph);
        $w = $pw * $skala;
        $h = $ph * $skala;

        $this->pdf->Image($path, 15 + ($maksW - $w) / 2, 34, $w, $h, $tipe);
        @unlink($path);
    }

    private function halamanKeterangan(string $label, string $pesan, string $footer): void
    {
        $this->kepala($label, $footer);
        $this->pdf->SetXY(15, 40);
        $this->pdf->SetFont('Helvetica', 'I', 10);
        $this->pdf->SetDrawColor(150, 150, 150);
        $this->pdf->MultiCell(267, 6, $this->teks($pesan), 1);
    }

    private function kepala(string $label, string $footer): void
    {
        $this->pdf->AddPage('L', 'A4');
        $this->pdf->SetFont('Helvetica', 'B', 13);
        $this->pdf->SetXY(15, 12);
        $this->pdf->Cell(267, 7, 'LAMPIRAN BUKTI', 0, 2, 'C');
        $this->pdf->SetFont('Helvetica', 'B', 10);
        $this->pdf->Cell(267, 7, $this->teks($label), 'B', 0);

        $this->pdf->SetFont('Helvetica', '', 8);
        $this->pdf->SetTextColor(85, 85, 85);
        $this->pdf->SetXY(15, 200);
        $this->pdf->Cell(267, 4, $this->teks($footer), 0, 0);
        $this->pdf->SetTextColor(0, 0, 0);
    }

    /**
     * Simpan gambar ke berkas sementara dalam format yang dibaca FPDF.
     *
     * @return array{0: string, 1: string, 2: int, 3: int}|null
     */
    private function gambar(string $isi, string $mime): ?array
    {
        $tipe = ['image/jpeg' => 'JPG', 'image/png' => 'PNG'][$mime] ?? null;

        if (! $tipe) {
            if (! str_starts_with($mime, 'image/') || ! function_exists('imagecreatefromstring')) {
                return null;
            }

            $src = @imagecreatefromstring($isi);

            if (! $src) {
                return null;
            }

            ob_start();
            imagepng($src);
            $isi = (string) ob_get_clean();
            $tipe = 'PNG';
        }

        $ukuran = @getimagesizefromstring($isi);

        if (! $ukuran || $ukuran[0] < 1 || $ukuran[1] < 1) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'bukti');
        file_put_contents($path, $isi);

        return [$path, $tipe, $ukuran[0], $ukuran[1]];
    }

    /** FPDF memakai font inti ber-encoding Windows-1252. */
    private function teks(string $s): string
    {
        return (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
    }
}
