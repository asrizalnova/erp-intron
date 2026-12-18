<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>RFA {{ $r->form_no }}</title>

    <style>
        @page { margin: 1cm 1.6cm 1.6cm 1.6cm; }

        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; }

        .kop { text-align: center; padding-bottom: 4px; }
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
        table.data tr.total td { font-weight: bold; background: #f4f6f8; }

        table.riwayat { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        table.riwayat td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; }
        table.riwayat td.k { width: 26%; background: #f7f7f7; }

        .footer { position: fixed; bottom: -1cm; left: 0; right: 0; font-size: 8pt; color: #555; }
        .footer .kanan { float: right; }
    </style>
</head>
<body>

<div class="footer">
    LPK INTRON GLOBAL ACADEMY - Detail RFA {{ $r->form_no }}
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

{{-- Tabel lebar penuh: dompdf kadang salah memusatkan blok biasa. --}}
<table style="width: 100%; border-collapse: collapse;">
    <tr><td class="kop"><img src="{{ $kop }}" alt="Intron Global Indonesia"></td></tr>
    <tr><td style="text-align: center; padding-top: 10px;"><span class="h1">REQUEST FOR APPLICATION (RFA)</span></td></tr>
    <tr><td style="text-align: center;">Nomor : {{ $r->form_no ?: '-' }}</td></tr>
</table>

<table class="info">
    <tr>
        <td class="k">Pemohon</td><td class="s">:</td><td>{{ $r->nama_pemohon }} ({{ $r->divisi ?: 'tanpa divisi' }})</td>
        <td class="k">Tanggal Diajukan</td><td class="s">:</td><td>{{ $r->created_at?->locale('id')->translatedFormat('d F Y') }}</td>
    </tr>
    <tr>
        <td class="k">Proyek</td><td class="s">:</td><td>{{ $r->nama_proyek }}</td>
        <td class="k">Kategori Biaya</td><td class="s">:</td><td>{{ $r->kategori_biaya }}</td>
    </tr>
    <tr>
        <td class="k">Rekening Tujuan</td><td class="s">:</td><td>{{ $r->bank }} · {{ $r->nomor_rekening }} a.n. {{ $r->nama_rekening }}</td>
        <td class="k">Status</td><td class="s">:</td><td><strong>{{ $r->status }}</strong></td>
    </tr>
    <tr>
        <td class="k">Alasan Pengajuan</td><td class="s">:</td><td colspan="4">{!! nl2br(e($r->alasan_pengajuan)) !!}</td>
    </tr>
</table>

<div class="bagian">Rincian Item</div>
<table class="data">
    <thead>
        <tr>
            <th>No</th><th>Item</th><th>Merek/Material</th><th>Harga Satuan (Rp)</th><th>Qty</th><th>Subtotal (Rp)</th><th>Tgl Penggunaan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($r->item as $i => $it)
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td>{{ $it->nama_item }}</td>
                <td>{{ $it->merek_material ?: '-' }}</td>
                <td class="angka">{{ number_format($it->harga_satuan, 0, ',', '.') }}</td>
                <td style="text-align: center;">{{ $it->qty }}</td>
                <td class="angka">{{ number_format($it->subtotal(), 0, ',', '.') }}</td>
                <td style="white-space: nowrap;">{{ $it->tanggal_penggunaan?->locale('id')->translatedFormat('d M Y') }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td colspan="5" style="text-align: right;">TOTAL BIAYA</td>
            <td class="angka">Rp {{ number_format($r->total(), 0, ',', '.') }}</td>
            <td></td>
        </tr>
    </tbody>
</table>

@if ($r->finance_diproses_oleh || $r->direktur_diproses_oleh || $r->tanggal_dicairkan)
    <div class="bagian">Riwayat Proses</div>
    <table class="riwayat">
        @if ($r->finance_diproses_oleh)
            <tr>
                <td class="k">Finance</td>
                <td>{{ $r->finance_diproses_oleh }}, {{ $r->tanggal_finance_diproses?->locale('id')->translatedFormat('d M Y') }}@if ($r->catatan_finance) — {{ $r->catatan_finance }}@endif</td>
            </tr>
        @endif
        @if ($r->direktur_diproses_oleh)
            <tr>
                <td class="k">Direktur</td>
                <td>{{ $r->direktur_diproses_oleh }}, {{ $r->tanggal_direktur_diproses?->locale('id')->translatedFormat('d M Y') }}@if ($r->catatan_direktur) — {{ $r->catatan_direktur }}@endif</td>
            </tr>
        @endif
        @if ($r->tanggal_dicairkan)
            <tr>
                <td class="k">Pencairan</td>
                <td>{{ $r->dicairkan_oleh }}, {{ $r->tanggal_dicairkan->locale('id')->translatedFormat('d M Y') }}@if ($r->catatan_pencairan) — {{ $r->catatan_pencairan }}@endif</td>
            </tr>
        @endif
    </table>
@endif

@include('laporan._validasi')

</body>
</html>
