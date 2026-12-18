@php
    $warnaStatus = [
        'Menunggu Finance' => ['#fff7e6', '#b45309'],
        'Menunggu Direktur' => ['#fff7e6', '#b45309'],
        'Menunggu Review Finance' => ['#fff7e6', '#b45309'],
        'Disetujui' => ['#ecfdf3', '#047857'],
        'Dana Dicairkan' => ['#ecfdf3', '#047857'],
        'Surat Terbit' => ['#ecfdf3', '#047857'],
        'Menunggu Verifikasi' => ['#fff7e6', '#b45309'],
        'Menunggu Mandiri' => ['#fff7e6', '#b45309'],
        'Menunggu Atasan' => ['#fff7e6', '#b45309'],
        'Menunggu Pimpinan' => ['#fff7e6', '#b45309'],
        'Selesai' => ['#ecfdf3', '#047857'],
        'Terverifikasi' => ['#ecfdf3', '#047857'],
        'Ditolak' => ['#fef2f2', '#b91c1c'],
    ][$status] ?? ['#f5f5f5', '#404040'];
    $kanan = $tabel['kanan'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:'Segoe UI',Arial,sans-serif;color:#262626;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e5e5;">
                {{-- Kepala --}}
                <tr>
                    <td style="background:#1c1c20;padding:18px 28px;border-bottom:4px solid #e5484d;">
                        <span style="color:#ffffff;font-size:16px;font-weight:600;">{{ config('app.name') }}</span>
                        <span style="color:#a3a3a3;font-size:12px;"> &nbsp;·&nbsp; {{ $kategori }}</span>
                    </td>
                </tr>

                {{-- Isi --}}
                <tr>
                    <td style="padding:28px;">
                        <h1 style="margin:0 0 6px;font-size:20px;color:#171717;">{{ $judul }}</h1>
                        <span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;background:{{ $warnaStatus[0] }};color:{{ $warnaStatus[1] }};">
                            {{ $status }}
                        </span>

                        <p style="margin:22px 0 12px;font-size:14px;line-height:1.6;">Halo <b>{{ $namaPenerima }}</b>,</p>
                        @foreach ($paragraf as $p)
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">{!! $p !!}</p>
                        @endforeach

                        {{-- Ringkasan --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;font-size:13px;border:1px solid #e5e5e5;border-radius:8px;">
                            @foreach ($ringkasan as $label => $nilai)
                                <tr>
                                    <td style="padding:8px 12px;width:140px;color:#737373;border-bottom:1px solid #f0f0f0;vertical-align:top;">{{ $label }}</td>
                                    <td style="padding:8px 12px;border-bottom:1px solid #f0f0f0;">{{ $nilai }}</td>
                                </tr>
                            @endforeach
                        </table>

                        {{-- Rincian --}}
                        @if ($tabel)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0 0;font-size:13px;border-collapse:collapse;">
                                <tr style="background:#fafafa;color:#525252;">
                                    @foreach ($tabel['kolom'] as $i => $kolom)
                                        <th align="{{ in_array($i, $kanan, true) ? 'right' : 'left' }}" style="padding:8px 10px;border-bottom:1px solid #e5e5e5;">{{ $kolom }}</th>
                                    @endforeach
                                </tr>
                                @foreach ($tabel['baris'] as $baris)
                                    <tr>
                                        @foreach ($baris as $i => $sel)
                                            <td align="{{ in_array($i, $kanan, true) ? 'right' : 'left' }}" style="padding:8px 10px;border-bottom:1px solid #f0f0f0;{{ in_array($i, $kanan, true) ? 'white-space:nowrap;' : '' }}">{{ $sel }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                @foreach ($tabel['total'] as $label => $nilai)
                                    <tr>
                                        <td colspan="{{ count($tabel['kolom']) - 1 }}" align="right" style="padding:8px 10px;font-weight:600;">{{ $label }}</td>
                                        <td align="right" style="padding:8px 10px;font-weight:700;white-space:nowrap;{{ $loop->first ? 'color:#cf3a3f;' : '' }}">{{ $nilai }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        {{-- Tombol --}}
                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:26px 0 6px;">
                            <tr>
                                <td style="background:#e5484d;border-radius:8px;">
                                    <a href="{{ $tautan }}" style="display:inline-block;padding:11px 22px;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">{{ $tombol }}</a>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:8px 0 0;font-size:12px;color:#737373;">Atau buka {{ config('app.name') }} lalu pilih menu yang sesuai untuk melihat detail lengkap.</p>
                    </td>
                </tr>

                {{-- Kaki --}}
                <tr>
                    <td style="background:#fafafa;padding:14px 28px;border-top:1px solid #e5e5e5;font-size:11px;color:#a3a3a3;">
                        Email ini dikirim otomatis oleh {{ config('app.name') }}. Mohon tidak membalas email ini.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
