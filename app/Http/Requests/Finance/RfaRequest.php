<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\Support\RfaOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RfaRequest extends FormRequest
{
    /** Batas wajar jumlah baris item dalam satu pengajuan. */
    public const MAKS_ITEM = 50;

    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; kepemilikan pengajuan dicek di controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_proyek' => ['required', 'string', 'max:255'],
            'alasan_pengajuan' => ['required', 'string', 'max:5000'],

            // Hanya kategori aktif. Kategori yang sudah dinonaktifkan tetap
            // terbaca di pengajuan lama, tapi tidak bisa dipakai lagi.
            'kategori_biaya' => [
                'required', 'string', 'max:100',
                Rule::exists('finance_kategori_biaya_rfa', 'nama')->where('status', RfaOption::AKTIF),
            ],

            'bank' => ['required', 'string', 'max:100'],
            'nama_rekening' => ['required', 'string', 'max:150'],

            // Nomor rekening disimpan sebagai teks, bukan angka, supaya nol
            // di depan tidak hilang.
            'nomor_rekening' => ['required', 'string', 'max:150'],

            // Bukti pendukung opsional (penawaran, foto barang, dsb.).
            'bukti' => ['nullable', ...LpjRequest::ATURAN_BUKTI],

            'items' => ['required', 'array', 'min:1', 'max:'.self::MAKS_ITEM],
            'items.*.nama_item' => ['required', 'string', 'max:150'],
            'items.*.merek_material' => ['nullable', 'string', 'max:100'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.tanggal_penggunaan' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_proyek' => 'nama proyek atau perihal',
            'alasan_pengajuan' => 'alasan pengajuan',
            'kategori_biaya' => 'kategori biaya',
            'bank' => 'bank',
            'nama_rekening' => 'nama rekening',
            'nomor_rekening' => 'nomor rekening',
            'items' => 'rincian item',
            'bukti' => 'file bukti',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_biaya.exists' => 'Kategori biaya ini tidak terdaftar atau sudah dinonaktifkan Finance.',
            'items.required' => 'Minimal satu baris item wajib diisi.',
            'items.min' => 'Minimal satu baris item wajib diisi.',
            'items.max' => 'Maksimal :max baris item dalam satu pengajuan.',
            'items.*.nama_item.required' => 'Nama item wajib diisi di setiap baris.',
            'items.*.harga_satuan.min' => 'Harga satuan harus lebih dari 0.',
            'items.*.qty.min' => 'Qty harus lebih dari 0.',
            'items.*.tanggal_penggunaan.required' => 'Tanggal penggunaan wajib diisi di setiap baris.',
        ];
    }
}