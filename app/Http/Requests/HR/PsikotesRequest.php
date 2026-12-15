<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Support\PsikotesOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PsikotesRequest extends FormRequest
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
        return [
            'hasil' => ['required', Rule::in(PsikotesOption::hasil())],
            'tanggal_psikotes' => ['nullable', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'hasil' => 'hasil psikotes',
            'tanggal_psikotes' => 'tanggal psikotes',
            'catatan' => 'catatan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_psikotes.before_or_equal' => 'Tanggal psikotes tidak boleh di masa depan.',
        ];
    }
}
