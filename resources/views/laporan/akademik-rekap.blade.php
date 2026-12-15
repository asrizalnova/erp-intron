<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 1cm 1.5cm 1.6cm 1.5cm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; }
        .kop img { height: 3.3cm; }
        .h1 { font-size: 13pt; font-weight: bold; text-decoration: underline; }
        .filter { font-size: 10pt; color: #333; }
        .bagian { margin-top: 14px; }
        .bagian-judul { font-weight: bold; font-size: 11pt; }
        .bagian-sub { font-size: 9pt; color: #444; margin-bottom: 4px; }
        table.data { width: 100%; border-collapse: collapse; font-size: 9pt; }
        table.data th, table.data td { border: 1px solid #333; padding: 3px 5px; vertical-align: top; }
        table.data th { background: #e9edf2; text-align: center; }
        table.data td { text-align: center; }
        table.data td.nama { text-align: left; white-space: pre-line; }
        .kosong { font-style: italic; color: #666; text-align: center; }
        .catatan { font-size: 8.5pt; color: #444; margin-top: 3px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .footer { position: fixed; bottom: -1cm; left: 0; right: 0; font-size: 8pt; color: #555; }
        .footer .kanan { float: right; }
    </style>
</head>
<body>

<div class="footer">
    LPK INTRON GLOBAL ACADEMY - {{ $judul }}
    <span class="kanan">Dicetak {{ $tanggalCetak }} oleh {{ $pencetak }}</span>
</div>

{{-- Tabel lebar penuh: dompdf salah memusatkan blok biasa di kertas landscape. --}}
<table style="width: 100%; border-collapse: collapse;">
    <tr><td class="kop" style="text-align: center;"><img src="{{ $kop }}" alt="Intron Global Indonesia"></td></tr>
    <tr><td style="text-align: center; padding-top: 6px;"><span class="h1">{{ mb_strtoupper($judul) }}</span></td></tr>
    <tr><td style="text-align: center;"><span class="filter">{{ $filter }}</span></td></tr>
</table>

@forelse ($bagian as $b)
    <div class="bagian">
        <div class="bagian-judul">{{ $b['judul'] }}</div>
        @if ($b['sub'])<div class="bagian-sub">{{ $b['sub'] }}</div>@endif
        <table class="data">
            <thead>
                <tr>@foreach ($b['kolom'] as $k)<th>{{ $k }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse ($b['baris'] as $r)
                    <tr>@foreach ($r as $i => $v)<td class="{{ $i === 1 || in_array($i, $b['kiri'], true) || mb_strlen((string) $v) > 25 ? 'nama' : '' }}">{{ $v }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($b['kolom']) }}" class="kosong">Tidak ada data yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($b['catatan'])<div class="catatan">{{ $b['catatan'] }}</div>@endif
    </div>
@empty
    <p class="kosong" style="margin-top: 20px;">Tidak ada kelas yang cocok dengan filter.</p>
@endforelse

</body>
</html>
