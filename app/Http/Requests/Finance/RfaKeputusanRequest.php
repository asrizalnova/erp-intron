<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Catatan pada satu keputusan RFA.
 *
 * Panjang maksimalnya mengikuti kolom yang akan diisi, dan ditentukan oleh
 * route-nya. Kolom catatan Finance dan catatan pencairan cuma varchar(100),
 * sedangkan catatan Direktur bertipe text.
 *
 * Wajib atau tidaknya ditentukan aksinya: menolak HARUS beralasan, karena
 * tanpa itu pemohon tidak tahu apa yang salah dan akan mengajukan hal yang
 * sama lagi. Menyetujui boleh tanpa catatan.
 */
class RfaKeputusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; gerbang status dicek di controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan' => [
                $this->wajibBeralasan() ? 'required' : 'nullable',
                'string',
                'max:'.$this->batasPanjang(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['catatan' => $this->wajibBeralasan() ? 'alasan penolakan' : 'catatan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Alasan penolakan wajib diisi, supaya pemohon tahu apa yang perlu diperbaiki.',
            'catatan.max' => 'Catatan maksimal :max karakter.',
        ];
    }

    private function wajibBeralasan(): bool
    {
        return $this->routeIs('*.tolak');
    }

    /**
     * Catatan Direktur bertipe text, dua catatan lainnya varchar(100).
     */
    private function batasPanjang(): int
    {
        return $this->routeIs('rfa.direktur.*') ? 2000 : 100;
    }
}