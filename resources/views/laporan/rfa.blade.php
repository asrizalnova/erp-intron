<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan RFA</title>

    <style>
        @page { margin: 1cm 1.5cm 1.6cm 1.5cm; }

        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; }

        .kop { text-align: center; padding-bottom: 4px; margin-bottom: 12px; }
        .kop img { height: 3.3cm; }

        .judul { text-align: center; margin-bottom: 10px; }
        .h1 { font-size: 13pt; font-weight: bold; text-decoration: underline; }
        .judul .filter { font-size: 10pt; color: #333; }

        table.data { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        table.data th, table.data td { border: 1px solid #333; padding: 4px 6px; vertical-align: top; }
        table.data th { background: #e9edf2; text-align: center; }
        table.data td.no { width: 26px; text-align: center; }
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
    LPK INTRON GLOBAL ACADEMY - Laporan RFA
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

{{-- Tabel lebar penuh: dompdf salah memusatkan blok biasa di kertas landscape. --}}
<table style="width: 100%; border-collapse: collapse;">
    <tr><td class="kop"><img src="{{ $kop }}" alt="Intron Global Indonesia"></td></tr>
    <tr><td style="text-align: center;"><span class="h1">LAPORAN REQUEST FOR APPLICATION (RFA)</span></td></tr>
    <tr><td class="judul"><span class="filter">{{ $keteranganFilter }}</span></td></tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th>No</th>
            <th>Nomor RFA</th>
            <th>Tgl Diajukan</th>
            <th>Pemohon</th>
            <th>Divisi</th>
            <th>Proyek</th>
            <th>Kategori</th>
            <th>Status</th>
            <th>Total (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($data as $i => $r)
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td style="white-space: nowrap;">{{ $r->form_no ?: '-' }}</td>
                <td style="white-space: nowrap;">{{ $r->created_at?->locale('id')->translatedFormat('d M Y') }}</td>
                <td>{{ $r->nama_pemohon }}</td>
                <td>{{ $r->divisi }}</td>
                <td>{{ $r->nama_proyek }}</td>
                <td>{{ $r->kategori_biaya }}</td>
                <td>{{ $r->status }}</td>
                <td class="angka">{{ number_format($r->total(), 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align: center; font-style: italic;">Tidak ada pengajuan sesuai filter.</td></tr>
        @endforelse
        <tr class="total">
            <td colspan="8" style="text-align: right;">TOTAL BIAYA ({{ $data->count() }} pengajuan)</td>
            <td class="angka">Rp {{ number_format($total, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

@include('laporan._validasi')

{{-- Lampiran bukti ditambahkan sebagai halaman terpisah oleh controller (FPDI). --}}

</body>
</html>
