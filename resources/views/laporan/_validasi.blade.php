{{-- Kotak "Validasi Akhir" bersama untuk semua laporan PDF Finance (RFA & LPJ). --}}
<style>
    .validasi { margin-top: 14px; page-break-inside: avoid; font-family: Helvetica, Arial, sans-serif; }
    .validasi .judul-validasi { font-size: 11pt; font-weight: bold; margin-bottom: 4px; }
    .validasi table.ttd { width: 100%; border-collapse: collapse; }
    .validasi td.kotak { width: 50%; border: 1px solid #888; padding: 10px 12px; vertical-align: top; height: 3.6cm; font-size: 9.5pt; }
    .validasi .ruang { height: 1.7cm; }
    .validasi .garis-ttd { display: inline-block; min-width: 6cm; border-bottom: 1px solid #333; padding: 0 4px 2px; }
</style>

<div class="validasi">
    <div class="judul-validasi">VALIDASI AKHIR</div>
    <table class="ttd">
        <tr>
            <td class="kotak">
                <div>Diperiksa &amp; disetujui Finance</div>
                <div class="ruang">&nbsp;</div>
                <div class="garis-ttd">( <strong>{{ $pencetak }}</strong> )</div>
                <div style="margin-top: 3px;">{{ $tanggalCetak }}</div>
            </td>
            <td class="kotak">
                <div><strong>Cap / Stempel Finance</strong></div>
            </td>
        </tr>
    </table>
</div>
