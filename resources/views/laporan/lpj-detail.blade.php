<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>LPJ {{ $l->rfa?->form_no }}</title>

    <style>
        @page { margin: 1cm 1.6cm 1.6cm 1.6cm; }

        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; }

        .kop img { width: 100%; max-height: 3.2cm; }
        .h1 { font-size: 13pt; font-weight: bold; text-decoration: underline; }

        /* Lebar kolom tetap: dengan lebar otomatis, judul proyek yang panjang membuat
           tabel melebar dan dompdf memecah tiap baris ke halaman baru. */
        table.info { width: 100%; border-collapse: collapse; margin: 10px 0 12px; table-layout: fixed; }
        table.info td { padding: 2px 0; vertical-align: top; word-wrap: break-word; }
        table.info td.k { width: 17%; color: #333; }
        table.info td.s { width: 2%; }

        .bagian { font-weight: bold; margin: 10px 0 4px; }

        table.data { width: 100%; border-collapse: collapse; font-size: 10pt; }
        table.data th, table.data td { border: 1px solid #333; padding: 4px 6px; vertical-align: top; }
        table.data th { background: #e9edf2; text-align: center; }
        table.data td.no { width: 24px; text-align: center; }
        table.data td.angka { text-align: right; white-space: nowrap; }

        table.ringkas { width: 55%; border-collapse: collapse; margin-top: 8px; margin-left: 45%; font-size: 10pt; }
        table.ringkas td { border: 1px solid #333; padding: 4px 6px; }
        table.ringkas td.angka { text-align: right; white-space: nowrap; }
        table.ringkas tr.selisih td { font-weight: bold; background: #f4f6f8; }

        table.riwayat { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        table.riwayat td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; }
        table.riwayat td.k { width: 26%; background: #f7f7f7; }

        .footer { position: fixed; bottom: -1cm; left: 0; right: 0; font-size: 8pt; color: #555; }
        .footer .kanan { float: right; }
    </style>
</head>
<body>

<div class="footer">
    LPK INTRON GLOBAL ACADEMY - Detail LPJ {{ $l->rfa?->form_no }}
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

<table style="width: 100%; border-collapse: collapse;">
    <tr><td class="kop" style="text-align: center;"><img src="{{ $kop }}" alt="Intron Global Indonesia"></td></tr>
    <tr><td style="text-align: center; padding-top: 8px;"><span class="h1">LAPORAN PERTANGGUNGJAWABAN (LPJ)</span></td></tr>
    <tr><td style="text-align: center;">Nomor RFA : {{ $l->rfa?->form_no ?: '-' }}</td></tr>
</table>

<table class="info">
    <tr>
        <td class="k">Pelapor</td><td class="s">:</td><td>{{ $l->nama_pelapor }} ({{ $l->divisi ?: 'tanpa divisi' }})</td>
        <td class="k">Tanggal Diajukan</td><td class="s">:</td><td>{{ $l->created_at?->locale('id')->translatedFormat('d F Y') }}</td>
    </tr>
    <tr>
        <td class="k">Proyek</td><td class="s">:</td><td>{{ $l->rfa?->nama_proyek ?: '-' }}</td>
        <td class="k">Kategori Biaya</td><td class="s">:</td><td>{{ $l->rfa?->kategori_biaya ?: '-' }}</td>
    </tr>
    <tr>
        <td class="k">Dana Dicairkan</td><td class="s">:</td><td>{{ $l->rfa?->tanggal_dicairkan?->locale('id')->translatedFormat('d F Y') ?: '-' }}</td>
        <td class="k">Status</td><td class="s">:</td><td><strong>{{ $l->status }}</strong></td>
    </tr>
</table>

<div class="bagian">Rincian Penggunaan Dana</div>
<table class="data">
    <thead>
        <tr>
            <th>No</th><th>Jenis</th><th>Keterangan</th><th>Tgl Penggunaan</th><th>No Invoice</th><th>Bukti</th><th>Nominal (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($l->item as $i => $it)
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td>{{ $it->jenis }}</td>
                <td>{{ $it->keterangan }}</td>
                <td style="white-space: nowrap;">{{ $it->tanggal_penggunaan?->locale('id')->translatedFormat('d M Y') }}</td>
                <td>{{ $it->nomor_invoice ?: '-' }}</td>
                <td>{{ $it->punyaBukti() ? 'Lampiran' : '-' }}</td>
                <td class="angka">{{ number_format((float) $it->nominal, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align: center; font-style: italic;">Belum ada baris LPJ.</td></tr>
        @endforelse
    </tbody>
</table>

<table class="ringkas">
    <tr><td>Dana Cair (total RFA)</td><td class="angka">Rp {{ number_format($ringkas['cair'], 0, ',', '.') }}</td></tr>
    <tr><td>Total Pengeluaran</td><td class="angka">Rp {{ number_format($ringkas['keluar'], 0, ',', '.') }}</td></tr>
    <tr><td>Total Pengembalian</td><td class="angka">Rp {{ number_format($ringkas['kembali'], 0, ',', '.') }}</td></tr>
    <tr class="selisih"><td>Selisih</td><td class="angka">Rp {{ number_format($ringkas['selisih'], 0, ',', '.') }}</td></tr>
</table>

@if ($l->finance_diproses_oleh)
    <div class="bagian">Riwayat Proses</div>
    <table class="riwayat">
        <tr>
            <td class="k">Finance</td>
            <td>{{ $l->finance_diproses_oleh }}, {{ $l->tanggal_finance_diproses?->locale('id')->translatedFormat('d M Y') }}@if ($l->catatan_finance) — {{ $l->catatan_finance }}@endif</td>
        </tr>
    </table>
@endif

@include('laporan._validasi')

</body>
</html>
