<?php

declare(strict_types=1);

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SumberLeadRequest extends FormRequest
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
        $id = $this->route('sumber')?->id;

        return [
            'nama' => [
                'required', 'string', 'max:60',
                Rule::unique('marketing_sumber_leads', 'nama')->ignore($id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama' => 'nama sumber'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['nama.unique' => 'Sumber dengan nama ini sudah ada.'];
    }
}
