<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use App\Support\KpiOption;
use Illuminate\Foundation\Http\FormRequest;

class SkorRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Wewenang per tahap dicek di controller, karena bergantung pada
        // status baris evaluasi, bukan cuma pada hak akses menu.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skor' => ['required', 'array', 'min:1'],
            'skor.*.id' => ['required', 'integer'],

            // Skor wajib bilangan bulat 1 sampai 5. Divalidasi di sini supaya
            // seluruh kiriman ditolak sekaligus kalau ada satu yang salah,
            // bukan baru ketahuan setelah sebagian tertulis.
            'skor.*.skor' => [
                'required', 'integer',
                'min:'.KpiOption::SKOR_MIN,
                'max:'.KpiOption::SKOR_MAKS,
            ],

            'skor.*.realisasi' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skor.required' => 'Belum ada indikator yang diberi skor.',
            'skor.*.skor.required' => 'Semua indikator harus diberi skor sebelum disubmit.',
            'skor.*.skor.integer' => __('Skor harus berupa angka bulat :min sampai :maks.', ['min' => KpiOption::SKOR_MIN, 'maks' => KpiOption::SKOR_MAKS]),
            'skor.*.skor.min' => 'Skor minimal :min.',
            'skor.*.skor.max' => 'Skor maksimal :max.',
        ];
    }
}