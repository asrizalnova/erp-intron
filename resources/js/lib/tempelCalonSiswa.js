/*
 * Tempel data calon siswa: ubah teks berformat "Label: isi" (mis. hasil
 * isian form di WhatsApp) menjadi isian form Tambah Calon Siswa.
 *
 * Label dibaca longgar (huruf besar/kecil, spasi, titik dua atau "=", tanda
 * bullet di depan tidak masalah) dan punya beberapa nama lain, mis. "No HP",
 * "WA", "Whatsapp" semuanya dianggap nomor kontak.
 */

export const FORMAT_TEMPEL = `Nama:
No HP:
Jenis Kelamin:
Pendidikan Terakhir:
Provinsi:
Kota/Kabupaten:
Program:
Skema:
Sumber:
Batch:
Catatan: `;

const LABEL = {
    nama_calon: ['nama', 'namalengkap', 'namacalon', 'namacalonsiswa', 'namasiswa', 'name', 'fullname'],
    kontak: ['nohp', 'nomorhp', 'hp', 'wa', 'nowa', 'nomorwa', 'whatsapp', 'nowhatsapp', 'kontak', 'nokontak', 'nomorkontak', 'telepon', 'telp', 'notelp', 'notelepon', 'nomortelepon', 'phone'],
    jenis_kelamin: ['jeniskelamin', 'jk', 'kelamin', 'gender', 'lp'],
    pendidikan_terakhir: ['pendidikan', 'pendidikanterakhir', 'pendidikanakhir', 'lulusan', 'ijazahterakhir'],
    provinsi: ['provinsi', 'prov', 'propinsi'],
    kota_kabupaten: ['kota', 'kabupaten', 'kotakabupaten', 'kabupatenkota', 'kabkota', 'kotakab', 'kab', 'domisili', 'asal', 'asalkota', 'kotaasal'],
    program: ['program', 'programpelatihan'],
    skema_pembayaran: ['skema', 'skemapembayaran', 'pembayaran'],
    sumber: ['sumber', 'sumberinfo', 'sumberinformasi', 'tahudari', 'infodari', 'referensi'],
    batch: ['batch', 'angkatan', 'gelombang'],
    catatan: ['catatan', 'keterangan', 'ket', 'note', 'notes'],
};

const PETA_LABEL = Object.fromEntries(Object.entries(LABEL).flatMap(([field, nama]) => nama.map((n) => [n, field])));

const BULAN_ALIAS = {
    jan: 'Januari', feb: 'Februari', mar: 'Maret', apr: 'April', mei: 'Mei', may: 'Mei', jun: 'Juni',
    jul: 'Juli', agu: 'Agustus', agt: 'Agustus', aug: 'Agustus', sep: 'September', okt: 'Oktober', oct: 'Oktober',
    nov: 'November', des: 'Desember', dec: 'Desember',
};

export const PROVINSI_ALIAS = {
    jatim: 'JAWA TIMUR', jateng: 'JAWA TENGAH', jabar: 'JAWA BARAT', jogja: 'DI YOGYAKARTA', yogya: 'DI YOGYAKARTA',
    yogyakarta: 'DI YOGYAKARTA', diy: 'DI YOGYAKARTA', jakarta: 'DKI JAKARTA', dki: 'DKI JAKARTA', ntb: 'NUSA TENGGARA BARAT',
    ntt: 'NUSA TENGGARA TIMUR', sumut: 'SUMATERA UTARA', sumbar: 'SUMATERA BARAT', sumsel: 'SUMATERA SELATAN',
    kalbar: 'KALIMANTAN BARAT', kalteng: 'KALIMANTAN TENGAH', kalsel: 'KALIMANTAN SELATAN', kaltim: 'KALIMANTAN TIMUR',
    kaltara: 'KALIMANTAN UTARA', sulut: 'SULAWESI UTARA', sulteng: 'SULAWESI TENGAH', sulsel: 'SULAWESI SELATAN',
    sultra: 'SULAWESI TENGGARA', sulbar: 'SULAWESI BARAT', babel: 'KEPULAUAN BANGKA BELITUNG', kepri: 'KEPULAUAN RIAU',
};

/** Huruf kecil, hanya huruf & angka. */
export const rapat = (s) => String(s ?? '').toLowerCase().replace(/[^a-z0-9]/g, '');

const cocokOpsi = (nilai, opsi = []) => {
    const n = rapat(nilai);
    if (!n) return null;
    return opsi.find((o) => rapat(o) === n) ?? opsi.find((o) => n.includes(rapat(o)) || rapat(o).includes(n)) ?? null;
};

const jenisKelamin = (v) => {
    const n = rapat(v);
    if (/^(l|lk|laki|lakilaki|pria|cowok|cowo|male|m)$/.test(n)) return 'Laki-laki';
    if (/^(p|pr|perempuan|wanita|cewek|cewe|female|f)$/.test(n)) return 'Perempuan';
    return null;
};

const pendidikan = (v, opsi) => {
    const n = rapat(v);
    const alias = { slta: 'SMA', sma: 'SMA', ma: 'SMA', smk: 'SMK', stm: 'SMK', sltp: 'SMP', smp: 'SMP', mts: 'SMP', sarjana: 'S1', d4: 'S1', magister: 'S2', doktor: 'S3' };
    for (const [kunci, hasil] of Object.entries(alias)) if (n.startsWith(kunci) && opsi.includes(hasil)) return hasil;
    return cocokOpsi(v, opsi);
};

