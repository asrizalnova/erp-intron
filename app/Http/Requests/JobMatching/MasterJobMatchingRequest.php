<?php

declare(strict_types=1);

namespace App\Http\Requests\JobMatching;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterJobMatchingRequest extends FormRequest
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
        $id = $this->route('master_job_matching')?->getKey();

        return [
            'kategori' => ['required', 'string', 'max:100'],
            'nilai' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kategori' => 'kategori',
            'nilai' => 'nilai',
        ];
    }
}
