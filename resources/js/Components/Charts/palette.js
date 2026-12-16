/**
 * Palet kategori untuk grafik. Urutannya tetap (jangan diputar ulang):
 * warna mengikuti entitas, bukan peringkat. Sudah divalidasi aman untuk
 * buta warna pada pasangan yang bersebelahan.
 */
export const SERIES = [
    '#2a78d6', // biru
    '#eb6834', // oranye
    '#1baf7a', // aqua
    '#eda100', // kuning
    '#e87ba4', // magenta
    '#008300', // hijau
    '#6250d6', // ungu
    '#e34948', // merah
];

/** Warna netral untuk "Belum diisi" / sisa yang digabung. */
export const NEUTRAL = '#a3a3a3';

export const colorAt = (index, label = '') =>
    label === 'Belum diisi' || label === 'Lainnya (gabungan)' ? NEUTRAL : SERIES[index % SERIES.length];

export const percent = (value, total) => (total > 0 ? Math.round((value / total) * 100) : 0);
