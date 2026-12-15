<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\Support\TandaJadiOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifikasiTandaJadiRequest extends FormRequest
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
        $aksi = $this->input('aksi');

        return [
            'aksi' => ['required', Rule::in(TandaJadiOption::aksi())],

            // Nominal hanya relevan saat mengoreksi, dan wajib di situ.
            'jumlah' => [
                Rule::requiredIf(fn (): bool => $aksi === TandaJadiOption::AKSI_KOREKSI),
                'nullable', 'numeric', 'min:1',
            ],

            // Menolak HARUS beralasan: tanpa itu Marketing cuma tahu ditolak
            // tanpa tahu apa yang salah, dan akan mengunggah bukti yang sama
            // lagi.
            'catatan' => [
                Rule::requiredIf(fn (): bool => $aksi === TandaJadiOption::AKSI_TOLAK),
                'nullable', 'string', 'max:2000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'aksi' => 'aksi verifikasi',
            'jumlah' => 'nominal koreksi',
            'catatan' => 'catatan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah.required' => 'Nominal koreksi wajib diisi.',
            'jumlah.min' => 'Nominal koreksi harus lebih dari 0.',
            'catatan.required' => 'Alasan penolakan wajib diisi, supaya Marketing tahu apa yang perlu diperbaiki.',
        ];
    }
}