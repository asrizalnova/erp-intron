<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use App\Support\SuggestionOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuggestionReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Wewenang meninjau dicek di controller lewat PermissionService.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_reward' => ['required', Rule::in(SuggestionOption::statusReward())],

            // Wajib kalau usulan tidak terpilih: tanpa alasan, pengaju tidak
            // tahu apa yang kurang dan tidak belajar apa pun dari penolakan.
            'catatan_hr' => [
                Rule::requiredIf(fn (): bool => $this->input('status_reward') === SuggestionOption::TIDAK_TERPILIH),
                'nullable', 'string', 'max:2000',
            ],

            // Jalur koreksi nomor registrasi, dipakai untuk usulan lama hasil
            // migrasi yang nomornya kosong atau salah.
            'no_registrasi_ss' => ['nullable', 'string', 'max:50'],

            // Tanggal efektif usulan diterapkan, diisi HR saat usulan terpilih.
            'tgl_efektif' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status_reward' => 'status reward',
            'catatan_hr' => 'catatan HR',
            'no_registrasi_ss' => 'nomor registrasi',
            'tgl_efektif' => 'tanggal efektif',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_hr.required' => 'Tulis alasannya kalau usulan tidak terpilih.',
        ];
    }
}