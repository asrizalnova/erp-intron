@php
    $angka = fn ($n, $d = 0) => number_format((float) $n, $d, ',', '.');
    $tampil = fn ($n, $f) => match ($f) {
        'rupiah' => 'Rp '.$angka($n),
        'persen' => $angka($n, 1).'%',
        default => $angka($n),
    };
    // Grafik: hanya indikator jumlah (bukan rupiah), supaya skalanya sebanding.
    $grafik = array_values(array_filter($l['otomatis'], fn ($i) => $i['format'] === 'angka' && ($i['nilai'] > 0 || $i['lalu'] > 0)));
    $maks = max(1, ...array_map(fn ($i) => max($i['nilai'], $i['lalu']), $grafik ?: [['nilai' => 1, 'lalu' => 1]]));
    $manualIsi = array_values(array_filter($l['manual'], fn ($m) => $m['nilai'] > 0));
    $maksManual = max(1, ...array_map(fn ($m) => $m['nilai'], $manualIsi ?: [['nilai' => 1]]));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Bulanan {{ $l['pengguna']['nama'] }} {{ $l['judul'] }}</title>
    <style>
        @page { margin: 1.2cm 1.5cm 1.6cm 1.5cm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8.8pt; color: #1f2937; margin: 0; }
        .kaki { position: fixed; bottom: -1.1cm; left: 0; right: 0; font-size: 7pt; color: #6b7280; }
        .kaki .kanan { float: right; }
        .kop img { width: 100%; }
        .judul { margin: 8px 0 2px; font-size: 15pt; font-weight: bold; color: #111827; }
        .sub { color: #6b7280; font-size: 8.5pt; margin-bottom: 10px; }

        table.id { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.id td { padding: 2px 0; vertical-align: top; }
        table.id td.k { width: 90px; color: #6b7280; }

        h2 { font-size: 10pt; margin: 14px 0 0; padding: 6px 10px; color: #fff; background: #2b2d33; border-left: 5px solid #e5484d; }
        .kotak { border: 1px solid #e5e7eb; border-top: 0; padding: 8px 10px 10px; }
        .bagian { page-break-inside: avoid; }

        table.ind { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.ind th { background: #f3f4f6; color: #4b5563; font-size: 7.5pt; text-transform: uppercase; padding: 5px 6px; text-align: left; border-bottom: 1px solid #d1d5db; }
        table.ind td { padding: 4.5px 6px; border-bottom: 1px solid #eef0f3; }
        table.ind .r { text-align: right; white-space: nowrap; }
        .tebal { font-weight: bold; color: #111827; }
        .naik { color: #047857; font-weight: bold; }
        .turun { color: #b91c1c; font-weight: bold; }

        table.bar { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.bar td { padding: 2px 0; vertical-align: middle; font-size: 7.8pt; }
        table.bar td.l { width: 38%; padding-right: 6px; }
        table.bar td.v { width: 14%; text-align: right; padding-left: 6px; white-space: nowrap; }
        .rel { background: #f3f4f6; height: 8px; border-radius: 3px; }
        .isi { height: 8px; border-radius: 3px; }
        .ket { font-size: 7pt; color: #6b7280; }

        .catatan { border: 1px solid #e5e7eb; border-radius: 4px; padding: 6px 8px; min-height: 30px; white-space: pre-line; }
        h3 { font-size: 8.8pt; margin: 8px 0 3px; color: #374151; }
    </style>
</head>
<body>

<div class="kaki">
    LPK INTRON GLOBAL ACADEMY · Laporan Bulanan {{ $l['pengguna']['nama'] }} · {{ $l['judul'] }}
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

<div class="kop"><img src="{{ $kop }}" alt="Intron Global Indonesia"></div>

<div class="judul">Laporan Bulanan</div>
<div class="sub">Periode <b>{{ $l['judul'] }}</b> · dibandingkan dengan {{ $l['judul_lalu'] }}</div>

<table class="id">
    <tr><td class="k">Nama</td><td>: <b>{{ $l['pengguna']['nama'] }}</b></td></tr>
    @if ($l['pengguna']['jabatan'])<tr><td class="k">Jabatan</td><td>: {{ $l['pengguna']['jabatan'] }}</td></tr>@endif
    @if ($l['pengguna']['divisi'])<tr><td class="k">Divisi</td><td>: {{ $l['pengguna']['divisi'] }}</td></tr>@endif
    <tr><td class="k">Role</td><td>: {{ $l['pengguna']['role'] }}</td></tr>
</table>

<div>
    <h2>Data dari Sistem</h2>
    <div class="kotak">
        <table class="ind">
            <tr><th style="width: 46%">Indikator</th><th class="r" style="width: 19%">{{ $l['judul'] }}</th><th class="r">{{ $l['judul_lalu'] }}</th><th class="r">Perubahan</th></tr>
            @foreach ($l['otomatis'] as $i)
                <tr>
                    <td>{{ $i['label'] }}@if ($i['diubah']) *<div class="ket">dikoreksi; angka sistem: {{ $tampil($i['sistem'], $i['format']) }}</div>@endif</td>
                    <td class="r tebal">{{ $tampil($i['nilai'], $i['format']) }}</td>
                    <td class="r">{{ $tampil($i['lalu'], $i['format']) }}</td>
                    <td class="r">
                        @if ($i['perubahan'] === null) – @else
                            <span class="{{ $i['perubahan'] >= 0 ? 'naik' : 'turun' }}">{{ $i['perubahan'] >= 0 ? '▲' : '▼' }} {{ $angka(abs($i['perubahan']), 1) }}%</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>

        @if ($grafik)
            <h3>Grafik: {{ $l['judul'] }} dibanding {{ $l['judul_lalu'] }}</h3>
            <table class="bar">
                @foreach ($grafik as $i)
                    <tr>
                        <td class="l">{{ $i['label'] }}</td>
                        <td>
                            <div class="rel"><div class="isi" style="width: {{ $i['nilai'] / $maks * 100 }}%; background: #e5484d;"></div></div>
                            <div class="rel" style="margin-top: 1px;"><div class="isi" style="width: {{ $i['lalu'] / $maks * 100 }}%; background: #9ca3af;"></div></div>
                        </td>
                        <td class="v">{{ $angka($i['nilai']) }} / {{ $angka($i['lalu']) }}</td>
                    </tr>
                @endforeach
            </table>
            <p class="ket"><span style="color:#e5484d;">■</span> {{ $l['judul'] }} &nbsp; <span style="color:#9ca3af;">■</span> {{ $l['judul_lalu'] }}</p>
        @endif
    </div>
</div>

<div class="bagian">
    <h2>Pekerjaan Lain (diisi sendiri)</h2>
    <div class="kotak">
        <table class="ind">
            <tr><th style="width: 66%">Pekerjaan</th><th class="r">Jumlah</th></tr>
            @foreach ($l['manual'] as $m)
                <tr>
                    <td>{{ $m['label'] }}</td>
                    <td class="r {{ $m['nilai'] > 0 ? 'tebal' : '' }}">{{ $angka($m['nilai']) }} {{ $m['satuan'] }}</td>
                </tr>
            @endforeach
        </table>

        @if ($manualIsi)
            <table class="bar">
                @foreach ($manualIsi as $n => $m)
                    <tr>
                        <td class="l">{{ $m['label'] }}</td>
                        <td><div class="rel"><div class="isi" style="width: {{ $m['nilai'] / $maksManual * 100 }}%; background: {{ ['#2a78d6', '#1baf7a', '#eda100', '#6250d6', '#eb6834'][$n % 5] }};"></div></div></td>
                        <td class="v">{{ $angka($m['nilai']) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>

<div class="bagian">
    <h2>Catatan</h2>
    <div class="kotak">
        <h3>Pencapaian utama</h3>
        <div class="catatan">{{ $l['catatan']['pencapaian'] ?: '-' }}</div>
        <h3>Kendala</h3>
        <div class="catatan">{{ $l['catatan']['kendala'] ?: '-' }}</div>
        <h3>Rencana bulan depan</h3>
        <div class="catatan">{{ $l['catatan']['rencana'] ?: '-' }}</div>
    </div>
</div>

<p class="ket" style="margin-top: 10px;">
    "Data dari Sistem" dihitung otomatis dari data yang diinput/diproses {{ $l['pengguna']['nama'] }} di ERP Intron; tanda * berarti angkanya dikoreksi oleh yang bersangkutan (angka asli sistem ditulis di bawah nama indikatornya). "Pekerjaan Lain" diisi sendiri; yang tidak diisi bernilai 0.
</p>

</body>
</html>
