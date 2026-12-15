<?php

declare(strict_types=1);

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterPelanggaranRequest extends FormRequest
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
        $id = $this->route('master_pelanggaran')?->getKey();

        return [
            'kode' => ['required', 'numeric', 'min:1', 'max:9999'],
            'deskripsi' => ['required', 'string', 'max:100'],
            'poin' => ['required', 'numeric', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode',
            'deskripsi' => 'deskripsi',
            'poin' => 'poin',
        ];
    }
}
