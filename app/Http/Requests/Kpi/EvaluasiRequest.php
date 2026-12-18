<?php

declare(strict_types=1);

namespace App\Http\Requests\Kpi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvaluasiRequest extends FormRequest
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
            // Pengguna yang KPI-nya disembunyikan Superadmin tidak bisa dibuatkan evaluasi.
            'username' => ['required', 'string', Rule::exists('system_users', 'username')->where('is_active', true)->where('tanpa_kpi', false)],

            // Atasan penilai WAJIB diisi. Kolomnya NOT NULL, dan tanpa atasan
            // alur tiga tahap tidak bisa jalan: evaluasi akan mentok selamanya
            // di tahap Atasan karena tidak ada yang berwenang mengisinya.
            // Nilai bawaannya diambil dari atasan karyawan, tapi HR boleh
            // mengganti, misal saat atasan langsungnya sedang cuti panjang.
            'atasan_username' => [
                'required', 'string', 'different:username',
                Rule::exists('system_users', 'username')->where('is_active', true),
            ],

            'periode' => ['required', 'string', 'max:50'],

            // Batas karyawan mengisi Evaluasi Mandiri; lewat dari ini terkunci.
            'batas_mandiri' => ['required', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => 'karyawan',
            'atasan_username' => 'atasan penilai',
            'periode' => 'periode',
            'batas_mandiri' => 'batas waktu Evaluasi Mandiri',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.exists' => 'Karyawan ini tidak terdaftar, akunnya nonaktif, atau KPI-nya disembunyikan Superadmin.',
            'atasan_username.exists' => 'Atasan penilai tidak terdaftar atau akunnya nonaktif.',
            'batas_mandiri.after' => 'Batas waktu Evaluasi Mandiri harus di waktu yang akan datang.',
            'atasan_username.different' => 'Atasan penilai tidak boleh orang yang sama dengan karyawan yang dinilai.',
        ];
    }
}