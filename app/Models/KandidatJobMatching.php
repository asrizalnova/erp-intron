<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data kandidat job matching dari interview sampai tiba di Jepang
 * Asal data: sheet `Kandidat_JobMatching` di Apps Script.
 */
class KandidatJobMatching extends Model
{

    protected $table = 'jobmatching_kandidat';

    protected $fillable = [
        'id',
        'nama_kandidat',
        'jenis_kelamin',
        'tanggal_lahir',
        'nomor_paspor',
        'tanggal_terbit_paspor',
        'tanggal_expired_paspor',
        'no_telepon',
        'job',
        'penempatan',
        'asal_lpk',
        'nama_perusahaan',
        'nama_tsk',
        'status_kandidat',
        'email_perusahaan',
        'web_perusahaan',
        'tanggal_interview',
        'tanggal_mcu',
        'tanggal_hasil_mcu',
        'kontrak_turun',
        'kontrak_terkumpul',
        'kontrak_kirim_ke_tsk',
        'tanggal_pendaftaran_coe',
        'status_coe',
        'tanggal_terbit_coe',
        'tanggal_diterima_coe',
        'tanggal_expired_coe',
        'tanggal_pendaftaran_e_ktln',
        'status_e_ktln',
        'tanggal_terima_e_ktln',
        'status_bpjs_pmi',
        'tanggal_terkumpul_dokumen_visa',
        'tanggal_daftar_visa',
        'tanggal_terbit_visa',
        'tanggal_diterima_visa',
        'tanggal_pengiriman_dokumen_visa',
        'tanggal_pembelian_tiket',
        'status_tiket',
        'tanggal_berangkat_ke_bandara',
        'status_penerbangan',
        'tanggal_masuk_jepang',
        'status_siswa_di_jepang',
        'biaya_awal',
        'cashback_mitra',
        'keterangan',
        'madoguchi',
        'kick_back',
        'nama_pic_lpk',
        'dibuat_oleh',
        'diperbarui_oleh',
        'siswa_id',
        'alasan_beda_data_diri',
    ];

    protected $casts = [
        'tanggal_lahir' => 'datetime',
        'tanggal_terbit_paspor' => 'datetime',
        'tanggal_expired_paspor' => 'datetime',
        'tanggal_interview' => 'datetime',
        'tanggal_mcu' => 'datetime',
        'tanggal_hasil_mcu' => 'datetime',
        'tanggal_pendaftaran_coe' => 'datetime',
        'tanggal_terbit_coe' => 'datetime',
        'tanggal_diterima_coe' => 'datetime',
        'tanggal_expired_coe' => 'datetime',
        'tanggal_pendaftaran_e_ktln' => 'datetime',
        'tanggal_terima_e_ktln' => 'datetime',
        'tanggal_terkumpul_dokumen_visa' => 'datetime',
        'tanggal_daftar_visa' => 'datetime',
        'tanggal_terbit_visa' => 'datetime',
        'tanggal_diterima_visa' => 'datetime',
        'tanggal_pengiriman_dokumen_visa' => 'datetime',
        'tanggal_pembelian_tiket' => 'datetime',
        'tanggal_berangkat_ke_bandara' => 'datetime',
        'tanggal_masuk_jepang' => 'datetime',
        'biaya_awal' => 'decimal:2',
        'cashback_mitra' => 'decimal:2',
        'kick_back' => 'decimal:2',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function lpk_reward_events(): HasMany
    {
        return $this->hasMany(LpkRewardEvents::class, 'kandidat_id');
    }

    public function pembayaran_job_matching(): HasMany
    {
        return $this->hasMany(PembayaranJobMatching::class, 'kandidat_id');
    }
}
