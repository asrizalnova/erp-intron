<script>
    import Badge from '../UI/Badge.svelte';
    import BuktiLpjBaris from './BuktiLpjBaris.svelte';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    let { laporan } = $props();

    const selisih = $derived(laporan.selisih ?? 0);
</script>

<div class="space-y-4">
    <div class="grid gap-3 text-xs sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 p-3">
            <p class="text-slate-500">{t('RFA')}</p>
            <p class="mt-0.5 font-medium text-slate-800">{laporan.rfa?.nama_proyek}</p>
            <p class="text-slate-500">{laporan.rfa?.form_no}</p>
        </div>

        <div class="rounded-xl border border-slate-200 p-3">
            <p class="text-slate-500">{t('Dana Cair')}</p>
            <p class="mt-0.5 text-base font-semibold text-slate-900">{rupiah(laporan.rfa?.dana_cair ?? 0)}</p>
            <p class="text-slate-500">{laporan.rfa?.dicairkan ?? '-'}</p>
        </div>

        <div class="rounded-xl border border-slate-200 p-3">
            <p class="text-slate-500">{t('Pelapor')}</p>
            <p class="mt-0.5 text-slate-700">{laporan.nama_pelapor}</p>
            <p class="text-slate-500">{laporan.divisi || 'tanpa divisi'}</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="py-2 pr-3">{t('Keterangan')}</th>
                    <th class="py-2 pr-3">{t('Jenis')}</th>
                    <th class="py-2 pr-3">{t('Nominal')}</th>
                    <th class="py-2 pr-3">{t('Tanggal')}</th>
                    <th class="py-2">{t('Bukti &amp; Invoice')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each laporan.items as b (b.id)}
                    <tr class="align-top">
                        <td class="py-2 pr-3 font-medium text-slate-800">{b.keterangan}</td>

                        <td class="py-2 pr-3">
                            <Badge variant={b.pengembalian ? 'sky' : 'slate'}>{t(b.jenis)}</Badge>
                        </td>

                        <td class="py-2 pr-3 font-medium {b.pengembalian ? 'text-sky-700' : 'text-slate-800'}">
                            {b.pengembalian ? '-' : ''}{rupiah(b.nominal)}
                        </td>

                        <td class="py-2 pr-3 text-xs text-slate-500">{b.tanggal_penggunaan_tampil ?? '-'}</td>

                        <td class="py-2">
                            <BuktiLpjBaris item={b} boleh={laporan.boleh_sentuh_baris} />
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 px-3 py-2">
            <p class="text-xs text-slate-500">{t('Total Pengeluaran')}</p>
            <p class="text-base font-semibold text-slate-900">{rupiah(laporan.total_pengeluaran)}</p>
        </div>

        <div class="rounded-xl border border-slate-200 px-3 py-2">
            <p class="text-xs text-slate-500">{t('Dikembalikan')}</p>
            <p class="text-base font-semibold text-sky-700">{rupiah(laporan.total_pengembalian)}</p>
        </div>

        <div class="rounded-xl border px-3 py-2 {Math.abs(selisih) < 0.01 ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50'}">
            <p class="text-xs {Math.abs(selisih) < 0.01 ? 'text-emerald-700' : 'text-amber-700'}">{t('Selisih')}</p>
            <p class="text-base font-semibold {Math.abs(selisih) < 0.01 ? 'text-emerald-800' : 'text-amber-800'}">
                {rupiah(selisih)}
            </p>
        </div>
    </div>

    {#if Math.abs(selisih) >= 0.01}
        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
            {selisih > 0
                ? t('Masih ada dana yang belum dipertanggungjawabkan. Tambahkan barisnya, atau catat sisanya sebagai Pengembalian kalau uangnya sudah dikirim balik.')
                : t('Total pengeluaran melebihi dana yang cair. Pastikan nominalnya benar, karena selisihnya berarti talangan pribadi.')}
        </p>
    {/if}

    {#if laporan.catatan_finance}
        <div class="rounded-xl border p-3 {laporan.ditolak ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-slate-50'}">
            <p class="text-xs font-medium {laporan.ditolak ? 'text-rose-800' : 'text-slate-700'}">
                {t('Catatan Finance')}
                {#if laporan.diproses_finance}<span class="font-normal opacity-70">&middot; {laporan.diproses_finance}</span>{/if}
            </p>
            <p class="mt-0.5 whitespace-pre-line text-sm {laporan.ditolak ? 'text-rose-900' : 'text-slate-700'}">
                {laporan.catatan_finance}
            </p>
        </div>
    {/if}
</div>