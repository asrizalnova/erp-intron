<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DivisionRequest extends FormRequest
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
        $divisionId = $this->route('division')?->id;

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('system_divisions', 'name')->ignore($divisionId)->whereNull('deleted_at'),
            ],
            'code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/',
                Rule::unique('system_divisions', 'code')->ignore($divisionId)->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama divisi',
            'code' => 'kode divisi',
            'description' => 'keterangan',
            'is_active' => 'status',
            'sort_order' => 'urutan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode divisi hanya boleh huruf kapital, angka, dan tanda minus.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'code' => strtoupper(trim((string) $this->input('code'))),
        ]);
    }
}
