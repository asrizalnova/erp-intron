<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use App\Support\KpiOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndikatorRequest extends FormRequest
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
            'jabatan' => ['required', 'string', 'max:100', Rule::exists('hr_master_jabatan', 'nama')],
            'jenis' => ['required', Rule::in(KpiOption::jenis())],
            'area_fokus' => ['required', 'string', 'max:100'],
            'kpi_target' => ['required', 'string', 'max:2000'],

            // Bobot dalam persen. Dibatasi sampai total tertinggi yang mungkin
            // supaya satu indikator tidak bisa menelan seluruh porsi.
            'bobot' => ['required', 'numeric', 'min:0.5', 'max:'.KpiOption::BOBOT_TEKNIS_TOTAL],

            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jabatan' => 'jabatan',
            'jenis' => 'jenis indikator',
            'area_fokus' => 'area fokus',
            'kpi_target' => 'target KPI',
            'bobot' => 'bobot',
            'urutan' => 'urutan tampil',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jabatan.exists' => 'Jabatan ini tidak terdaftar di Master Jabatan.',
        ];
    }
}