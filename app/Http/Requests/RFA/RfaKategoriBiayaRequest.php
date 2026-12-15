<?php

declare(strict_types=1);

namespace App\Http\Requests\RFA;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RfaKategoriBiayaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses sudah dijaga middleware permission pada route.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('rfa_kategori_biaya')?->getKey();

        return [
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', 'string', Rule::in(['OPEX', 'CAPEX'])],
            'perlu_lpj' => ['nullable', 'string', Rule::in(['Ya', 'Tidak'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama kategori',
            'tipe' => 'tipe',
            'perlu_lpj' => 'wajib lpj',
        ];
    }
}
