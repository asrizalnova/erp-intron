<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\Support\LpjOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LpjRequest extends FormRequest
{
    /** Batas wajar jumlah baris realisasi dalam satu laporan. */
    public const MAKS_ITEM = 100;

    /** Aturan berkas bukti, dipakai juga saat unggah bukti per baris. */
    public const ATURAN_BUKTI = ['file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx'];

    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; kepemilikan dan kelayakan RFA
        // dicek di controller karena butuh membaca status RFA-nya.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Hanya wajib saat membuat laporan baru. Saat merevisi, RFA-nya
            // sudah menempel dan tidak boleh dipindah ke RFA lain.
            'rfa_pengajuan_id' => [
                $this->isMethod('post') ? 'required' : 'prohibited',
                'integer',
                Rule::exists('finance_rfa_pengajuan', 'id'),
            ],

            'items' => ['required', 'array', 'min:1', 'max:'.self::MAKS_ITEM],

            // id baris yang sudah ada, supaya bukti dan nomor invoice yang
            // menempel tidak hilang saat laporan direvisi. Kosong untuk
            // baris baru.
            'items.*.id' => ['nullable', 'integer'],

            'items.*.keterangan' => ['required', 'string', 'max:100'],
            'items.*.nominal' => ['required', 'numeric', 'min:1'],
            'items.*.tanggal_penggunaan' => ['nullable', 'date'],
            'items.*.jenis' => ['required', Rule::in(LpjOption::jenis())],

            // Opsional: tidak semua pengeluaran punya invoice, misalnya
            // parkir atau ongkos kirim kecil.
            'items.*.nomor_invoice' => ['nullable', 'string', 'max:50'],

            // Opsional: berkas baru mengganti bukti lama di baris yang sama.
            'items.*.bukti' => ['nullable', ...self::ATURAN_BUKTI],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rfa_pengajuan_id' => 'RFA yang dilaporkan',
            'items' => 'rincian penggunaan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rfa_pengajuan_id.required' => 'Pilih dulu RFA mana yang mau dilaporkan.',
            'rfa_pengajuan_id.prohibited' => 'RFA tidak bisa dipindah ke pengajuan lain. Batalkan laporan ini kalau RFA-nya salah.',
            'items.required' => 'Minimal satu baris penggunaan wajib diisi.',
            'items.min' => 'Minimal satu baris penggunaan wajib diisi.',
            'items.max' => 'Maksimal :max baris dalam satu laporan.',
            'items.*.keterangan.required' => 'Keterangan wajib diisi di setiap baris.',
            'items.*.keterangan.max' => 'Keterangan maksimal 100 karakter.',
            'items.*.nominal.min' => 'Nominal harus lebih dari 0.',
            'items.*.jenis.required' => 'Pilih Pengeluaran atau Pengembalian di setiap baris.',
            'items.*.bukti.max' => 'Ukuran berkas maksimal 5 MB.',
            'items.*.bukti.mimes' => 'Jenis berkas tidak didukung. Pakai PDF, gambar, Word, atau Excel.',
        ];
    }
}