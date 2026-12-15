<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Biaya {{ $surat->nomor_surat }} - {{ $surat->nama_calon }}</title>

    <style>
        @page { margin: 2cm 2cm 2cm 2.5cm; }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.6;
            color: #111;
            margin: 0;
        }

        .kop { margin: 0 0 18px; text-align: center; }
        .kop img { width: 100%; }

        .meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta td { vertical-align: top; font-size: 10pt; padding: 1px 0; }
        .meta .label { width: 70px; }
        .meta .pemisah { width: 10px; }
        .meta .kanan { text-align: right; }

        h1.judul {
            font-size: 12pt;
            text-align: center;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 20px 0 18px;
        }

        .tujuan { margin-bottom: 14px; font-size: 10.5pt; }
        .tujuan .nama { font-weight: bold; }

        p { margin: 0 0 11px; text-align: justify; }

        table.rincian { width: 100%; border-collapse: collapse; margin: 6px 0 14px; font-size: 10.5pt; }
        table.rincian th,
        table.rincian td { border: 1px solid #999; padding: 6px 9px; }
        table.rincian th { background: #f0f0f0; text-align: left; font-weight: bold; }
        table.rincian td.no { width: 32px; text-align: center; }
        table.rincian td.angka { width: 160px; text-align: right; white-space: nowrap; }
        table.rincian tr.total td { font-weight: bold; background: #f7f7f7; }

        .rekening { border: 1px solid #999; padding: 9px 12px; margin: 0 0 14px; font-size: 10.5pt; }
        .rekening .baris { padding: 1px 0; }
        .rekening .k { display: inline-block; width: 140px; }

        .catatan { font-size: 10pt; border-left: 3px solid #999; padding: 2px 0 2px 10px; margin-bottom: 14px; }

        table.ttd { width: 100%; border-collapse: collapse; margin-top: 26px; }
        table.ttd td { vertical-align: top; font-size: 10.5pt; }
        .ttd .ruang { height: 62px; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }

        .tembusan { margin-top: 26px; font-size: 9pt; color: #555; }

    </style>
</head>
<body>

<div class="kop"><img src="{{ $kop }}" alt="PT Intron Global Indonesia"></div>

<table class="meta">
    <tr>
        <td class="label">Nomor</td>
        <td class="pemisah">:</td>
        <td>{{ $surat->nomor_surat }}</td>
        <td class="kanan">
            {{ $surat->tanggal_surat?->translatedFormat('d F Y') }}
        </td>
    </tr>
    <tr>
        <td class="label">Hal</td>
        <td class="pemisah">:</td>
        <td colspan="2">Pemberitahuan Biaya Program Pelatihan</td>
    </tr>
</table>

<h1 class="judul">Surat Pemberitahuan Biaya Pelatihan</h1>

<div class="tujuan">
    Kepada<br>
    <span class="nama">{{ $surat->nama_calon }}</span><br>
    @if ($surat->batch)
        Batch {{ $surat->batch }}<br>
    @endif
    Calon Peserta Program Tokutei Ginou
</div>

<p>Dengan hormat,</p>

<p>
    Sehubungan dengan diterimanya Saudara/i sebagai calon peserta program pelatihan kerja ke Jepang
    (Tokutei Ginou) di LPK Intron Global Academy, dengan ini kami sampaikan rincian biaya yang menjadi
    tanggungan peserta
    @if ($surat->skema_pembayaran)
        berdasarkan <strong>{{ $surat->skema_pembayaran }}</strong>
    @endif
    sebagai berikut.
</p>

<table class="rincian">
    <thead>
        <tr>
            <th class="no">No</th>
            <th>Komponen Biaya</th>
            <th class="angka">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($surat->rincian() as $i => $baris)
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td>{{ $baris['jenis'] }}</td>
                <td class="angka">Rp {{ number_format($baris['jumlah'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr>
                <td class="no">-</td>
                <td>Rincian biaya belum tersedia</td>
                <td class="angka">-</td>
            </tr>
        @endforelse

        <tr class="total">
            <td class="no"></td>
            <td>Total</td>
            <td class="angka">Rp {{ number_format((float) $surat->total_biaya, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<p>
    Pembayaran dilakukan secara bertahap sesuai urutan komponen di atas, dan ditransfer ke rekening resmi
    perusahaan berikut.
</p>

<div class="rekening">
    <div class="baris"><span class="k">Bank</span>: {{ $surat->bank }}</div>
    <div class="baris"><span class="k">Nomor Rekening</span>: {{ $surat->nomor_rekening }}</div>
    <div class="baris"><span class="k">Atas Nama</span>: {{ $surat->nama_rekening }}</div>
</div>

@if ($surat->batas_bayar)
    <p>
        Pembayaran tahap pertama kami harapkan dapat diselesaikan paling lambat
        <strong>{{ $surat->batas_bayar->translatedFormat('d F Y') }}</strong>.
    </p>
@endif

<p>
    Bukti transfer mohon disampaikan kepada staf Marketing kami untuk diverifikasi bagian Keuangan.
    Pembayaran dinyatakan sah setelah terverifikasi, dan hanya transfer ke rekening resmi di atas yang
    kami akui. Kami tidak pernah meminta pembayaran ke rekening pribadi atas nama siapa pun.
</p>

@if ($surat->catatan)
    <div class="catatan">{!! nl2br(e($surat->catatan)) !!}</div>
@endif

<p>
    Demikian surat ini kami sampaikan. Atas perhatian dan kerja sama Saudara/i, kami ucapkan terima kasih.
</p>

<table class="ttd">
    <tr>
        <td style="width: 55%;">&nbsp;</td>
        <td>
            Hormat kami,<br>
            PT Intron Global Indonesia
            <div class="ruang">&nbsp;</div>
            <div class="nama">{{ $surat->penandatangan_nama }}</div>
            <div>{{ $surat->penandatangan_jabatan }}</div>
        </td>
    </tr>
</table>

@if ($surat->tembusan)
    <div class="tembusan">
        Tembusan: {{ $surat->tembusan }}
    </div>
@endif

</body>
</html>