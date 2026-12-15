import { router } from '@inertiajs/svelte';
import ja from '../../../lang/ja.json';

// Kamus yang sama dipakai PHP (__()) dan Svelte (t()). Kuncinya teks
// bahasa Indonesia, jadi teks yang belum diterjemahkan tetap tampil apa adanya.
const kamus = { ja };

export const locale = () => (typeof document === 'undefined' ? 'id' : document.documentElement.lang) || 'id';

/**
 * Terjemahkan teks Indonesia ke bahasa aktif.
 * Parameter memakai gaya Laravel: t('Halo :nama', { nama: 'Budi' }).
 */
export const t = (teks, params = {}) => {
    let hasil = kamus[locale()]?.[teks] ?? teks;

    // Kunci terpanjang dulu, supaya :n tidak ikut mengganti bagian depan :nama (sama seperti Laravel).
    for (const [kunci, nilai] of Object.entries(params).sort((a, b) => b[0].length - a[0].length)) {
        hasil = hasil.replaceAll(`:${kunci}`, nilai ?? '');
    }

    return hasil;
};

// Halaman dimuat ulang penuh: teks yang sudah dirender tidak ikut berubah kalau cuma pindah halaman Inertia.
export const gantiBahasa = (baru) =>
    router.post('/bahasa', { locale: baru }, { onSuccess: () => window.location.reload() });
