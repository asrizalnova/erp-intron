<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JabatanRequest extends FormRequest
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
        $id = $this->route('jabatan')?->getKey();

        return [
            'nama' => ['required', 'string', 'max:150'],
            'kode_jabatan' => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Kode selalu disimpan huruf besar supaya nomor dokumen konsisten.
        $this->merge([
            'kode_jabatan' => $this->filled('kode_jabatan') ? mb_strtoupper(trim((string) $this->input('kode_jabatan'))) : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama jabatan',
            'kode_jabatan' => 'kode jabatan',
        ];
    }
}
