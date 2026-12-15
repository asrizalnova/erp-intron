/**
 * Pemformat angka dan tanggal yang dipakai bersama modul Finance.
 */

/**
 * Format angka jadi "Rp1.234.567".
 *
 * Dibulatkan ke rupiah penuh karena seluruh nominal di portal ini memang
 * bilangan bulat; pecahan sen tidak pernah dipakai dan cuma bikin tabel
 * susah dibaca.
 */
export function rupiah(nilai) {
    const angka = Math.round(Number(nilai) || 0);

    return `Rp${angka.toLocaleString('id-ID')}`;
}

/**
 * Format angka tanpa awalan "Rp", untuk dipakai di dalam input.
 */
export function angka(nilai) {
    const n = Number(nilai);

    return Number.isFinite(n) ? n.toLocaleString('id-ID') : '';
}