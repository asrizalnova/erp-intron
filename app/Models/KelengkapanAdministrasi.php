<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\KelengkapanOption;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kelengkapan dokumen dan biodata siswa. Satu baris per calon siswa.
 *
 * Asal data: sheet `Kelengkapan_Administrasi` di portal Apps Script.
 *
 * Primary key-nya adalah lead_id, bukan id tersendiri, karena satu calon
 * siswa hanya punya satu berkas kelengkapan.
 */
class KelengkapanAdministrasi extends Model
{
    use HasUuids;

    protected $table = 'administrasi_kelengkapan_administrasi';

    protected $primaryKey = 'lead_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'lead_id',
        'nama_calon',
        'kontak',
        'terima_ktp',
        'terima_kk',
        'terima_akte_lahir',
        'terima_ijazah',
        'terima_pas_foto',
        'terima_skck',
        'terima_paspor',
        'nomor_ktp',
        'nomor_kk',
        'nomor_paspor',
        'tanggal_terbit_paspor',
        'tanggal_expired_paspor',
        'catatan',
        'pic',
        'alamat',
        'jenis_sekolah_akhir',
        'jurusan',
        'tempat_lahir',
        'tanggal_lahir',
        'desa',
        'kecamatan',
        'nama_ayah',
        'nama_ibu',
        'no_kontak_ortu_1',
        'no_kontak_ortu_2',
        'status_perkawinan',
        'golongan_darah',
        'tinggi_badan',
        'berat_badan',
        'titip_ijazah',
        'ambil_ijazah',
        'berkas',
    ];

    protected function casts(): array
    {
        return [
            'terima_ktp' => 'date',
            'terima_kk' => 'date',
            'terima_akte_lahir' => 'date',
            'terima_ijazah' => 'date',
            'terima_pas_foto' => 'date',
            'terima_skck' => 'date',
            'terima_paspor' => 'date',
            'ambil_ijazah' => 'date',
            'berkas' => 'array',
            'tanggal_lahir' => 'date',
            'tanggal_terbit_paspor' => 'date',
            'tanggal_expired_paspor' => 'date',
            'tinggi_badan' => 'decimal:2',
            'berat_badan' => 'decimal:2',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /**
     * Tanggal terima tiap dokumen, dengan kunci nama dokumen.
     *
     * @return array<string, mixed>
     */
    public function terima(): array
    {
        $out = [];

        foreach (array_keys(KelengkapanOption::DOKUMEN) as $item) {
            $out[$item] = $this->{'terima_'.$item};
        }

        return $out;
    }

    /**
     * @return array{titip: string, wajib: array<int, string>, jumlah: int, total: int, lengkap: bool}
     */
    public function statusKelengkapan(): array
    {
        return KelengkapanOption::status($this->terima(), $this->titip_ijazah);
    }

    /**
     * Usia dalam tahun penuh.
     *
     * Sengaja dihitung ulang tiap kali dibaca, tidak disimpan sebagai kolom,
     * supaya tidak pernah basi. Ini mengikuti catatan di Administrasi.gs.
     */
    public function usia(): ?int
    {
        return $this->tanggal_lahir?->age;
    }
}