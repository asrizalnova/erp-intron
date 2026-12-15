<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance\Concerns;

use App\Support\MarketingOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Filter bersama halaman review Finance (RFA & LPJ): pencarian, status,
 * divisi, dan tanggal diajukan (tanggal persis, atau bulan dan/atau tahun).
 * Dipakai sama persis oleh daftar di layar, ekspor PDF, dan ekspor Excel.
 */
trait FilterLaporanFinance
{
    /** @return array<string, string> */
    protected function filters(Request $request): array
    {
        return [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'divisi' => $request->string('divisi')->value(),
            'tanggal' => $request->date('tanggal')?->format('Y-m-d') ?? '',
            'bulan' => (string) $request->integer('bulan') ?: '',
            'tahun' => (string) $request->integer('tahun') ?: '',
        ];
    }

    /**
     * @param  Builder  $query  query model yang punya scope cari(), kolom status, divisi, created_at
     * @param  array<string, string>  $filters
     */
    protected function saring(Builder $query, array $filters): Builder
    {
        return $query
            ->cari($filters['cari'])
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['divisi'], fn ($q, $v) => $q->where('divisi', $v))
            ->when($filters['tanggal'], fn ($q, $v) => $q->whereDate('created_at', $v))
            ->when($filters['bulan'], fn ($q, $v) => $q->whereMonth('created_at', (int) $v))
            ->when($filters['tahun'], fn ($q, $v) => $q->whereYear('created_at', (int) $v));
    }

    /** @param  array<string, string>  $filters */
    protected function keteranganFilter(array $filters, string $semua): string
    {
        $bagian = [];

        if ($filters['tanggal']) {
            $bagian[] = 'Tanggal '.Carbon::parse($filters['tanggal'])->locale('id')->translatedFormat('d F Y');
        } elseif ($filters['bulan'] || $filters['tahun']) {
            $bulan = $filters['bulan'] ? MarketingOption::bulan()[(int) $filters['bulan'] - 1] ?? '' : '';
            $bagian[] = 'Periode '.trim($bulan.' '.($filters['tahun'] ?: ''));
        }

        if ($filters['status']) {
            $bagian[] = 'Status '.$filters['status'];
        }

        if ($filters['divisi']) {
            $bagian[] = 'Divisi '.$filters['divisi'];
        }

        if ($filters['cari']) {
            $bagian[] = 'Pencarian "'.$filters['cari'].'"';
        }

        return $bagian ? implode(' · ', $bagian) : $semua;
    }

    /** Opsi dropdown bulan & tahun untuk halaman. */
    protected function opsiTanggal(Builder $query): array
    {
        return [
            'bulan' => MarketingOption::bulan(),
            'tahun' => $query->selectRaw('DISTINCT YEAR(created_at) AS tahun')
                ->whereNotNull('created_at')->orderByDesc('tahun')->pluck('tahun'),
        ];
    }

    /** Kop surat sebagai data URI JPEG (dompdf memuatnya tanpa ekstensi GD). */
    protected function kopSurat(): string
    {
        return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/kop-surat-intron.jpg')));
    }
}
