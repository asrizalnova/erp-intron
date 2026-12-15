<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Karyawan;
use App\Support\KaryawanOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Karyawan
 */
class KaryawanResource extends JsonResource
{
    /** Kontrak dianggap mendekati habis dalam rentang ini. */
    private const AMBANG_KONTRAK_HARI = 30;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sisaKontrak = $this->sisaHariKontrak();

        return [
            'id' => $this->id,
            'nama_lengkap' => $this->namaLengkap(),
            'inisial' => $this->inisial(),
            'status' => $this->status,
            'aktif' => $this->aktif(),
            'usia' => $this->usia(),

            // Nilai mentah tiap field, dipakai form edit dan halaman detail.
            // Tanggal dikirim sebagai 'Y-m-d' supaya langsung cocok dengan
            // <input type="date">.
            'field' => $this->nilaiField(),

            // Versi siap tampil, sudah diformat untuk dibaca manusia.
            'tampil' => $this->nilaiTampil(),

            'sisa_hari_kontrak' => $sisaKontrak,

            // Ditandai kalau kontraknya habis dalam 30 hari ke depan atau
            // sudah lewat padahal orangnya masih Aktif. Dua-duanya perlu
            // tindakan HR.
            'kontrak_perlu_perhatian' => $this->aktif()
                && $sisaKontrak !== null
                && $sisaKontrak <= self::AMBANG_KONTRAK_HARI,

            'dibuat_oleh' => $this->dibuat_oleh,
            'diperbarui_oleh' => $this->diperbarui_oleh,
            'diperbarui' => $this->updated_at?->translatedFormat('d M Y'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function nilaiField(): array
    {
        $hasil = [];

        foreach (KaryawanOption::skema() as $field) {
            $nilai = $this->{$field['key']};

            $hasil[$field['key']] = $field['tipe'] === 'date'
                ? $nilai?->format('Y-m-d')
                : $nilai;
        }

        return $hasil;
    }

    /**
     * @return array<string, string>
     */
    private function nilaiTampil(): array
    {
        $hasil = [];

        foreach (KaryawanOption::skema() as $field) {
            $nilai = $this->{$field['key']};

            if ($field['tipe'] === 'date') {
                $hasil[$field['key']] = $nilai?->translatedFormat(($field['format'] ?? null) === 'dmy' ? 'd-m-Y' : 'd M Y') ?? '-';

                continue;
            }

            $hasil[$field['key']] = blank($nilai) ? '-' : (string) $nilai;
        }

        return $hasil;
    }
}