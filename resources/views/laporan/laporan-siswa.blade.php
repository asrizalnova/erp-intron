<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Siswa {{ $bulan }}</title>
    <style>
        @page { margin: 0.9cm 1.4cm 1.4cm 1.4cm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #111; margin: 0; }
        .halaman { page-break-after: always; }
        .halaman:last-child { page-break-after: auto; }
        .kop img { width: 100%; }
        .judul { text-align: center; font-size: 13pt; font-weight: bold; text-decoration: underline; margin-top: 4px; }
        .periode { text-align: center; font-size: 10pt; color: #333; margin-bottom: 8px; }
        table.identitas { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.identitas td { padding: 1px 4px; vertical-align: top; }
        table.identitas td.l { width: 2.8cm; color: #444; }
        .bagian { font-weight: bold; font-size: 10.5pt; margin: 9px 0 3px; border-bottom: 1px solid #0f5132; color: #0f5132; }
        table.data { width: 100%; border-collapse: collapse; font-size: 9pt; }
        table.data th, table.data td { border: 1px solid #555; padding: 2px 5px; }
        table.data th { background: #e9edf2; }
        table.data td { text-align: center; }
        table.data td.kiri { text-align: left; }
        .baru { background: #fff7d6; }
        .kosong { font-style: italic; color: #666; font-size: 9pt; }
        .merah { color: #b91c1c; }
        .hijau { color: #047857; }
        /* Grafik batang sederhana (dompdf tidak menjalankan JavaScript). */
        table.grafik { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        table.grafik td { padding: 1px 3px; vertical-align: middle; }
        table.grafik td.label { width: 3.2cm; }
        table.grafik td.angka { width: 1.2cm; text-align: right; }
        .jalur { background: #eef1f4; height: 9px; width: 100%; position: relative; }
        .batang { height: 9px; }
        .catatan-kotak { border: 1px solid #888; min-height: 1.5cm; padding: 4px 6px; white-space: pre-line; font-size: 9.5pt; }
        table.ttd { width: 100%; margin-top: 10px; font-size: 9.5pt; }
        table.ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 1.3cm; }
        .garis { display: inline-block; min-width: 5cm; border-bottom: 1px solid #333; padding-bottom: 1px; }
        .footer { position: fixed; bottom: -0.9cm; left: 0; right: 0; font-size: 7.5pt; color: #666; }
        .footer .kanan { float: right; }
    </style>
</head>
<body>
@php
    $fmt = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',');
    $warnaStatus = ['Hadir' => '#10b981', 'Terlambat' => '#f59e0b', 'Izin' => '#0ea5e9', 'Sakit' => '#8b5cf6', 'Alpa' => '#e11d48'];
@endphp

<div class="footer">
    LPK INTRON GLOBAL ACADEMY - Laporan Perkembangan Siswa {{ $bulan }}
    <span class="kanan">Dicetak {{ $tanggalCetak }}</span>
</div>

@foreach ($laporan as $l)
<div class="halaman">
    <div class="kop"><img src="{{ $kop }}" alt="Intron Global Indonesia"></div>
    <div class="judul">LAPORAN PERKEMBANGAN SISWA</div>
    <div class="periode">Bulan {{ $bulan }}</div>

    <table class="identitas">
        <tr><td class="l">Nama Siswa</td><td>: <strong>{{ $l['nama'] }}</strong></td><td class="l">Kelas</td><td>: {{ $kelas['nama'] }}</td></tr>
        <tr><td class="l">Status</td><td>: {{ $l['status'] }}</td><td class="l">Level / Sensei</td><td>: {{ $kelas['level'] }} / {{ $kelas['sensei'] }}</td></tr>
    </table>

    {{-- Kehadiran --}}
    <div class="bagian">1. Kehadiran</div>
    @if ($l['hadir']['pertemuan'])
        <table class="data">
            <tr><th>Pertemuan</th>@foreach ($statusAbsensi as $st)<th>{{ $st }}</th>@endforeach<th>% Hadir Bulan Ini</th><th>% Hadir Keseluruhan</th></tr>
            <tr>
                <td>{{ $l['hadir']['pertemuan'] }}</td>
                @foreach ($statusAbsensi as $st)<td>{{ $l['hadir']['jumlah'][$st] }}</td>@endforeach
                <td><strong>{{ $l['hadir']['persen'] }}%</strong></td>
                <td>{{ $l['hadir_total'] === null ? '-' : $l['hadir_total'].'%' }}</td>
            </tr>
        </table>
        <table style="width: 100%; border-collapse: collapse; margin-top: 3px;"><tr>
            @foreach ($statusAbsensi as $st)
                @if ($l['hadir']['jumlah'][$st])
                    <td style="height: 10px; padding: 0; width: {{ round($l['hadir']['jumlah'][$st] / $l['hadir']['pertemuan'] * 100, 2) }}%; background: {{ $warnaStatus[$st] }};"></td>
                @endif
            @endforeach
        </tr></table>
        <div style="font-size: 7.5pt; color: #555; margin-top: 1px;">
            @foreach ($statusAbsensi as $st)<span style="display: inline-block; width: 7px; height: 7px; background: {{ $warnaStatus[$st] }};"></span> {{ $st }}&nbsp;&nbsp;@endforeach
            · Terlambat dihitung hadir.
        </div>
    @else
        <div class="kosong">Belum ada absensi tercatat di bulan ini.</div>
    @endif

    {{-- Nilai checkpoint --}}
    <div class="bagian">2. Nilai Checkpoint (KKM {{ $kkm }})</div>
    @if (count($l['checkpoint']))
        <table class="data">
            <tr><th>Checkpoint</th><th>Tanggal</th>@foreach ($aspek as $label)<th>{{ $label }}</th>@endforeach<th>Rata-rata</th><th>Ket.</th></tr>
            @foreach ($l['checkpoint'] as $c)
                <tr class="{{ $c['baru'] ? 'baru' : '' }}">
                    <td class="kiri">{{ $c['checkpoint'] }}</td>
                    <td>{{ $c['tanggal'] ?? '-' }}</td>
                    @foreach (array_keys($aspek) as $a)<td>{{ $fmt($c['nilai'][$a]) }}</td>@endforeach
                    <td><strong>{{ $fmt($c['rata']) }}</strong></td>
                    <td class="{{ $c['rata'] !== null && $c['rata'] < $kkm ? 'merah' : 'hijau' }}">{{ $c['rata'] === null ? '-' : ($c['rata'] >= $kkm ? 'Tuntas' : 'Remedial') }}</td>
                </tr>
            @endforeach
        </table>
        <table class="grafik" style="margin-top: 4px;">
            @foreach ($l['checkpoint'] as $c)
                @if ($c['rata'] !== null)
                    <tr>
                        <td class="label">{{ $c['checkpoint'] }}</td>
                        <td><div class="jalur"><div class="batang" style="width: {{ min(100, $c['rata']) }}%; background: {{ $c['rata'] >= $kkm ? '#10b981' : '#e11d48' }};"></div></div></td>
                        <td class="angka">{{ $fmt($c['rata']) }}</td>
                    </tr>
                @endif
            @endforeach
        </table>
        <div style="font-size: 7.5pt; color: #555;">Baris berwarna kuning = checkpoint yang diujikan di bulan ini. Batang hijau = tuntas, merah = remedial.</div>
    @else
        <div class="kosong">Belum ada nilai checkpoint.</div>
    @endif

    {{-- Tes kotoba --}}
    <div class="bagian">3. Tes Kotoba</div>
    <table class="grafik">
        <tr>
            <td class="label">Total poin</td>
            <td><div class="jalur">@if ($l['kotoba']['total'] > 0)<div class="batang" style="width: {{ min(100, $l['kotoba']['total'] / $targetKotoba * 100) }}%; background: {{ $l['kotoba']['total'] >= $targetKotoba ? '#10b981' : '#0f5132' }};"></div>@endif</div></td>
            <td class="angka" style="width: 2.6cm;">{{ $fmt($l['kotoba']['total']) }} / {{ $targetKotoba }}</td>
        </tr>
    </table>
    @if (count($l['kotoba']['bulan_ini']))
        <table class="data" style="margin-top: 3px;">
            <tr><th>Tes bulan ini</th><th>Tanggal</th><th>Nilai</th></tr>
            @foreach ($l['kotoba']['bulan_ini'] as $k)
                <tr><td class="kiri">{{ $latin($k['tes']) }}</td><td>{{ $k['tanggal'] }}</td><td>{{ $fmt($k['nilai']) }}</td></tr>
            @endforeach
        </table>
    @else
        <div class="kosong">Tidak ada tes kotoba di bulan ini.</div>
    @endif

    {{-- Ujian akhir (hanya kalau sudah ada) --}}
    @if ($l['ujian'])
        <div class="bagian">4. Ujian Akhir ({{ $l['ujian']['tanggal'] }})</div>
        <table class="data">
            <tr>@foreach ($aspekUjian as $label)<th>{{ $label }}</th>@endforeach<th>Rata-rata</th></tr>
            <tr>@foreach (array_keys($aspekUjian) as $a)<td>{{ $fmt($l['ujian']['nilai'][$a]) }}</td>@endforeach<td><strong>{{ $fmt($l['ujian']['rata']) }}</strong></td></tr>
        </table>
    @endif

    {{-- Pelanggaran --}}
    <div class="bagian">{{ $l['ujian'] ? 5 : 4 }}. Pelanggaran Bulan Ini</div>
    @if (count($l['pelanggaran']))
        <table class="data">
            <tr><th>Tanggal</th><th>Kode</th><th>Pelanggaran</th><th>Poin</th></tr>
            @foreach ($l['pelanggaran'] as $p)
                <tr><td>{{ $p['tanggal'] }}</td><td>{{ $p['kode'] }}</td><td class="kiri">{{ $p['deskripsi'] }}</td><td>{{ $p['poin'] }}</td></tr>
            @endforeach
            <tr><td colspan="3" class="kiri"><strong>Total poin</strong></td><td><strong>{{ collect($l['pelanggaran'])->sum('poin') }}</strong></td></tr>
        </table>
    @else
        <div class="kosong">Tidak ada pelanggaran di bulan ini.</div>
    @endif

    {{-- Catatan --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 6px;">
        <tr>
            <td style="width: 50%; padding-right: 6px; vertical-align: top;">
                <div class="bagian">Catatan Sensei</div>
                <div class="catatan-kotak">{{ $l['catatan']?->catatan_sensei }}</div>
            </td>
            <td style="width: 50%; padding-left: 6px; vertical-align: top;">
                <div class="bagian">Catatan Orang Tua / Wali</div>
                <div class="catatan-kotak">{{ $l['catatan']?->catatan_orang_tua }}</div>
            </td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td>Sensei<div class="ruang"></div><span class="garis">{{ $kelas['sensei'] }}</span></td>
            <td>Orang Tua / Wali<div class="ruang"></div><span class="garis">&nbsp;</span></td>
        </tr>
    </table>
</div>
@endforeach
</body>
</html>
