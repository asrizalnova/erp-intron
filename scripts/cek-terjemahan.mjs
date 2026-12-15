// Cari teks yang belum punya terjemahan Jepang di lang/ja.json.
// Pakai: npm run cek-terjemahan
//
// Yang dikumpulkan:
//   - t('...') di Svelte/JS dan __('...') di PHP
//   - nilai prop tampilan komponen (label, title, placeholder, hint, ...),
//     karena komponen UI menerjemahkannya sendiri
//   - nilai konfigurasi aksi (judul, tombol, hint, placeholder, peringatan)
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';

const root = new URL('..', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1');
const kamus = JSON.parse(readFileSync(join(root, 'lang/ja.json'), 'utf8'));

const telusuri = (dir, ext) =>
    readdirSync(dir).flatMap((nama) => {
        const p = join(dir, nama);
        if (statSync(p).isDirectory()) return telusuri(p, ext);
        return ext.some((e) => p.endsWith(e)) ? [p] : [];
    });

const PROP = '(?:label|title|placeholder|hint|description|subtitle|message|confirmLabel|cancelLabel)';
const lepasEscape = (s) => s.replace(/\\'/g, "'").replace(/\\"/g, '"');

// Nilai satu kata yang bukan kata biasa (contoh: 08xxxx, MKT, data-siswa, email) bukan teks terjemahan.
// Daftar kelas Tailwind (contoh: "bg-white text-slate-900") juga bukan teks.
const kelasCss = (s) => s.split(/\s+/).every((k) => /^[a-z0-9:[\]/.%-]+$/.test(k) && /[-:]/.test(k));
const bukanTeks = (s) =>
    !/[A-Za-z]{2,}/.test(s) || kelasCss(s) || (/^[\w.@/:-]+$/.test(s) && !/^[A-Z][a-z]+\.?$/.test(s));

const pola = [
    /\bt\(\s*'((?:[^'\\]|\\.)*)'/g,
    new RegExp(`\\b${PROP}="([^"{]+)"`, 'g'),
    new RegExp(`\\b${PROP}=\\{[^}\\n]*?'((?:[^'\\\\]|\\\\.)*)'`, 'g'),
    new RegExp(`\\b${PROP}=\\{[^}\\n]*?:\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*\\}`, 'g'),
    /^\s*[?:]\s*'((?:[^'\\]|\\.)*)'/gm,
    /\b(?:judul|tombol|hint|placeholder|peringatan|label):\s*'((?:[^'\\]|\\.)*)'/g,
];
const polaPhp = [/__\(\s*'((?:[^'\\]|\\.)*)'/g, /__\(\s*"((?:[^"\\]|\\.)*)"/g];

const hilang = new Map();
const catat = (teks, file) => {
    teks = lepasEscape(teks); // tidak di-trim: spasi di ujung ikut jadi bagian kunci
    if (!teks.trim() || bukanTeks(teks.trim()) || teks in kamus) return;
    if (!hilang.has(teks)) hilang.set(teks, relative(root, file));
};

for (const file of telusuri(join(root, 'resources/js'), ['.svelte', '.js'])) {
    if (file.endsWith('i18n.js')) continue;
    const isi = readFileSync(file, 'utf8');
    for (const p of pola) for (const m of isi.matchAll(p)) catat(m[1], file);
}
for (const file of telusuri(join(root, 'app'), ['.php'])) {
    const isi = readFileSync(file, 'utf8');
    for (const p of polaPhp) for (const m of isi.matchAll(p)) catat(m[1], file);

    // attributes() dan messages() di FormRequest diterjemahkan otomatis oleh Validator::resolver.
    for (const fungsi of isi.matchAll(/function (?:attributes|messages)\(\)[^{]*\{([\s\S]*?)\r?\n {4}\}/g)) {
        for (const m of fungsi[1].matchAll(/=>\s*'((?:[^'\\]|\\.)*)'/g)) catat(m[1], file);
    }
}

if (hilang.size === 0) {
    console.log('Semua teks sudah punya terjemahan Jepang.');
} else {
    console.log(`${hilang.size} teks belum diterjemahkan di lang/ja.json:\n`);
    for (const [teks, file] of hilang) console.log(`  ${file}\n    ${JSON.stringify(teks)}`);
    process.exitCode = 1;
}
