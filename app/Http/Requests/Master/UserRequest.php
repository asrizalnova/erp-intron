<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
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
        $userId = $this->route('user')?->id;
        $isCreate = $this->isMethod('post');

        return [
            'name' => ['required', 'string', 'max:150'],
            // Email boleh dipakai bersama beberapa akun; identitas login adalah username.
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('system_users', 'username')->ignore($userId),
            ],
            'employee_number' => [
                'nullable', 'string', 'max:50',
                Rule::unique('system_users', 'employee_number')->ignore($userId)->whereNull('deleted_at'),
            ],
            'password' => [
                $isCreate ? 'required' : 'nullable',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'jabatan_id' => ['nullable', 'integer', Rule::exists('hr_master_jabatan', 'id')],

            // Atasan tidak boleh diri sendiri. Kalau dibiarkan, penilaian KPI
            // tahap kedua jadi menilai diri sendiri dan tahapannya kehilangan
            // guna.
            'atasan_id' => [
                'nullable', 'integer',
                Rule::exists('system_users', 'id')->whereNull('deleted_at'),
                Rule::notIn(array_filter([$userId])),
            ],
            'role_id' => ['required', 'integer', Rule::exists('system_roles', 'id')->whereNull('deleted_at')],
            'division_id' => ['nullable', 'integer', Rule::exists('system_divisions', 'id')->whereNull('deleted_at')],
            'is_active' => ['required', 'boolean'],
            // Tidak dinilai KPI: hanya Superadmin yang boleh mengubah (dicek di controller).
            'tanpa_kpi' => ['sometimes', 'boolean'],
            'joined_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'username' => 'username',
            'email' => 'email',
            'employee_number' => 'nomor induk',
            'password' => 'password',
            'phone' => 'nomor telepon',
            'jabatan_id' => 'jabatan',
            'atasan_id' => 'atasan',
            'role_id' => 'role',
            'division_id' => 'divisi',
            'is_active' => 'status',
            'joined_at' => 'tanggal masuk',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_number.unique' => 'Nomor induk ini sudah dipakai pengguna lain.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'jabatan_id.exists' => 'Jabatan ini tidak ada di Master Jabatan.',
            'atasan_id.not_in' => 'Atasan tidak boleh diri sendiri.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            ...($this->has('tanpa_kpi') ? ['tanpa_kpi' => $this->boolean('tanpa_kpi')] : []),
        ]);
    }
}