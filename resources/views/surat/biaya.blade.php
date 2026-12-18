@php
    use App\Models\Lead;
    use App\Services\PembayaranService;
    use App\Support\PembayaranOption;
    use App\Support\Terbilang;

    $angka = fn ($n) => number_format((float) $n, 0, ',', '.').',-';
    $rp = fn ($n) => 'Rp '.$angka($n);

    $tahap = $surat->rincian();
    $total = (float) ($surat->total_biaya ?: array_sum(array_column($tahap, 'jumlah')));

    // Surat lama (impor portal lama) hanya menyimpan total tanpa rincian.
    // Rinciannya disusun dari Setelan Biaya saat ini dengan total surat itu,
    // supaya surat tidak tampil kosong. Surat terbit lain tetap memakai
    // rincian yang dibekukan saat terbit.
    if ($tahap === [] && $total > 0) {
        $tahap = app(PembayaranService::class)->tangga((new Lead)->forceFill([
            'skema_pembayaran' => $surat->skema_pembayaran ?: 'Skema 1',
            'biaya_pelatihan' => $total,
        ]));
    }

    // Di surat, Tanda Jadi + Uang Seragam ditampilkan sebagai satu baris
    // "DP Pendaftaran"; tahap lain apa adanya. Tagihan di sistem tetap per tahap.
    $dp = 'DP Pendaftaran';
    $rincian = [];
    foreach ($tahap as $b) {
        $jenis = in_array($b['jenis'], [PembayaranOption::TANDA_JADI, PembayaranOption::UANG_SERAGAM], true) ? $dp : $b['jenis'];
        $rincian[$jenis] = ['jenis' => $jenis, 'jumlah' => ($rincian[$jenis]['jumlah'] ?? 0) + $b['jumlah']];
    }
    $rincian = array_values(array_filter($rincian, fn ($b) => $b['jumlah'] > 0));

    // Kalimat ketentuan per komponen biaya, mengikuti template surat resmi.
    $ketentuan = function (array $b) use ($rp, $dp): string {
        $nilai = '<b>'.$rp($b['jumlah']).'</b> ('.e(Terbilang::rupiah($b['jumlah'])).')';
        $jenis = '<b>'.e($b['jenis']).'</b>';

        return match ($b['jenis']) {
            $dp => "{$jenis} sebesar {$nilai} dibayarkan sebagai tanda konfirmasi keikutsertaan calon siswa dalam program pelatihan.",
            PembayaranOption::HARI_ORIENTASI => "Pada saat {$jenis}, calon siswa wajib melakukan pembayaran sebesar {$nilai}.",
            PembayaranOption::SISA_BIAYA_PELATIHAN => "Sisa biaya sebesar {$nilai} dapat dibayarkan secara <b>cicilan selama masa pelatihan</b>, sesuai dengan jadwal dan ketentuan pembayaran yang ditetapkan oleh LPK Intron Global Academy.",
            PembayaranOption::BIAYA_KEBERANGKATAN => "{$jenis} sebesar {$nilai} dibayarkan sebelum keberangkatan, sesuai dengan jadwal yang ditetapkan oleh LPK Intron Global Academy.",
            default => "{$jenis} sebesar {$nilai} dibayarkan sesuai dengan jadwal dan ketentuan pembayaran yang ditetapkan oleh LPK Intron Global Academy.",
        };
    };

    $butir = $rincian;
    if ($surat->batas_bayar) {
        $butir[] = ['teks' => 'Pembayaran tahap pertama paling lambat <b>'.e($surat->batas_bayar->translatedFormat('d F Y')).'</b>.'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Biaya {{ $surat->nomor_surat }} - {{ $surat->nama_calon }}</title>

    <style>
        @page { margin: 1.6cm 2cm 2.2cm 2cm; }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.3;
            color: #000;
            margin: 0;
        }

        /* Kaki halaman di setiap lembar. */
        .kaki { position: fixed; bottom: -1.4cm; left: 0; font-size: 8pt; font-weight: bold; }

        .kop { margin: 0 0 14px; text-align: center; }
        .kop img { width: 100%; }

        h1.judul {
            font-size: 12pt;
            text-align: center;
            text-transform: uppercase;
            text-decoration: underline;
            line-height: 1.3;
            margin: 6px 0 16px;
        }

        p { margin: 0; text-align: justify; }
        .jarak { margin-bottom: 8px; }

        /* Tabel label : isi (Nomor, rekening). Titik dua sejajar dalam kolom sendiri. */
        table.kv { border-collapse: collapse; }
        table.kv td { padding: 0; vertical-align: top; }
        table.kv td.l { width: 105px; white-space: nowrap; }
        table.kv td.t { width: 12px; }

        /* Bagian bernomor: angka menggantung di kolom kiri, isi rata di kolom kanan. */
        table.bagian { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.bagian > tbody > tr > td { padding: 0; vertical-align: top; }
        table.bagian > tbody > tr > td.no, table.bagian > tr > td.no { width: 24px; font-weight: bold; }
        .judul-bagian { font-weight: bold; margin-bottom: 3px; }

        /* Butir a, b, c dengan huruf menggantung. */
        table.butir { width: 100%; border-collapse: collapse; }
        table.butir td { padding: 0 0 3px; vertical-align: top; text-align: justify; }
        table.butir td.no { width: 20px; text-align: left; font-weight: normal; }

        /* Rincian biaya. */
        table.rincian { width: 100%; border-collapse: collapse; margin: 6px 0 4px; page-break-inside: avoid; }
        table.rincian th {
            background: #2b2d33;
            color: #fff;
            font-weight: bold;
            padding: 6px 10px;
            border: 1px solid #2b2d33;
        }
        table.rincian td { border: 1px solid #9a9a9a; padding: 5px 10px; }
        table.rincian tbody tr:nth-child(even) td { background: #f6f6f6; }
        table.rincian th.uang, table.rincian td.uang { width: 38%; }
        table.rincian td.uang { white-space: nowrap; }
        table.rincian td .rp { float: left; }
        table.rincian td .nilai { float: right; }
        table.rincian tr.total td { font-weight: bold; background: #ececec; border-top: 1.5px solid #2b2d33; }

        table.rekening { margin: 4px 0 4px 24px; page-break-inside: avoid; }

        table.ttd { width: 100%; border-collapse: collapse; margin-top: 18px; }
        table.ttd td { vertical-align: top; text-align: right; }
        .ttd .ruang { height: 78px; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }

        .tembusan { margin-top: 24px; font-size: 10pt; }
    </style>
</head>
<body>

<div class="kaki">LPK INTRON GLOBAL ACADEMY - Surat Pemberitahuan</div>

<div class="kop"><img src="{{ $kop }}" alt="PT Intron Global Indonesia"></div>

<h1 class="judul">Surat Pemberitahuan Biaya Pendaftaran<br>dan Ketentuan Pembayaran Pelatihan</h1>

<table class="kv" style="margin-bottom: 16px;">
    <tr><td class="l">Nomor</td><td class="t">:</td><td>{{ $surat->nomor_surat }}</td></tr>
    <tr><td class="l">Lampiran</td><td class="t">:</td><td>1 (satu) berkas</td></tr>
    <tr><td class="l">Perihal</td><td class="t">:</td><td>Biaya Pendaftaran Dan Ketentuan Pembayaran Pelatihan</td></tr>
</table>

<p>Kepada Yth.</p>
@if ($surat->nama_calon)
    <p>{{ $surat->nama_calon }}</p>
@endif
<p>Calon Siswa LPK Intron Global Academy</p>
<p class="jarak">Di Tempat</p>
<p>Dengan hormat,</p>
<p>
    Sehubungan dengan proses pendaftaran dan persiapan mengikuti program pelatihan di LPK Intron Global
    Academy, bersama ini kami menyampaikan ketentuan pembayaran biaya pelatihan sebagai berikut:
</p>

{{-- 1. Total Biaya Pelatihan --}}
<table class="bagian">
    <tr>
        <td class="no">1.</td>
        <td>
            <div class="judul-bagian">Total Biaya Pelatihan</div>
            <p>
                Total keseluruhan biaya program pelatihan adalah sebesar
                <b>{{ $rp($total) }} ({{ Terbilang::rupiah($total) }})</b>.
                Pembayaran biaya pelatihan dilakukan secara bertahap dengan rincian sebagai berikut:
            </p>

            <table class="rincian">
                <thead>
                    <tr>
                        <th style="text-align: left;">Tahapan Pembayaran</th>
                        <th class="uang" style="text-align: right;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rincian as $b)
                        <tr>
                            <td>{{ $b['jenis'] }}</td>
                            <td class="uang"><span class="rp">Rp</span><span class="nilai">{{ $angka($b['jumlah']) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td>Rincian biaya belum tersedia</td>
                            <td class="uang" style="text-align: right;">-</td>
                        </tr>
                    @endforelse
                    <tr class="total">
                        <td>Total</td>
                        <td class="uang"><span class="rp">Rp</span><span class="nilai">{{ $angka($total) }}</span></td>
                    </tr>
                </tbody>
            </table>
        </td>
    </tr>
</table>

{{-- 2. Ketentuan Pembayaran --}}
<table class="bagian">
    <tr>
        <td class="no">2.</td>
        <td>
            <div class="judul-bagian">Ketentuan Pembayaran</div>
            @if ($butir === [])
                <p>Ketentuan pembayaran akan disampaikan kemudian oleh bagian Keuangan.</p>
            @else
                <table class="butir">
                    @foreach ($butir as $i => $b)
                        <tr>
                            <td class="no">{{ chr(97 + $i) }}.</td>
                            <td>{!! $b['teks'] ?? $ketentuan($b) !!}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </td>
    </tr>
</table>

{{-- 3. Metode Pembayaran --}}
<table class="bagian">
    <tr>
        <td class="no">3.</td>
        <td>
            <div class="judul-bagian">Metode Pembayaran</div>
            <p>Pembayaran biaya pendaftaran dan biaya pelatihan dapat dilakukan melalui transfer ke rekening resmi berikut:</p>
            <table class="kv rekening">
                <tr><td class="l">Nama Rekening</td><td class="t">:</td><td>{{ $surat->nama_rekening }}</td></tr>
                <tr><td class="l">Bank</td><td class="t">:</td><td>{{ $surat->bank }}</td></tr>
                <tr><td class="l">No. Rekening</td><td class="t">:</td><td>{{ $surat->nomor_rekening }}</td></tr>
            </table>
            <p>
                Calon siswa wajib memastikan pembayaran ditransfer ke rekening resmi tersebut dan menyimpan bukti
                transfer sebagai bukti pembayaran.
            </p>
            @if ($surat->catatan)
                <p style="margin-top: 4px;">{!! nl2br(e($surat->catatan)) !!}</p>
            @endif
        </td>
    </tr>
</table>

{{-- 4. Ketentuan Pengembalian Dana --}}
<table class="bagian">
    <tr>
        <td class="no">4.</td>
        <td>
            <div class="judul-bagian">Ketentuan Pengembalian Dana</div>
            <p>
                Dengan melakukan pembayaran DP dan/atau pembayaran biaya pelatihan, calon siswa dianggap telah
                memahami dan menyetujui ketentuan pembayaran yang berlaku.
                <b>Seluruh biaya yang telah dibayarkan kepada LPK Intron Global Academy tidak dapat dikembalikan
                (non-refundable)</b>, baik karena pembatalan keikutsertaan oleh calon siswa maupun alasan lainnya,
                sesuai dengan ketentuan program yang berlaku.
            </p>
        </td>
    </tr>
</table>

<p style="margin-top: 10px;">
    Demikian surat pemberitahuan ini disampaikan agar dapat menjadi perhatian dan dipahami dengan baik oleh
    seluruh calon siswa. Dengan melakukan pembayaran, calon siswa dianggap telah membaca, memahami, dan
    menyetujui ketentuan yang tercantum dalam surat ini.
</p>
<p>Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>

<table class="ttd">
    <tr>
        <td>
            Surabaya, {{ $surat->tanggal_surat?->translatedFormat('j F Y') }}<br>
            LPK Intron Global Academy
            <div class="ruang">&nbsp;</div>
            <div class="nama">{{ $surat->penandatangan_nama }}</div>
            <div>{{ $surat->penandatangan_jabatan }}</div>
        </td>
    </tr>
</table>

@if ($surat->tembusan)
    <div class="tembusan">Tembusan: {{ $surat->tembusan }}</div>
@endif

</body>
</html>
