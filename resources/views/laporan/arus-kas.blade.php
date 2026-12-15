<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Arus Kas</title>

    <style>
        @page { margin: 1cm 1.5cm 1.6cm 1.5cm; }

        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; }

        .kop img { height: 3.3cm; }
        .h1 { font-size: 13pt; font-weight: bold; text-decoration: underline; }
        .filter { font-size: 10pt; color: #333; }

        table.ringkas { width: 100%; border-collapse: collapse; margin: 10px 0 6px; }
        table.ringkas td { width: 25%; border: 1px solid #999; padding: 6px 8px; vertical-align: top; }
        table.ringkas .label { font-size: 8.5pt; color: #555; text-transform: uppercase; }
        table.ringkas .nilai { font-size: 12pt; font-weight: bold; }
        .masuk { color: #047857; }
        .keluar { color: #be123c; }

        .bagian { font-weight: bold; margin: 10px 0 4px; }

        table.data { width: 100%; border-collapse: collapse; font-size: 9pt; margin-top: 4px; }
        table.data th, table.data td { border: 1px solid #333; padding: 3px 5px; vertical-align: top; }
        table.data th { background: #e9edf2; text-align: center; }
        table.data td.no { width: 22px; text-align: center; }
        table.data td.angka { text-align: right; white-space: nowrap; }
        table.data tr.total td { font-weight: bold; background: #f4f6f8; }
        table.data tr.awal td { font-style: italic; background: #fafafa; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        .footer { position: fixed; bottom: -1cm; left: 0; right: 0; font-size: 8pt; color: #555; }
        .footer .kanan { float: right; }
    </style>
</head>
<body>

@php($rp = fn ($n) => number_format((float) $n, 0, ',', '.'))

<div class="footer">
    LPK INTRON GLOBAL ACADEMY - Laporan Arus Kas
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

{{-- Tabel lebar penuh: dompdf salah memusatkan blok biasa di kertas landscape. --}}
<table style="width: 100%; border-collapse: collapse;">
    <tr><td class="kop" style="text-align: center;"><img src="{{ $kop }}" alt="Intron Global Indonesia"></td></tr>
    <tr><td style="text-align: center; padding-top: 6px;"><span class="h1">LAPORAN ARUS KAS</span></td></tr>
    <tr><td style="text-align: center;"><span class="filter">{{ $keteranganFilter }}</span></td></tr>
</table>

<table class="ringkas">
    <tr>
        <td>
            <div class="label">{{ $ringkasan['ada_periode'] ? 'Saldo awal periode' : 'Saldo awal' }}</div>
            <div class="nilai">Rp {{ $rp($ringkasan['saldo_awal']) }}</div>
        </td>
        <td>
            <div class="label">Total masuk</div>
            <div class="nilai masuk">Rp {{ $rp($ringkasan['masuk']) }}</div>
        </td>
        <td>
            <div class="label">Total keluar</div>
            <div class="nilai keluar">Rp {{ $rp($ringkasan['keluar']) }}</div>
        </td>
        <td>
            <div class="label">{{ $ringkasan['ada_periode'] ? 'Saldo akhir periode' : 'Saldo saat ini' }}</div>
            <div class="nilai">Rp {{ $rp($ringkasan['ada_periode'] ? $ringkasan['saldo_akhir'] : $ringkasan['saldo']) }}</div>
        </td>
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Sumber</th>
            <th>Kategori</th>
            <th>Keterangan</th>
            <th>Pihak</th>
            <th>Masuk (Rp)</th>
            <th>Keluar (Rp)</th>
            <th>Saldo (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @if ($ringkasan['ada_periode'])
            <tr class="awal">
                <td colspan="8" style="text-align: right;">Saldo awal periode</td>
                <td class="angka">{{ $rp($ringkasan['saldo_awal']) }}</td>
            </tr>
        @endif
        @forelse ($data as $i => $t)
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td style="white-space: nowrap;">{{ $t['waktu']->locale('id')->translatedFormat('d M Y') }}</td>
                <td>{{ $t['sumber_label'] }}</td>
                <td>{{ $t['kategori'] }}</td>
                <td>{{ $t['keterangan'] }}@if (! empty($t['nomor_invoice'])) ({{ $t['nomor_invoice'] }})@endif</td>
                <td>{{ $t['pihak'] ?: '-' }}</td>
                <td class="angka">{{ $t['tipe'] === 'Masuk' ? $rp($t['jumlah']) : '' }}</td>
                <td class="angka">{{ $t['tipe'] === 'Keluar' ? $rp($t['jumlah']) : '' }}</td>
                <td class="angka">{{ $rp($t['saldo']) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align: center; font-style: italic;">Tidak ada transaksi sesuai filter.</td></tr>
        @endforelse
        <tr class="total">
            <td colspan="6" style="text-align: right;">TOTAL ({{ $data->count() }} transaksi)</td>
            <td class="angka">Rp {{ $rp($ringkasan['masuk']) }}</td>
            <td class="angka">Rp {{ $rp($ringkasan['keluar']) }}</td>
            <td class="angka">Rp {{ $rp($ringkasan['ada_periode'] ? $ringkasan['saldo_akhir'] : $ringkasan['saldo']) }}</td>
        </tr>
    </tbody>
</table>

@if ($perKategori->isNotEmpty())
    <div class="bagian">Ringkasan per Kategori</div>
    <table class="data" style="width: 60%;">
        <thead>
            <tr><th>No</th><th>Tipe</th><th>Kategori</th><th>Transaksi</th><th>Total (Rp)</th></tr>
        </thead>
        <tbody>
            @foreach ($perKategori as $i => $k)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="{{ $k['tipe'] === 'Masuk' ? 'masuk' : 'keluar' }}">{{ $k['tipe'] }}</td>
                    <td>{{ $k['kategori'] }}</td>
                    <td class="angka">{{ $k['n'] }}</td>
                    <td class="angka">{{ $rp($k['jumlah']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@include('laporan._validasi')

</body>
</html>
