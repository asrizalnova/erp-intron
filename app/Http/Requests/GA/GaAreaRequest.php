<?php

declare(strict_types=1);

namespace App\Http\Requests\GA;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GaAreaRequest extends FormRequest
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
        $id = $this->route('ga_area')?->getKey();

        return [
            'nama_area' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_area' => 'nama area',
        ];
    }
}
