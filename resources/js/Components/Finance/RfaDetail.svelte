<script>
    import Icon from '../UI/Icon.svelte';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    let { pengajuan, penjelasan = '' } = $props();
</script>

<div class="space-y-4">
    {#if penjelasan}
        <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            {t(penjelasan)}
        </p>
    {/if}

    <div>
        <p class="text-xs text-slate-500">{t('Alasan Pengajuan')}</p>
        <p class="mt-0.5 whitespace-pre-line text-sm text-slate-700">{pengajuan.alasan_pengajuan}</p>
    </div>

    {#if pengajuan.bukti_nama}
        <a
            href="/rfa/saya/{pengajuan.id}/bukti"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 text-xs font-medium text-brand-600 hover:underline"
        >
            <Icon name="fileCheck" size={14} />
            {t('Bukti')}: {pengajuan.bukti_nama}
        </a>
    {/if}

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="py-2 pr-3">{t('Item')}</th>
                    <th class="py-2 pr-3">{t('Merek')}</th>
                    <th class="py-2 pr-3">{t('Harga')}</th>
                    <th class="py-2 pr-3">{t('Qty')}</th>
                    <th class="py-2 pr-3">{t('Subtotal')}</th>
                    <th class="py-2">{t('Dipakai')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each pengajuan.items as b (b.id)}
                    <tr>
                        <td class="py-2 pr-3 font-medium text-slate-800">{b.nama_item}</td>
                        <td class="py-2 pr-3 text-slate-600">{b.merek_material || '-'}</td>
                        <td class="py-2 pr-3 text-slate-600">{rupiah(b.harga_satuan)}</td>
                        <td class="py-2 pr-3 text-slate-600">{b.qty}</td>
                        <td class="py-2 pr-3 font-medium text-slate-800">{rupiah(b.subtotal)}</td>
                        <td class="py-2 text-xs text-slate-500">{b.tanggal_penggunaan_tampil}</td>
                    </tr>
                {/each}
            </tbody>

            <tfoot>
                <tr class="border-t-2 border-slate-200">
                    <td class="py-2 pr-3 text-sm font-medium text-slate-700" colspan="4">{t('Total')}</td>
                    <td class="py-2 pr-3 text-sm font-semibold text-slate-900">{rupiah(pengajuan.total)}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="grid gap-3 text-xs sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 p-3">
            <p class="text-slate-500">{t('Rekening Tujuan')}</p>
            <p class="mt-0.5 text-slate-700">{pengajuan.bank} &middot; {pengajuan.nama_rekening}</p>
            <p class="text-slate-700">{pengajuan.nomor_rekening}</p>
        </div>

        <div class="rounded-xl border border-slate-200 p-3">
            <p class="text-slate-500">{t('Pemohon')}</p>
            <p class="mt-0.5 text-slate-700">{pengajuan.nama_pemohon}</p>
            <p class="text-slate-500">{pengajuan.divisi || t('tanpa divisi')}</p>
        </div>
    </div>

    {#if pengajuan.catatan_finance}
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p class="text-xs font-medium text-slate-700">
                {t('Catatan Finance')}
                {#if pengajuan.diproses_finance}<span class="font-normal text-slate-400">&middot; {pengajuan.diproses_finance}</span>{/if}
            </p>
            <p class="mt-0.5 whitespace-pre-line text-sm text-slate-700">{pengajuan.catatan_finance}</p>
        </div>
    {/if}

    {#if pengajuan.catatan_direktur}
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p class="text-xs font-medium text-slate-700">
                {t('Catatan Direktur')}
                {#if pengajuan.diproses_direktur}<span class="font-normal text-slate-400">&middot; {pengajuan.diproses_direktur}</span>{/if}
            </p>
            <p class="mt-0.5 whitespace-pre-line text-sm text-slate-700">{pengajuan.catatan_direktur}</p>
        </div>
    {/if}

    {#if pengajuan.dicairkan}
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
            <p class="text-xs font-medium text-emerald-800">{t('Dana dicairkan :tanggal', { tanggal: pengajuan.dicairkan })}</p>
            {#if pengajuan.catatan_pencairan}
                <p class="mt-0.5 text-sm text-emerald-900">{pengajuan.catatan_pencairan}</p>
            {/if}
        </div>
    {/if}
</div>