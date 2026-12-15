<?php

declare(strict_types=1);

namespace App\Http\Requests\GA;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GaBarangInventarisRequest extends FormRequest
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
        $id = $this->route('ga_barang_inventaris')?->getKey();

        return [
            'nama_barang' => ['required', 'string', 'max:150'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'stok_saat_ini' => ['nullable', 'numeric', 'min:0'],
            'stok_minimum' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_barang' => 'nama barang',
            'satuan' => 'satuan',
            'stok_saat_ini' => 'stok saat ini',
            'stok_minimum' => 'stok minimum',
        ];
    }
}
