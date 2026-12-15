<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master aset + data penyusutan
 * Asal data: sheet `MasterAset_GA` di Apps Script.
 */
class GaAset extends Model
{

    protected $table = 'ga_master_aset';

    protected $fillable = [
        'id',
        'nama_aset',
        'area_id',
        'status',
        'tanggal_perolehan',
        'harga_perolehan',
        'umur_ekonomis_bulan',
        'rfa_pengajuan_id',
    ];

    protected $casts = [
        'tanggal_perolehan' => 'date',
        'harga_perolehan' => 'decimal:2',
        'umur_ekonomis_bulan' => 'integer',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(GaArea::class, 'area_id');
    }

    public function rfa_pengajuan(): BelongsTo
    {
        return $this->belongsTo(RfaPengajuan::class, 'rfa_pengajuan_id');
    }

    public function pemeliharaan(): HasMany
    {
        return $this->hasMany(GaPemeliharaanFasilitas::class, 'aset_id');
    }

    public function ga_pemantauan_aset(): HasMany
    {
        return $this->hasMany(GaPemantauanAset::class, 'aset_id');
    }

    /**
     * Penyusutan garis lurus per bulan, tanpa nilai sisa.
     *
     * Bulan berjalan = bulan penuh sejak tanggal perolehan sampai $per (maks.
     * umur ekonomis). Nilai buku = harga perolehan - akumulasi penyusutan.
     *
     * @return array{per_bulan: float, bulan_berjalan: int, sisa_bulan: int, akumulasi: float, nilai_buku: float, persen: float, habis: bool}
     */
    public function penyusutan(?Carbon $per = null): array
    {
        $harga = (float) $this->harga_perolehan;
        $umur = max(1, (int) $this->umur_ekonomis_bulan);
        $perBulan = $harga / $umur;

        $berjalan = $this->tanggal_perolehan
            ? (int) min($umur, max(0, floor($this->tanggal_perolehan->copy()->startOfDay()->diffInMonths(($per ?? now())->copy()->startOfDay(), false))))
            : 0;

        $akumulasi = min($harga, round($perBulan * $berjalan, 2));

        return [
            'per_bulan' => round($perBulan, 2),
            'bulan_berjalan' => $berjalan,
            'sisa_bulan' => $umur - $berjalan,
            'akumulasi' => $akumulasi,
            'nilai_buku' => round($harga - $akumulasi, 2),
            'persen' => $harga > 0 ? round($akumulasi / $harga * 100, 1) : 0.0,
            'habis' => $berjalan >= $umur,
        ];
    }

    /**
     * Jadwal penyusutan per tahun kalender selama umur ekonomis.
     *
     * @return array<int, array{tahun: int, penyusutan: float, akumulasi: float, nilai_buku: float}>
     */
    public function jadwalTahunan(): array
    {
        if (! $this->tanggal_perolehan) {
            return [];
        }

        $harga = (float) $this->harga_perolehan;
        $umur = max(1, (int) $this->umur_ekonomis_bulan);
        $perBulan = $harga / $umur;
        $jadwal = [];
        $akumulasi = 0.0;

        // Bulan ke-1 penyusutan = bulan setelah perolehan.
        for ($i = 1; $i <= $umur; $i++) {
            $tahun = (int) $this->tanggal_perolehan->copy()->addMonthsNoOverflow($i)->year;
            $akumulasi += $perBulan;
            $jadwal[$tahun] = [
                'tahun' => $tahun,
                'penyusutan' => round(($jadwal[$tahun]['penyusutan'] ?? 0) + $perBulan, 2),
                'akumulasi' => round(min($harga, $akumulasi), 2),
                'nilai_buku' => round(max(0, $harga - $akumulasi), 2),
            ];
        }

        return array_values($jadwal);
    }
}
