<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use App\Support\SuggestionOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; kepemilikan usulan dicek di controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kriteria_ss' => ['required', Rule::in(SuggestionOption::kriteria())],
            'judul_ss' => ['required', 'string', 'max:255'],

            // Kolomnya longtext, tapi dibatasi supaya isian tetap terbaca di
            // tabel review HR. Usulan yang perlu lebih panjang dari ini
            // sebaiknya dilampirkan sebagai berkas bukti.
            'keterangan_hasil' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kriteria_ss' => 'kriteria',
            'judul_ss' => 'judul usulan',
            'keterangan_hasil' => 'keterangan hasil',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kriteria_ss.in' => 'Kriteria harus salah satu dari :values.',
            'keterangan_hasil.required' => 'Jelaskan usulannya, apa masalahnya dan apa hasil yang diharapkan.',
        ];
    }
}