<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use App\Models\KpiSkor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NilaiBuktiRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Wewenang tahap dicek di controller, karena bergantung pada status
        // evaluasi dan atasan yang disnapshot di baris evaluasi.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bukti_diterima' => ['required', Rule::in([KpiSkor::BUKTI_DITERIMA, KpiSkor::BUKTI_DITOLAK])],

            // Wajib kalau bukti ditolak: tanpa alasan, yang bersangkutan tidak
            // tahu apa yang harus diperbaiki saat mengunggah ulang.
            'bukti_keterangan' => [
                Rule::requiredIf(fn (): bool => $this->input('bukti_diterima') === KpiSkor::BUKTI_DITOLAK),
                'nullable', 'string', 'max:100',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bukti_diterima' => 'status bukti',
            'bukti_keterangan' => 'keterangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti_keterangan.required' => 'Tulis alasannya kalau bukti ditolak.',
            'bukti_keterangan.max' => 'Keterangan maksimal 100 karakter.',
        ];
    }
}