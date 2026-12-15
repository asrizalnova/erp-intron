<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\TodoOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * To Do harian staf.
 *
 * Dipakai semua divisi.
 * Kolom divisi, username, dan nama_staf disimpan
 * sebagai snapshot historis.
 */
class TodoHarian extends Model
{
    protected $table = 'system_todo_harian';

    // ID menggunakan AUTO_INCREMENT MySQL.
    protected $primaryKey = 'id';

    protected $keyType = 'int';

    public $incrementing = true;

    protected $fillable = [
        'divisi',
        'username',
        'nama_staf',
        'judul_tugas',
        'status',
        'tanggal_dibuat',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dibuat' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function selesai(): bool
    {
        return $this->status === TodoOption::FINISH;
    }

    public function hariBerjalan(): int
    {
        return (int) (
            $this->tanggal_dibuat?->startOfDay()
                ->diffInDays(now()->startOfDay()) ?? 0
        );
    }

    public function scopeMilik(Builder $query, string $username): Builder
    {
        return $query->where('username', $username);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', '!=', TodoOption::FINISH);
    }

    public function scopeBulan(
        Builder $query,
        int $bulan,
        int $tahun
    ): Builder {
        return $query->where(function (Builder $q) use ($bulan, $tahun): void {
            $q->where(fn (Builder $x) => $x
                ->whereMonth('tanggal_dibuat', $bulan)
                ->whereYear('tanggal_dibuat', $tahun))
                ->orWhere(fn (Builder $x) => $x
                    ->whereMonth('tanggal_selesai', $bulan)
                    ->whereYear('tanggal_selesai', $tahun));
        });
    }

    public function scopeTanggal(
        Builder $query,
        string $tanggal
    ): Builder {
        return $query->where(function (Builder $q) use ($tanggal): void {
            $q->whereDate('tanggal_dibuat', $tanggal)
                ->orWhereDate('tanggal_selesai', $tanggal);
        });
    }
}
