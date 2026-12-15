<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\Support\RfaOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Koreksi nomor RFA dan kategori biaya oleh Finance.
 *
 * Tanpa gerbang status: nomor yang salah ketik atau kategori yang keliru
 * harus bisa dibetulkan kapan pun, termasuk setelah dana cair, karena
 * dua kolom itu dipakai pelaporan dan bukan bagian dari keputusan.
 */
class RfaKoreksiRequest extends FormRequest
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
        $id = $this->route('rfa')?->id;

        return [
            'form_no' => [
                'required', 'string', 'max:100',

                // Nomor RFA dipakai sebagai rujukan di dokumen fisik, jadi
                // tidak boleh ada dua pengajuan dengan nomor sama.
                Rule::unique('finance_rfa_pengajuan', 'form_no')->ignore($id),
            ],

            'kategori_biaya' => [
                'required', 'string', 'max:100',
                Rule::exists('finance_kategori_biaya_rfa', 'nama')->where('status', RfaOption::AKTIF),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'form_no' => 'nomor RFA',
            'kategori_biaya' => 'kategori biaya',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'form_no.unique' => 'Nomor RFA ini sudah dipakai pengajuan lain.',
            'kategori_biaya.exists' => 'Kategori biaya ini tidak terdaftar atau sudah dinonaktifkan.',
        ];
    }
}