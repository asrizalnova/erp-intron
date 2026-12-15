<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Catatan pada keputusan Finance atas satu laporan LPJ.
 *
 * Menolak HARUS beralasan: laporan yang ditolak dikembalikan untuk direvisi,
 * dan tanpa alasan pelapor tidak tahu baris mana yang bermasalah. Menyetujui
 * boleh tanpa catatan.
 *
 * Batas 100 karakter mengikuti lebar kolom `catatan_finance`.
 */
class LpjKeputusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan' => [
                $this->routeIs('*.tolak') ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['catatan' => $this->routeIs('*.tolak') ? 'alasan pengembalian' : 'catatan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Tulis alasannya, supaya pelapor tahu baris mana yang perlu diperbaiki.',
            'catatan.max' => 'Catatan maksimal 100 karakter.',
        ];
    }
}