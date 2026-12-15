<?php

declare(strict_types=1);

namespace App\Http\Requests\Administrasi;

use App\Support\KelengkapanOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KelengkapanRequest extends FormRequest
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
        $rules = [
            // Admin boleh membetulkan ejaan nama siswa; disimpan ke data calon siswa.
            'nama_calon' => ['required', 'string', 'max:150'],
            // Penitipan ijazah
            'titip_ijazah' => ['nullable', Rule::in([KelengkapanOption::TITIP_YA, KelengkapanOption::TITIP_TIDAK])],
            'ambil_ijazah' => ['nullable', 'date'],

            // Nomor dokumen. Disimpan sebagai teks, tidak pernah numeric:
            // NIK 16 digit melebihi batas integer, dan nomor KK bisa
            // berawalan nol yang akan hilang kalau diperlakukan angka.
            'nomor_ktp' => ['nullable', 'string', 'max:50'],
            'nomor_kk' => ['nullable', 'string', 'max:50'],
            'nomor_paspor' => ['nullable', 'string', 'max:50'],
            'tanggal_terbit_paspor' => ['nullable', 'date'],
            'tanggal_expired_paspor' => ['nullable', 'date', 'after:tanggal_terbit_paspor'],

            // Biodata
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'alamat' => ['nullable', 'string', 'max:5000'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'jenis_sekolah_akhir' => ['nullable', Rule::in(KelengkapanOption::jenisSekolah())],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],
            'no_kontak_ortu_1' => ['nullable', 'string', 'max:50'],
            'no_kontak_ortu_2' => ['nullable', 'string', 'max:50'],
            'status_perkawinan' => ['nullable', Rule::in(KelengkapanOption::statusPerkawinan())],
            'golongan_darah' => ['nullable', Rule::in(KelengkapanOption::golonganDarah())],
            'tinggi_badan' => ['nullable', 'numeric', 'min:50', 'max:250'],
            'berat_badan' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ];

        // Tiap dokumen menyimpan TANGGAL diterima. Kosong berarti belum.
        foreach (array_keys(KelengkapanOption::DOKUMEN) as $item) {
            $rules['terima_'.$item] = ['nullable', 'date', 'before_or_equal:today'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Tanggal ambil ijazah hanya masuk akal kalau ijazahnya memang
            // pernah dititipkan dan sudah diterima.
            if (filled($this->input('ambil_ijazah')) && blank($this->input('terima_ijazah'))) {
                $validator->errors()->add(
                    'ambil_ijazah',
                    'Ijazah belum tercatat diterima, jadi tanggal pengambilannya tidak bisa diisi.',
                );
            }

            if ($this->input('titip_ijazah') === KelengkapanOption::TITIP_TIDAK
                && filled($this->input('terima_ijazah'))) {
                $validator->errors()->add(
                    'titip_ijazah',
                    'Ijazah tercatat sudah diterima, jadi penitipannya tidak bisa diisi "Tidak". Kosongkan dulu tanggal terima ijazahnya.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nomor_ktp' => 'nomor KTP',
            'nomor_kk' => 'nomor KK',
            'nomor_paspor' => 'nomor paspor',
            'tanggal_lahir' => 'tanggal lahir',
            'tinggi_badan' => 'tinggi badan',
            'berat_badan' => 'berat badan',
            'no_kontak_ortu_1' => 'kontak orang tua 1',
            'no_kontak_ortu_2' => 'kontak orang tua 2',
            'titip_ijazah' => 'penitipan ijazah',
            'ambil_ijazah' => 'tanggal ijazah diambil',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_calon.required' => __('Nama siswa wajib diisi.'),
            'tanggal_expired_paspor.after' => 'Masa berlaku paspor harus setelah tanggal terbitnya.',
            'tanggal_lahir.before' => 'Tanggal lahir tidak boleh hari ini atau di masa depan.',
        ];
    }
}