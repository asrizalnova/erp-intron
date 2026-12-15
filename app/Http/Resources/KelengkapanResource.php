<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Lead;
use App\Support\KelengkapanOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Satu baris di halaman Kelengkapan Data Siswa.
 *
 * Yang dibungkus adalah Lead, bukan baris kelengkapan, karena siswa yang
 * belum pernah didata pun harus tetap muncul di daftar.
 *
 * @mixin Lead
 */
class KelengkapanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $k = $this->kelengkapan;

        $terima = [];
        $tanggalTerima = [];

        foreach (array_keys(KelengkapanOption::DOKUMEN) as $item) {
            $tanggal = $k?->{'terima_'.$item};
            $terima[$item] = filled($tanggal);
            $tanggalTerima['terima_'.$item] = $tanggal?->format('Y-m-d');
        }

        $status = KelengkapanOption::status(
            $k ? $k->terima() : array_fill_keys(array_keys(KelengkapanOption::DOKUMEN), null),
            $k?->titip_ijazah,
        );

        return [
            'lead_id' => $this->id,
            'nama_calon' => $this->nama_calon,
            'kontak' => $this->kontak,
            'batch' => $this->batch,
            'kota_kabupaten' => $this->kota_kabupaten,
            'sudah_didata' => $k !== null,

            // Berkas scan/foto per dokumen: kunci dokumen => info + url untuk dibuka.
            'berkas' => collect($k?->berkas ?? [])
                ->only(array_keys(KelengkapanOption::DOKUMEN))
                ->map(fn (array $b, string $kunci): array => [
                    'nama' => $b['nama'] ?? $kunci,
                    'ukuran' => (int) ($b['ukuran'] ?? 0),
                    'diunggah' => isset($b['diunggah']) ? \Illuminate\Support\Carbon::parse($b['diunggah'])->format('d/m/Y H:i') : null,
                    'oleh' => $b['oleh'] ?? null,
                    'url' => "/administrasi/kelengkapan/{$this->id}/berkas/{$kunci}",
                ])
                ->all() ?: (object) [],

            'kelengkapan' => [
                'terima' => $terima,
                'titip' => $status['titip'],
                'wajib' => $status['wajib'],
                'jumlah' => $status['jumlah'],
                'total' => $status['total'],
                'lengkap' => $status['lengkap'],
            ],

            // Nilai mentah untuk mengisi ulang form.
            'form' => $k ? array_merge($tanggalTerima, [
                'titip_ijazah' => $k->titip_ijazah,
                'ambil_ijazah' => $k->ambil_ijazah?->format('Y-m-d'),
                'nomor_ktp' => $k->nomor_ktp,
                'nomor_kk' => $k->nomor_kk,
                'nomor_paspor' => $k->nomor_paspor,
                'tanggal_terbit_paspor' => $k->tanggal_terbit_paspor?->format('Y-m-d'),
                'tanggal_expired_paspor' => $k->tanggal_expired_paspor?->format('Y-m-d'),
                'tempat_lahir' => $k->tempat_lahir,
                'tanggal_lahir' => $k->tanggal_lahir?->format('Y-m-d'),
                'alamat' => $k->alamat,
                'desa' => $k->desa,
                'kecamatan' => $k->kecamatan,
                'jenis_sekolah_akhir' => $k->jenis_sekolah_akhir,
                'jurusan' => $k->jurusan,
                'nama_ayah' => $k->nama_ayah,
                'nama_ibu' => $k->nama_ibu,
                'no_kontak_ortu_1' => $k->no_kontak_ortu_1,
                'no_kontak_ortu_2' => $k->no_kontak_ortu_2,
                'status_perkawinan' => $k->status_perkawinan,
                'golongan_darah' => $k->golongan_darah,
                'tinggi_badan' => $k->tinggi_badan,
                'berat_badan' => $k->berat_badan,
                'catatan' => $k->catatan,
            ]) : array_merge($tanggalTerima, ['titip_ijazah' => '']),

            // Usia dihitung ulang tiap permintaan, tidak pernah disimpan.
            'usia' => $k?->usia(),
            'pic' => $k?->pic,
        ];
    }
}