<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class SuratBiayaRequest extends FormRequest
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
        // Saat mengubah draft, siswanya tidak boleh dipindah: surat sudah
        // menempel ke satu orang dan nama di dalamnya sudah disnapshot.
        $membuat = $this->route('suratBiaya') === null;

        return [
            'lead_id' => $membuat
                ? ['required', 'integer', 'exists:marketing_leads,id']
                : ['nullable'],

            'tanggal_surat' => ['required', 'date'],

            // Batas bayar boleh kosong (surat tanpa tenggat), tapi kalau
            // diisi tidak boleh lebih awal dari tanggal suratnya.
            'batas_bayar' => ['nullable', 'date', 'after_or_equal:tanggal_surat'],

            'bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:50'],
            'nama_rekening' => ['nullable', 'string', 'max:150'],

            'penandatangan_nama' => ['nullable', 'string', 'max:150'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:100'],
            'tembusan' => ['nullable', 'string', 'max:255'],

            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lead_id' => 'siswa',
            'tanggal_surat' => 'tanggal surat',
            'batas_bayar' => 'batas pembayaran',
            'nomor_rekening' => 'nomor rekening',
            'nama_rekening' => 'nama pemilik rekening',
            'penandatangan_nama' => 'nama penandatangan',
            'penandatangan_jabatan' => 'jabatan penandatangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lead_id.required' => 'Pilih siswa yang akan dibuatkan surat.',
            'lead_id.exists' => 'Data siswa yang dipilih tidak ditemukan.',
            'batas_bayar.after_or_equal' => 'Batas pembayaran tidak boleh lebih awal dari tanggal surat.',
        ];
    }
}