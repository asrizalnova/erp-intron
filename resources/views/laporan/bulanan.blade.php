@php
    $angka = fn ($n, $d = 0) => number_format((float) $n, $d, ',', '.');
    $tampil = fn ($n, $f) => match ($f) {
        'rupiah' => 'Rp '.$angka($n),
        'persen' => $angka($n, 1).'%',
        'desimal' => $angka($n, 2),
        default => $angka($n),
    };
    $warna = ['#e5484d', '#2a78d6', '#1baf7a', '#eda100', '#6250d6', '#eb6834', '#e87ba4', '#008300'];
    $maksTren = max(1, ...array_map(fn ($t) => max($t['masuk'], $t['keluar']), $l['tren']));
    $maksLeads = max(1, ...array_map(fn ($t) => max($t['leads'], $t['lulus']), $l['tren']));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Bulanan {{ $l['judul'] }}</title>
    <style>
        @page { margin: 1.2cm 1.5cm 1.6cm 1.5cm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8.6pt; color: #1f2937; margin: 0; }

        .kaki { position: fixed; bottom: -1.1cm; left: 0; right: 0; font-size: 7pt; color: #6b7280; }
        .kaki .kanan { float: right; }

        .kop img { width: 100%; }
        .judul { margin: 8px 0 2px; font-size: 15pt; font-weight: bold; color: #111827; }
        .sub { color: #6b7280; font-size: 8.5pt; margin-bottom: 12px; }

        h2 { font-size: 10.5pt; margin: 0; padding: 6px 10px; color: #fff; background: #2b2d33; border-left: 5px solid #e5484d; }
        h3 { font-size: 8.6pt; margin: 8px 0 4px; color: #374151; }

        .bagian { margin-top: 14px; page-break-inside: avoid; }
        .kotak { border: 1px solid #e5e7eb; border-top: 0; padding: 8px 10px 10px; }

        table.ind { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.ind col.k { width: 46%; } table.ind col.n { width: 19%; } table.ind col.p { width: 16%; }
        table.ind th { background: #f3f4f6; color: #4b5563; font-size: 7.5pt; text-transform: uppercase; padding: 5px 6px; text-align: left; border-bottom: 1px solid #d1d5db; }
        table.ind td { padding: 4.5px 6px; border-bottom: 1px solid #eef0f3; }
        table.ind .r { text-align: right; white-space: nowrap; }
        table.ind tr.manual td { color: #9ca3af; }
        .tag { font-size: 6.5pt; background: #e5e7eb; color: #6b7280; padding: 1px 4px; border-radius: 3px; }
        .naik { color: #047857; font-weight: bold; }
        .turun { color: #b91c1c; font-weight: bold; }
        .tebal { font-weight: bold; color: #111827; }

        /* Grafik batang horizontal */
        table.bar { width: 100%; border-collapse: collapse; }
        table.bar td { padding: 2px 0; vertical-align: middle; font-size: 7.8pt; }
        table.bar td.l { width: 34%; padding-right: 6px; }
        table.bar td.v { width: 22%; text-align: right; padding-left: 6px; white-space: nowrap; }
        .rel { background: #f3f4f6; height: 10px; border-radius: 3px; }
        .isi { height: 10px; border-radius: 3px; }

        table.dua { width: 100%; border-collapse: collapse; }
        table.dua td { vertical-align: top; width: 50%; padding: 0 6px 0 0; }

        .sorot td { padding: 5px 6px; border: 1px solid #eef0f3; }
    </style>
</head>
<body>

<div class="kaki">
    LPK INTRON GLOBAL ACADEMY · Laporan Bulanan {{ $l['judul'] }}
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

<div class="kop"><img src="{{ $kop }}" alt="Intron Global Indonesia"></div>

<div class="judul">Laporan Bulanan Semua Divisi</div>
<div class="sub">Periode <b>{{ $l['judul'] }}</b> · dibandingkan dengan {{ $l['judul_lalu'] }} · angka diambil otomatis dari ERP Intron</div>

{{-- Ringkasan eksekutif --}}
<div class="bagian">
    <h2>Ringkasan Eksekutif</h2>
    <div class="kotak">
        <h3>Sorotan: perubahan terbesar dibanding {{ $l['judul_lalu'] }}</h3>
        @if (empty($l['sorotan']))
            <p>Belum ada perubahan berarti.</p>
        @else
            <table class="ind sorot">
                @foreach ($l['sorotan'] as $s)
                    <tr>
                        <td style="width: 22%; color: #6b7280;">{{ $s['divisi'] }}</td>
                        <td>{{ $s['label'] }}</td>
                        <td class="r tebal">{{ $tampil($s['nilai'], $s['format']) }}</td>
                        <td class="r {{ $s['perubahan'] >= 0 ? 'naik' : 'turun' }}">{{ $s['perubahan'] >= 0 ? '▲' : '▼' }} {{ $angka(abs($s['perubahan']), 1) }}%</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <table class="dua" style="margin-top: 8px;">
            <tr>
                <td>
                    <h3>Calon siswa baru & lulus psikotes (6 bulan)</h3>
                    <table class="bar">
                        @foreach ($l['tren'] as $t)
                            <tr>
                                <td class="l">{{ $t['label'] }}</td>
                                <td>
                                    <div class="rel"><div class="isi" style="width: {{ $t['leads'] / $maksLeads * 100 }}%; background: #2a78d6;"></div></div>
                                    <div class="rel" style="margin-top: 1px;"><div class="isi" style="width: {{ $t['lulus'] / $maksLeads * 100 }}%; background: #1baf7a;"></div></div>
                                </td>
                                <td class="v">{{ $angka($t['leads']) }} / {{ $angka($t['lulus']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                    <p style="font-size: 7pt; color: #6b7280;"><span style="color:#2a78d6;">■</span> Calon siswa baru &nbsp; <span style="color:#1baf7a;">■</span> Lulus psikotes</p>
                </td>
                <td>
                    <h3>Dana masuk & keluar (6 bulan)</h3>
                    <table class="bar">
                        @foreach ($l['tren'] as $t)
                            <tr>
                                <td class="l">{{ $t['label'] }}</td>
                                <td>
                                    <div class="rel"><div class="isi" style="width: {{ $t['masuk'] / $maksTren * 100 }}%; background: #1baf7a;"></div></div>
                                    <div class="rel" style="margin-top: 1px;"><div class="isi" style="width: {{ $t['keluar'] / $maksTren * 100 }}%; background: #e5484d;"></div></div>
                                </td>
                                <td class="v" style="font-size: 7pt;">{{ $angka($t['masuk'] / 1e6, 1) }} jt<br>{{ $angka($t['keluar'] / 1e6, 1) }} jt</td>
                            </tr>
                        @endforeach
                    </table>
                    <p style="font-size: 7pt; color: #6b7280;"><span style="color:#1baf7a;">■</span> Dana masuk &nbsp; <span style="color:#e5484d;">■</span> Dana keluar (dalam juta rupiah)</p>
                </td>
            </tr>
        </table>
    </div>
</div>

{{-- Per divisi --}}
@foreach ($l['divisi'] as $d)
    <div class="bagian">
        <h2>{{ $d['nama'] }}</h2>
        <div class="kotak">
            <table class="ind">
                <tr>
                    <th style="width: 46%">Indikator</th>
                    <th class="r" style="width: 19%">{{ $l['judul'] }}</th>
                    <th class="r">{{ $l['judul_lalu'] }}</th>
                    <th class="r">Perubahan</th>
                </tr>
                @foreach ($d['indikator'] as $i)
                    <tr class="{{ $i['tercatat'] ? '' : 'manual' }}">
                        <td>{{ $i['label'] }} @unless ($i['tercatat'])<span class="tag">belum tercatat di sistem</span>@endunless</td>
                        <td class="r {{ $i['tercatat'] ? 'tebal' : '' }}">{{ $tampil($i['nilai'], $i['format']) }}</td>
                        <td class="r">{{ $tampil($i['lalu'], $i['format']) }}</td>
                        <td class="r">
                            @if ($i['perubahan'] === null)
                                –
                            @else
                                <span class="{{ $i['perubahan'] >= 0 ? 'naik' : 'turun' }}">{{ $i['perubahan'] >= 0 ? '▲' : '▼' }} {{ $angka(abs($i['perubahan']), 1) }}%</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>

            @php $grafik = array_values(array_filter($d['grafik'], fn ($g) => ! empty($g['items']))); @endphp
            @if ($grafik)
                <table class="dua" style="margin-top: 4px;">
                    @foreach (array_chunk($grafik, 2) as $baris)
                        <tr>
                            @foreach ($baris as $g)
                                @php $maks = max(1, ...array_column($g['items'], 'jumlah')); @endphp
                                <td>
                                    <h3>{{ $g['judul'] }}</h3>
                                    <table class="bar">
                                        @foreach ($g['items'] as $n => $it)
                                            <tr>
                                                <td class="l">{{ $it['label'] }}</td>
                                                <td><div class="rel"><div class="isi" style="width: {{ $it['jumlah'] / $maks * 100 }}%; background: {{ $warna[$n % count($warna)] }};"></div></div></td>
                                                <td class="v">{{ ($g['format'] ?? 'angka') === 'rupiah' ? 'Rp '.$angka($it['jumlah']) : $angka($it['jumlah']) }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            @endforeach
                            @if (count($baris) === 1)<td></td>@endif
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    </div>
@endforeach

<p style="margin-top: 12px; font-size: 7pt; color: #6b7280;">
    Indikator bertanda "belum tercatat di sistem" belum memiliki data di ERP Intron sehingga ditampilkan 0. Perubahan (%) dihitung terhadap bulan sebelumnya; tanda – berarti bulan sebelumnya bernilai 0.
</p>

</body>
</html>
