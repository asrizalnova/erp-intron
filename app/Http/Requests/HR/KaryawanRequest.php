<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Support\KaryawanOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi Data Karyawan, diturunkan dari KaryawanOption::skema().
 *
 * Aturannya dibangun dari skema yang sama dengan yang dipakai form, jadi
 * menambah satu field cukup disentuh di satu tempat. Field yang tidak wajib
 * tetap divalidasi tipe dan panjangnya.
 */
class KaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware permission pada route.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('karyawan')?->id;

        $aturan = [];

        foreach (KaryawanOption::skema() as $field) {
            $aturan[$field['key']] = $this->aturanField($field, $id);
        }

        return $aturan;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, mixed>
     */
    private function aturanField(array $field, ?int $id): array
    {
        $wajib = ($field['wajib'] ?? false) ? 'required' : 'nullable';

        return match ($field['key']) {
            // Nomor induk dipakai HR sebagai rujukan di dokumen fisik, jadi
            // tidak boleh ada dua karyawan dengan nomor sama.
            'nomor_induk' => [$wajib, 'string', 'max:50', Rule::unique('hr_data_karyawan', 'nomor_induk')->ignore($id)],

            // Email TIDAK dibuat unik: data lama punya karyawan tanpa email,
            // dan beberapa memakai email kantor bersama. Memaksa unik akan
            // menolak data yang sebenarnya benar.
            'email' => [$wajib, 'string', 'email', 'max:150'],

            'alamat_domisili' => [$wajib, 'string', 'max:2000'],

            default => match ($field['tipe']) {
                'date' => [$wajib, 'date'],
                'select' => $this->aturanSelect($field, $wajib),
                default => [$wajib, 'string', 'max:'.$this->batasPanjang($field['key'])],
            },
        };
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, mixed>
     */
    private function aturanSelect(array $field, string $wajib): array
    {
        // Select "bebas" boleh diisi nilai di luar daftar: daftar departemen,
        // agama, dan bank di portal lama memang tidak lengkap, dan HR harus
        // bisa mengisi yang belum terdaftar tanpa menunggu kodenya diubah.
        if ($field['bebas'] ?? false) {
            return [$wajib, 'string', 'max:'.$this->batasPanjang($field['key'])];
        }

        return [$wajib, Rule::in($field['opsi'] ?? [])];
    }

    /**
     * Batas panjang mengikuti lebar kolom di tabel, supaya penolakan terjadi
     * di validasi dengan pesan yang jelas, bukan di database dengan error
     * mentah.
     */
    private function batasPanjang(string $key): int
    {
        return match ($key) {
            'jabatan', 'departemen' => 255,
            'nama_depan', 'nama_belakang', 'nama_bank', 'nomor_rekening', 'nama_pemilik_rekening' => 150,
            'tempat_lahir', 'jadwal_kerja' => 100,
            default => 50,
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $label = [];

        foreach (KaryawanOption::skema() as $field) {
            $label[$field['key']] = mb_strtolower($field['label']);
        }

        return $label;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_induk.unique' => 'ID Karyawan ini sudah dipakai karyawan lain.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'email.email' => 'Format email tidak benar.',
        ];
    }

    /**
     * Ubah string kosong jadi null untuk kolom tanggal.
     *
     * Input tanggal yang dikosongkan mengirim string kosong, dan MySQL
     * menolaknya sebagai tanggal. Yang dimaksud pengguna jelas "belum ada
     * tanggalnya", jadi diterjemahkan jadi null di sini.
     */
    protected function prepareForValidation(): void
    {
        $bersih = [];

        foreach (KaryawanOption::kunciTanggal() as $key) {
            if ($this->input($key) === '') {
                $bersih[$key] = null;
            }
        }

        // Field berformat dmy diketik dd/mm/yyyy; ubah ke Y-m-d. Yang tidak cocok
        // dibiarkan supaya tetap ditolak aturan 'date'.
        foreach (KaryawanOption::skema() as $field) {
            $nilai = $this->input($field['key']);

            if (($field['format'] ?? null) === 'dmy' && is_string($nilai)
                && preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/', trim($nilai), $m)) {
                $bersih[$field['key']] = checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                    ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1])
                    : $nilai;
            }
        }

        if ($bersih !== []) {
            $this->merge($bersih);
        }
    }
}