const skema = (v, opsi) => {
    const angka = String(v).match(/\b([1-3])\b/)?.[1];
    if (angka && opsi.includes(`Skema ${angka}`)) return `Skema ${angka}`;
    const n = rapat(v);
    if (n.includes('fulldanatalang') || n.includes('fulltalang')) return 'Skema 3';
    return cocokOpsi(v, opsi);
};

const batch = (v, bulanOpsi) => {
    const m = String(v).match(/(\d{1,3})\D+?([A-Za-z]{3,})\D*?(\d{4})/);
    if (!m) return null;
    const bulan = cocokOpsi(m[2], bulanOpsi) ?? BULAN_ALIAS[m[2].toLowerCase().slice(0, 3)] ?? null;
    return bulan ? { batch_nomor: String(Number(m[1])), batch_bulan: bulan, batch_tahun: m[3] } : null;
};

/**
 * @param {string} teks
 * @param {{sumber?: string[], program?: string[], pendidikan?: string[], bulan?: string[], skema?: string[]}} opsi
 * @returns {{isi: Record<string,string>, provinsi: string|null, kota: string|null, gagal: {label: string, nilai: string}[], terbaca: number}}
 */
export function uraikanTempel(teks, opsi = {}) {
    const mentah = {};
    const gagal = [];
    let terakhir = null;

    for (const baris of String(teks ?? '').split(/\r?\n/)) {
        const m = baris.match(/^\s*(?:[-*•▪►➤>]|\d+[.)])?\s*([^:=]{1,40}?)\s*[:=]\s*(.*)$/);
        const field = m ? PETA_LABEL[rapat(m[1])] : null;

        if (field) {
            mentah[field] = m[2].trim();
            terakhir = field;
        } else if (terakhir === 'catatan' && baris.trim()) {
            // Catatan boleh lebih dari satu baris.
            mentah.catatan = `${mentah.catatan}\n${baris.trim()}`.trim();
        } else if (m && m[2].trim()) {
            gagal.push({ label: m[1].trim(), nilai: m[2].trim() });
        }
    }

    const isi = {};
    const tandai = (label, nilai) => gagal.push({ label, nilai });
    const pasang = (field, label, nilai, hasil) => {
        if (!nilai) return;
        if (hasil) isi[field] = hasil;
        else tandai(label, nilai);
    };

    if (mentah.nama_calon) isi.nama_calon = mentah.nama_calon.replace(/\s+/g, ' ');
    if (mentah.kontak) {
        const nomor = mentah.kontak.replace(/[^0-9+]/g, '');
        pasang('kontak', 'No HP', mentah.kontak, nomor.length >= 8 ? nomor : null);
    }
    pasang('jenis_kelamin', 'Jenis Kelamin', mentah.jenis_kelamin, jenisKelamin(mentah.jenis_kelamin));
    pasang('pendidikan_terakhir', 'Pendidikan', mentah.pendidikan_terakhir, pendidikan(mentah.pendidikan_terakhir ?? '', opsi.pendidikan ?? []));
    pasang('program', 'Program', mentah.program, cocokOpsi(mentah.program, opsi.program ?? []));
    pasang('skema_pembayaran', 'Skema', mentah.skema_pembayaran, skema(mentah.skema_pembayaran ?? '', opsi.skema ?? []));
    pasang('sumber', 'Sumber', mentah.sumber, cocokOpsi(mentah.sumber, opsi.sumber ?? []));
    if (mentah.catatan) isi.catatan = mentah.catatan;

    if (mentah.batch) {
        const b = batch(mentah.batch, opsi.bulan ?? []);
        if (b) Object.assign(isi, b);
        else tandai('Batch', mentah.batch);
    }

    return {
        isi,
        provinsi: mentah.provinsi || null,
        kota: mentah.kota_kabupaten || null,
        gagal,
        terbaca: Object.keys(mentah).length,
    };
}

/** Cari nama provinsi resmi dari teks bebas ("Jatim", "jawa timur", "Prov. Jawa Timur"). */
export function cariProvinsi(teks, daftar = []) {
    const n = rapat(String(teks).replace(/prov(insi)?\.?/i, ''));
    if (!n) return null;
    const alias = PROVINSI_ALIAS[n];
    if (alias) return daftar.find((p) => p.name === alias) ?? null;
    return daftar.find((p) => rapat(p.name) === n) ?? daftar.find((p) => rapat(p.name).includes(n) || n.includes(rapat(p.name))) ?? null;
}

/**
 * Cari kabupaten/kota resmi. "Kota Malang" -> KOTA MALANG; "Malang" atau
 * "Kab. Malang" -> KABUPATEN MALANG (kalau ada), selain itu KOTA MALANG.
 */
export function cariKota(teks, daftar = []) {
    const asli = String(teks).toLowerCase();
    const mintaKota = /^\s*kota\b/.test(asli);
    const n = rapat(asli.replace(/^\s*(kota|kabupaten|kab\.?)\s*/, ''));
    if (!n) return null;
    const dasar = (nama) => rapat(nama.replace(/^(KOTA|KABUPATEN)\s+/i, ''));
    const sama = daftar.filter((k) => dasar(k.name) === n);
    const pilih = (list) => (mintaKota ? list.find((k) => /^KOTA /i.test(k.name)) : list.find((k) => /^KABUPATEN /i.test(k.name))) ?? list[0] ?? null;
    return pilih(sama) ?? pilih(daftar.filter((k) => dasar(k.name).includes(n)));
}
