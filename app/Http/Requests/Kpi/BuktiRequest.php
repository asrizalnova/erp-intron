<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use Illuminate\Foundation\Http\FormRequest;

class BuktiRequest extends FormRequest
{
    /** Jenis berkas yang diterima sebagai bukti KPI. */
    public const EKSTENSI = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];

    /** Batas ukuran dalam kilobyte. */
    public const MAKS_KB = 5120;

    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; kepemilikan evaluasi dicek di controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bukti' => [
                'required',
                'file',
                'max:'.self::MAKS_KB,

                // Dicek dua lapis: `mimes` membaca isi berkas, `extensions`
                // membaca namanya. Keduanya dipakai supaya file berbahaya yang
                // namanya disamarkan jadi .pdf tidak lolos.
                'mimes:'.implode(',', self::EKSTENSI),
                'extensions:'.implode(',', self::EKSTENSI),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['bukti' => 'berkas bukti'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti.max' => __('Ukuran berkas maksimal :mb MB.', ['mb' => self::MAKS_KB / 1024]),
            'bukti.mimes' => 'Jenis berkas tidak didukung. Pakai :values.',
            'bukti.extensions' => 'Jenis berkas tidak didukung. Pakai :values.',
        ];
    }
}