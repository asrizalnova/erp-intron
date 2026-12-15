<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan LPJ</title>

    <style>
        @page { margin: 1cm 1.5cm 1.6cm 1.5cm; }

        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; }

        .kop img { height: 3.3cm; }
        .h1 { font-size: 13pt; font-weight: bold; text-decoration: underline; }
        .filter { font-size: 10pt; color: #333; }

        table.data { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #333; padding: 4px 6px; vertical-align: top; }
        table.data th { background: #e9edf2; text-align: center; }
        table.data td.no { width: 24px; text-align: center; }
        table.data td.angka { text-align: right; white-space: nowrap; }
        table.data tr.total td { font-weight: bold; background: #f4f6f8; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        .footer { position: fixed; bottom: -1cm; left: 0; right: 0; font-size: 8pt; color: #555; }
        .footer .kanan { float: right; }
    </style>
</head>
<body>

<div class="footer">
    LPK INTRON GLOBAL ACADEMY - Laporan LPJ
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

{{-- Tabel lebar penuh: dompdf salah memusatkan blok biasa di kertas landscape. --}}
<table style="width: 100%; border-collapse: collapse;">
    <tr><td class="kop" style="text-align: center;"><img src="{{ $kop }}" alt="Intron Global Indonesia"></td></tr>
    <tr><td style="text-align: center; padding-top: 6px;"><span class="h1">LAPORAN PERTANGGUNGJAWABAN (LPJ)</span></td></tr>
    <tr><td style="text-align: center;"><span class="filter">{{ $keteranganFilter }}</span></td></tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th>No</th>
            <th>Nomor RFA</th>
            <th>Proyek</th>
            <th>Pelapor</th>
            <th>Divisi</th>
            <th>Tgl Diajukan</th>
            <th>Status</th>
            <th>Dana Cair (Rp)</th>
            <th>Pengeluaran (Rp)</th>
            <th>Pengembalian (Rp)</th>
            <th>Selisih (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($baris as $i => $b)
            @php($l = $b['lpj'])
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td style="white-space: nowrap;">{{ $l->rfa?->form_no ?: '-' }}</td>
                <td>{{ $l->rfa?->nama_proyek ?: '-' }}</td>
                <td>{{ $l->nama_pelapor }}</td>
                <td>{{ $l->divisi }}</td>
                <td style="white-space: nowrap;">{{ $l->created_at?->locale('id')->translatedFormat('d M Y') }}</td>
                <td>{{ $l->status }}</td>
                <td class="angka">{{ number_format($b['cair'], 0, ',', '.') }}</td>
                <td class="angka">{{ number_format($b['keluar'], 0, ',', '.') }}</td>
                <td class="angka">{{ number_format($b['kembali'], 0, ',', '.') }}</td>
                <td class="angka">{{ number_format($b['selisih'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="11" style="text-align: center; font-style: italic;">Tidak ada laporan sesuai filter.</td></tr>
        @endforelse
        <tr class="total">
            <td colspan="7" style="text-align: right;">TOTAL ({{ $baris->count() }} laporan)</td>
            <td class="angka">Rp {{ number_format($total['cair'], 0, ',', '.') }}</td>
            <td class="angka">Rp {{ number_format($total['keluar'], 0, ',', '.') }}</td>
            <td class="angka">Rp {{ number_format($total['kembali'], 0, ',', '.') }}</td>
            <td class="angka">Rp {{ number_format($total['selisih'], 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

@include('laporan._validasi')

{{-- Lampiran bukti ditambahkan sebagai halaman terpisah oleh controller (FPDI). --}}

</body>
</html>
