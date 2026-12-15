<?php

declare(strict_types=1);

namespace App\Http\Requests\Penomoran;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KodeDokumenRequest extends FormRequest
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
        $id = $this->route('kode_dokumen')?->getKey();

        return [
            'kode' => ['required', 'string', 'max:50', Rule::unique('penomoran_kode_dokumen', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:150'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Kode selalu disimpan huruf besar supaya nomor dokumen konsisten.
        $this->merge([
            'kode' => $this->filled('kode') ? mb_strtoupper(trim((string) $this->input('kode'))) : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode',
            'nama' => 'nama dokumen',
        ];
    }
}
