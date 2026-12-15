<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriKasManualRequest extends FormRequest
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
        $id = $this->route('kategori_kas_manual')?->getKey();

        return [
            'nama' => ['required', 'string', 'max:150'],
            'berlaku_untuk' => ['required', 'string', Rule::in(['Masuk', 'Keluar', 'Keduanya'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama kategori',
            'berlaku_untuk' => 'berlaku untuk',
        ];
    }
}
