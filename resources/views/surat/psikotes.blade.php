<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $undangan ? 'Surat Undangan Psikotes' : 'Surat Pengumuman Hasil Psikotes' }} {{ $nomor }}</title>

    <style>
        @page { size: A4; margin: 1cm 2cm 1.8cm 2cm; }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.32;
            color: #111;
            margin: 0;
        }

        .kop { text-align: center; padding-bottom: 4px; margin-bottom: 14px; }
        .kop img { width: 100%; max-height: 3.4cm; }

        .judul { text-align: center; margin-bottom: 14px; }
        .judul h1 { font-size: 12.5pt; font-weight: bold; text-decoration: underline; margin: 0; text-transform: uppercase; }

        p { margin: 0 0 8px; text-align: justify; }

        table.rincian { margin: 2px 0 10px 50px; border-collapse: collapse; }
        table.rincian td { vertical-align: top; padding: 1px 0; }
        table.rincian td.k { width: 120px; }
        table.rincian td.s { width: 10px; }

        .poin-judul { font-weight: bold; margin-bottom: 4px; }
        ol { margin: 0 0 8px; padding-left: 70px; }
        ol li { text-align: justify; margin-bottom: 2px; }

        table.ttd { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
        table.ttd td { vertical-align: top; }
        .ttd .ruang { height: 60px; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }

        .lampiran { page-break-before: always; }
        .lampiran h2 { text-align: center; font-size: 12.5pt; margin: 0; }
        .lampiran h3 { text-align: center; font-size: 11pt; margin: 2px 0 14px; }
        table.daftar { width: 100%; border-collapse: collapse; font-size: 11pt; }
        table.daftar th, table.daftar td { border: 1px solid #222; padding: 4px 9px; }
        table.daftar th { text-align: center; }
        table.daftar td.no { width: 44px; text-align: center; }
        table.daftar td.daerah { width: 32%; }

        .tembusan { margin-top: 18px; font-size: 10.5pt; }
        .tembusan ol { padding-left: 22px; margin: 0; }

        .footer { position: fixed; left: 0; font-family: Arial, sans-serif; font-size: 7.5pt; color: #444; }

        .cetak-info { font-family: Arial, sans-serif; background: #fff8e1; border: 1px solid #e6c84a; padding: 9px 12px; font-size: 9.5pt; margin-bottom: 16px; }
        @media print { .cetak-info { display: none; } }
        @unless (app()->bound('dompdf.wrapper'))
        @media screen { body { max-width: 17cm; margin: 24px auto; padding: 0 16px; } }
        @endunless
    </style>
</head>
<body>

@unless (app()->bound('dompdf.wrapper'))
    <div class="cetak-info">
        Tekan <strong>Ctrl+P</strong> lalu pilih <strong>Save as PDF</strong> untuk menyimpan surat ini. Catatan ini tidak ikut tercetak.
    </div>
@endunless

<div class="footer" style="bottom: {{ app()->bound('dompdf.wrapper') ? '-1.2cm' : '0' }};">LPK INTRON GLOBAL ACADEMY - {{ $undangan ? 'Surat Undangan' : 'Surat Pengumuman' }}</div>

<div class="kop">
    <img src="{{ $kop }}" alt="Intron Global Indonesia">
</div>

<div class="judul">
    <h1>{{ $undangan ? 'Surat Undangan Seleksi Pelatihan' : 'Surat Pengumuman Hasil Psikotes' }}</h1>
    Nomor : {{ $nomor }}
</div>

<p style="margin-bottom: 10px;">
    Kepada<br>
    Yth. Calon Peserta Pelatihan<br>
    {{ $batch }}<br>
    di tempat
</p>

<p>Dengan hormat,</p>

@if ($undangan)
    <p>
        Sehubungan dengan akan dilaksanakannya proses seleksi pelatihan {{ $batch }}, bersama ini kami mengundang
        Saudara/i untuk mengikuti tahap awal seleksi berupa <strong>Psikotes Online</strong>, yang akan dilaksanakan pada:
    </p>

    <table class="rincian">
        <tr><td class="k">Hari/Tanggal</td><td class="s">:</td><td>{{ $hariTanggal }}</td></tr>
        <tr><td class="k">Waktu</td><td class="s">:</td><td>{{ $waktu }}</td></tr>
        <tr><td class="k">Metode</td><td class="s">:</td><td>{{ $metode }}</td></tr>
        <tr><td class="k">Link</td><td class="s">:</td><td><em>{{ $link ?: 'akan kami sampaikan melalui WhatsApp Group sebelum pelaksanaan Psikotes' }}</em></td></tr>
    </table>

    <div class="poin-judul">Hal-hal yang perlu diperhatikan dalam mengikuti tahap Psikotes:</div>
    <ol>
        <li>Menyiapkan 1 (satu) perangkat untuk mengerjakan psikotes dan 1 (satu) perangkat lainnya untuk <strong>Zoom Meeting</strong> (dapat menggunakan HP atau laptop).</li>
        <li>Memastikan perangkat yang digunakan untuk Zoom memiliki <strong>kamera yang berfungsi dengan baik</strong>.</li>
        <li>Menggunakan <strong>nama lengkap peserta</strong> sesuai dengan form pendaftaran.</li>
        <li>Mengikuti seluruh rangkaian kegiatan <strong>tepat waktu</strong> dan dalam kondisi jaringan internet yang stabil.</li>
        <li>Peserta <strong>wajib tetap berada di dalam Zoom Meeting dan on kamera selama pelaksanaan psikotes</strong> dan tidak diperkenankan meninggalkan Zoom tanpa izin dari pengawas.</li>
        <li>Peserta <strong>dilarang merokok selama pelaksanaan psikotes</strong>, termasuk saat kamera dalam keadaan menyala.</li>
        <li>Segala bentuk pelanggaran terhadap ketentuan di atas dapat menjadi <strong>bahan pertimbangan dalam proses evaluasi peserta</strong>.</li>
    </ol>

    <p>
        Demikian undangan ini disampaikan. Diharapkan Saudara/i dapat mempersiapkan diri dengan baik. Atas perhatian
        dan kerja samanya, kami ucapkan terima kasih.
    </p>
@else
    <p>
        Berdasarkan hasil Psikotes seleksi pelatihan {{ $batch }} yang telah dilaksanakan pada {{ $hariTanggal }},
        bersama ini kami umumkan bahwa calon peserta yang namanya tercantum dalam lampiran surat ini dinyatakan
        <strong>LULUS</strong> tahap Psikotes dan berhak melanjutkan ke tahap seleksi berikutnya.
    </p>

    <p>
        Informasi mengenai tahap selanjutnya akan kami sampaikan melalui WhatsApp Group. Keputusan hasil seleksi ini
        bersifat final dan tidak dapat diganggu gugat.
    </p>

    <p>
        Demikian pengumuman ini disampaikan. Kami ucapkan selamat kepada peserta yang lulus, dan terima kasih atas
        partisipasi seluruh peserta.
    </p>
@endif

<table class="ttd">
    <tr>
        <td style="width: 60%;">&nbsp;</td>
        <td style="text-align: right;">
            Surabaya, {{ $tanggalSurat }}<br>
            LPK Intron Global Academy
            <div class="ruang">&nbsp;</div>
            <div class="nama">{{ $penandatangan }}</div>
            <div>{{ $jabatan }}</div>
        </td>
    </tr>
</table>

@if (! $undangan && $tembusan)
    <div class="tembusan">
        Tembusan:
        <ol>
            @foreach ($tembusan as $t)
                <li>{{ $t }}</li>
            @endforeach
        </ol>
    </div>
@endif

<div class="lampiran">
    <h2>LAMPIRAN</h2>
    <h3>{{ $undangan ? 'DAFTAR SISWA TERUNDANG' : 'DAFTAR SISWA LULUS PSIKOTES' }}</h3>

    <table class="daftar">
        <thead>
            <tr><th>No</th><th>Nama Siswa</th><th>Asal Daerah</th></tr>
        </thead>
        <tbody>
            @foreach ($peserta as $i => $p)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td>{{ $p['nama'] }}</td>
                    <td class="daerah">{{ $p['daerah'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

</body>
</html>
