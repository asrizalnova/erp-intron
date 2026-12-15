<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat {{ $nama }}</title>
    <style>
        @page { margin: 0.8cm; }
        body { font-family: "Times New Roman", Times, serif; color: #1f2937; margin: 0; }
        .bingkai { border: 3px double #0f5132; padding: 0.7cm 1.4cm; height: 17.4cm; }
        .tengah { text-align: center; }
        .logo { height: 2cm; }
        .lembaga { font-size: 13pt; font-weight: bold; letter-spacing: 1px; margin-top: 4px; }
        .judul { font-size: 30pt; font-weight: bold; letter-spacing: 6px; color: #0f5132; margin-top: 10px; }
        .nomor { font-size: 10pt; color: #555; }
        .teks { font-size: 12pt; margin-top: 12px; }
        .nama { font-size: 24pt; font-weight: bold; margin: 6px 0 2px; border-bottom: 1px solid #999; display: inline-block; padding: 0 30px 4px; }
        table.nilai { margin: 10px auto 0; border-collapse: collapse; font-size: 10.5pt; }
        table.nilai th, table.nilai td { border: 1px solid #666; padding: 4px 12px; }
        table.nilai th { background: #e8f1ec; }
        table.nilai td.angka { text-align: center; }
        table.ttd { width: 100%; margin-top: 18px; font-size: 11pt; }
        table.ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 1.6cm; }
        .garis { display: inline-block; min-width: 6cm; border-bottom: 1px solid #333; padding-bottom: 2px; font-weight: bold; }
    </style>
</head>
<body>
<div class="bingkai">
    <div class="tengah">
        <img class="logo" src="{{ $logo }}" alt="LPK Intron Global Academy">
        <div class="lembaga">LPK INTRON GLOBAL ACADEMY</div>
        <div class="judul">SERTIFIKAT</div>
        <div class="nomor">Nomor: {{ $nomor }}</div>

        <div class="teks">Diberikan kepada:</div>
        <div class="nama">{{ $nama }}</div>

        <div class="teks">
            yang telah menyelesaikan Pelatihan Bahasa Jepang level <strong>{{ $level }}</strong> ({{ $kelas }})<br>
            dan dinyatakan <strong>LULUS</strong> ujian akhir pada tanggal {{ $tanggal }}.
        </div>

        <table class="nilai">
            <tr>
                @foreach ($nilai as $n)<th>{{ $n['label'] }}</th>@endforeach
                <th>Rata-rata</th>
                @if ($hadir !== null)<th>Kehadiran</th>@endif
            </tr>
            <tr>
                @foreach ($nilai as $n)<td class="angka">{{ rtrim(rtrim(number_format($n['nilai'], 2, ',', '.'), '0'), ',') }}</td>@endforeach
                <td class="angka"><strong>{{ str_replace('.', ',', (string) $rata) }}</strong></td>
                @if ($hadir !== null)<td class="angka">{{ $hadir }}%</td>@endif
            </tr>
        </table>
    </div>

    <table class="ttd">
        <tr>
            <td>
                Sensei Pengajar
                <div class="ruang"></div>
                <span class="garis">{{ $sensei ?: '..............................' }}</span>
            </td>
            <td>
                Surabaya, {{ $tanggal }}<br>Pimpinan LPK Intron Global Academy
                <div class="ruang"></div>
                <span class="garis">..............................</span>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
