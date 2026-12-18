<?php

declare(strict_types=1);

namespace App\Http\Requests\Marketing;

use App\Support\TandaJadiOption;
use Illuminate\Foundation\Http\FormRequest;

class TandaJadiRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; kelayakan siswa dicek di controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'numeric', 'min:1'],

            // Tanggal transfer tidak boleh di masa depan: yang dicatat adalah
            // uang yang sudah masuk, bukan rencana transfer.
            'tanggal_transfer' => ['required', 'date', 'before_or_equal:today'],

            'bukti' => [
                // Saat mengubah input, bukti lama dipertahankan kalau tidak diganti.
                $this->isMethod('post') ? 'required' : 'nullable',
                'file',
                'max:'.TandaJadiOption::MAKS_BUKTI_KB,

                // Dicek dua lapis: mimes membaca isi berkas, extensions
                // membaca namanya. Keduanya dipakai supaya berkas berbahaya
                // yang namanya disamarkan tidak lolos.
                'mimes:'.implode(',', TandaJadiOption::EKSTENSI_BUKTI),
                'extensions:'.implode(',', TandaJadiOption::EKSTENSI_BUKTI),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jumlah' => 'nominal transfer',
            'tanggal_transfer' => 'tanggal transfer',
            'bukti' => 'bukti transfer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah.min' => 'Nominal harus lebih dari 0.',
            'tanggal_transfer.before_or_equal' => 'Tanggal transfer tidak boleh di masa depan.',
            'bukti.required' => 'Bukti transfer wajib diunggah.',
            'bukti.uploaded' => 'Bukti gagal diunggah. Biasanya karena berkasnya terlalu besar; maksimal '.(TandaJadiOption::MAKS_BUKTI_KB / 1024).' MB.',
            'bukti.max' => 'Ukuran bukti maksimal '.(TandaJadiOption::MAKS_BUKTI_KB / 1024).' MB.',
            'bukti.mimes' => 'Bukti harus berupa foto (JPG, PNG, WebP) atau PDF.',
            'bukti.extensions' => 'Bukti harus berupa foto (JPG, PNG, WebP) atau PDF.',
        ];
    }
}