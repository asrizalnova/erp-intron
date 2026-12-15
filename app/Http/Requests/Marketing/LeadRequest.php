<?php

declare(strict_types=1);

namespace App\Http\Requests\Marketing;

use App\Support\MarketingOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeadRequest extends FormRequest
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
        $isCreate = $this->isMethod('post');

        return [
            'nama_calon' => ['required', 'string', 'max:150'],

            // Nomor HP divalidasi sebagai string, jangan pernah numeric:
            // di portal lama nomor seperti 081200000101 sempat tersimpan
            // sebagai angka dan nol di depannya hilang.
            'kontak' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+().\- ]+$/'],

            'sumber' => ['required', 'string', 'max:100', Rule::exists('marketing_sumber_leads', 'nama')->where('status', 'Aktif')],

            // Skema pembayaran wajib sejak awal, karena skema inilah yang
            // menentukan tahapan tagihan Finance begitu siswa lulus psikotes.
            'skema_pembayaran' => ['required', Rule::in(MarketingOption::skemaPembayaran())],

            'status' => [$isCreate ? 'prohibited' : 'required', Rule::in(MarketingOption::status())],
            'program' => ['nullable', Rule::in(MarketingOption::program())],
            'pendidikan_terakhir' => ['nullable', Rule::in(MarketingOption::pendidikan())],
            'jenis_kelamin' => ['nullable', Rule::in(MarketingOption::jenisKelamin())],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kota_kabupaten' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'biaya_pelatihan' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],

            // Batch diisi bebas (nomor, bulan, tahun), lalu disatukan di validated().
            // Form calon siswa baru otomatis terisi batch berjalan dari Superadmin.
            'batch_nomor' => [
                'nullable', 'integer',
                'min:'.MarketingOption::BATCH_NOMOR_MIN,
                'max:'.MarketingOption::BATCH_NOMOR_MAKS,
            ],
            'batch_bulan' => ['nullable', Rule::in(MarketingOption::bulan())],
            'batch_tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $terisi = array_filter(
                [$this->input('batch_nomor'), $this->input('batch_bulan'), $this->input('batch_tahun')],
                static fn ($v): bool => filled($v),
            );

            if ($terisi !== [] && count($terisi) < 3) {
                $validator->errors()->add('batch_nomor', 'Nomor, bulan, dan tahun batch harus diisi semua atau dikosongkan semua.');
            }
        });
    }

    /**
     * Gabungkan tiga field batch jadi satu kolom, dan buang field mentahnya.
     *
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): array
    {
        $data = parent::validated();

        $data['batch'] = MarketingOption::susunBatch(
            filled($data['batch_nomor'] ?? null) ? (int) $data['batch_nomor'] : null,
            $data['batch_bulan'] ?? null,
            filled($data['batch_tahun'] ?? null) ? (int) $data['batch_tahun'] : null,
        );

        unset($data['batch_nomor'], $data['batch_bulan'], $data['batch_tahun']);

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_calon' => 'nama calon siswa',
            'kontak' => 'nomor kontak',
            'sumber' => 'sumber',
            'skema_pembayaran' => 'skema pembayaran',
            'status' => 'status',
            'program' => 'program',
            'pendidikan_terakhir' => 'pendidikan terakhir',
            'jenis_kelamin' => 'jenis kelamin',
            'kota_kabupaten' => 'kota / kabupaten',
            'biaya_pelatihan' => 'biaya pelatihan',
            'batch_nomor' => 'nomor batch',
            'batch_bulan' => 'bulan batch',
            'batch_tahun' => 'tahun batch',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kontak.regex' => 'Nomor kontak hanya boleh berisi angka, spasi, dan tanda + ( ) - .',
            'sumber.exists' => 'Sumber ini tidak terdaftar atau sedang nonaktif.',
            'status.prohibited' => 'Status calon siswa baru selalu dimulai dari "Dihubungi".',
        ];
    }
}
