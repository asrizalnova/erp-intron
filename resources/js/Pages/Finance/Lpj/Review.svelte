<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import LpjDetail from '../../../Components/Finance/LpjDetail.svelte';
    import LpjKeputusanModal from '../../../Components/Forms/LpjKeputusanModal.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { laporan, filters = {}, menunggu = 0, opsi = {} } = $props();

    const MENU = 'lpj-finance';

    let detail = $state(null);

    // Unduh berkas dari server (dikirim sebagai lampiran) tanpa pindah halaman.
    const unduh = (url) => {
        const a = document.createElement('a');
        a.href = url;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    // Ekspor memakai filter yang sedang aktif.
    const ekspor = (jalur) => {
        const params = new URLSearchParams(Object.entries(filters).filter(([, v]) => String(v ?? '').trim() !== ''));
        unduh(`/lpj/review/${jalur}?${params}`);
    };
    let target = $state(null);
    let aksi = $state(null);

    const AKSI = {
        acc: {
            jalur: 'acc',
            judul: 'Setujui Laporan',
            tombol: 'Setujui',
            wajib: false,
            placeholder: 'Contoh: bukti lengkap, sisa sudah dikembalikan',
        },
        tolak: {
            jalur: 'tolak',
            judul: 'Kembalikan untuk Revisi',
            tombol: 'Kembalikan',
            variant: 'danger',
            wajib: true,
            placeholder: 'Contoh: bukti baris cetak brosur belum diunggah',
            peringatan: 'Laporan dikembalikan ke pelapor untuk diperbaiki, bukan dibatalkan. Mereka akan mengajukan ulang laporan yang sama.',
        },
    };

    const buka = (item, nama) => {
        target = item;
        aksi = AKSI[nama];
    };

    // Tanggal persis dan bulan/tahun saling meniadakan, sama seperti RFA.
    const ubahFilter = (kunci, nilai) => {
        const ubah = { [kunci]: nilai };
        if (kunci === 'tanggal' && nilai) Object.assign(ubah, { bulan: '', tahun: '' });
        if ((kunci === 'bulan' || kunci === 'tahun') && nilai) ubah.tanggal = '';

        router.get(
            '/lpj/review',
            { ...filters, ...ubah },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
</script>

<svelte:head>
    <title>{t('LPJ Review Finance')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('LPJ Review Finance')}
    description="Periksa pertanggungjawaban penggunaan dana RFA dari seluruh divisi."
>
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton icon="fileCheck" variant="secondary" onclick={() => ekspor('ekspor-excel')}>{t('Ekspor Excel')}</AppButton>
            <AppButton icon="filePdf" variant="secondary" onclick={() => ekspor('ekspor')}>{t('Ekspor PDF')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<button
    type="button"
    class="card mb-5 flex w-full items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
    onclick={() => ubahFilter('status', 'Menunggu Review Finance')}
>
    <div>
        <p class="text-xs text-slate-500">{t('Menunggu ditinjau')}</p>
        <p class="text-2xl font-semibold text-slate-900">{menunggu}</p>
    </div>
    <Icon name="history" size={20} class="text-amber-500" />
</button>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari proyek, nomor RFA, pelapor..."
            class="pl-9"
        />
    </div>

    <SelectInput
        value={filters.status ?? ''}
        options={(opsi.status ?? []).map((s) => ({ value: s, label: s }))}
        placeholder="Semua status"
        onchange={(value) => ubahFilter('status', value)}
    />

    <SelectInput
        value={filters.divisi ?? ''}
        options={(opsi.divisi ?? []).map((d) => ({ value: d, label: d }))}
        placeholder="Semua divisi"
        onchange={(value) => ubahFilter('divisi', value)}
    />

    <TextInput type="date" value={filters.tanggal ?? ''} oninput={(value) => ubahFilter('tanggal', value)} />

    <SelectInput
        value={filters.bulan ?? ''}
        options={(opsi.bulan ?? []).map((b, i) => ({ value: String(i + 1), label: b }))}
        placeholder="Semua bulan"
        onchange={(value) => ubahFilter('bulan', value)}
    />

    <SelectInput
        value={filters.tahun ?? ''}
        options={(opsi.tahun ?? []).map((y) => ({ value: String(y), label: String(y) }))}
        placeholder="Semua tahun"
        onchange={(value) => ubahFilter('tahun', value)}
    />

    {#if filters.tanggal || filters.bulan || filters.tahun}
        <AppButton
            variant="ghost"
            icon="close"
            onclick={() => router.get('/lpj/review', { ...filters, tanggal: '', bulan: '', tahun: '' }, { preserveState: true, preserveScroll: true, replace: true })}
        >
            {t('Hapus filter tanggal')}
        </AppButton>
    {/if}
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Proyek')}</th>
                    <th class="px-4 py-3">{t('Pelapor')}</th>
                    <th class="px-4 py-3">{t('Diajukan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Pengeluaran')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each laporan.data as l (l.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{l.rfa?.nama_proyek ?? t('RFA terhapus')}</p>
                            <p class="text-xs text-slate-500">{l.rfa?.form_no} &middot; {t(':n baris', { n: l.items.length })}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-slate-700">{l.nama_pelapor}</p>
                            <p class="text-xs text-slate-500">{l.divisi || t('tanpa divisi')}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{l.diajukan}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge variant={warnaStatus(l.status)} dot>{t(l.status)}</Badge>
                                {#if Math.abs(l.selisih) >= 0.01}
                                    <Badge variant="amber">{t('Selisih')} {rupiah(l.selisih)}</Badge>
                                {/if}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900">{rupiah(l.total_pengeluaran)}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detail = l)}>
                                    <Icon name="eye" size={16} />
                                </button>
                                {#if can($page, MENU, 'export')}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Unduh PDF')} onclick={() => unduh(`/lpj/review/${l.id}/pdf`)}>
                                        <Icon name="filePdf" size={16} />
                                    </button>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

{#if laporan.data.length === 0}
    <EmptyState
        icon="receipt"
        title="Tidak ada laporan"
        description="Belum ada laporan LPJ yang cocok dengan filter ini."
    />
{/if}

<Pagination paginator={laporan} />

<p class="mt-4 text-xs text-slate-500">
    {t('Hanya satu tahap di sini: Direktur sudah memutuskan boleh atau tidaknya dana keluar waktu RFA, yang diperiksa sekarang cuma kewajaran penggunaan dan kelengkapan buktinya. Mengembalikan wajib disertai alasan, dan itu bukan pembatalan: pelapor memperbaiki laporan yang sama lalu mengirimnya lagi. Bukti dan nomor invoice tiap baris bisa kamu lengkapi sendiri dari detail, tanpa menunggu pelapor.')}
</p>

<Modal
    show={Boolean(detail)}
    title={detail?.rfa?.nama_proyek ?? t('RFA terhapus')}
    subtitle={detail ? `${detail.rfa?.form_no ?? ''} · ${detail.nama_pelapor}` : ''}
    maxWidth="3xl"
    onclose={() => (detail = null)}
>
    {#if detail}
        <LpjDetail laporan={detail} />
    {/if}

    {#snippet footer()}
        {#if detail}
            {@const l = detail}
            {#if can($page, MENU, 'approve') && l.boleh_tinjau}
                <AppButton variant="danger" icon="refresh" onclick={() => { buka(l, 'tolak'); detail = null; }}>{t('Kembalikan')}</AppButton>
                <AppButton icon="check" onclick={() => { buka(l, 'acc'); detail = null; }}>{t('Setujui')}</AppButton>
            {:else}
                <AppButton variant="secondary" onclick={() => (detail = null)}>{t('Tutup')}</AppButton>
            {/if}
        {/if}
    {/snippet}
</Modal>

<LpjKeputusanModal
    show={Boolean(target && aksi)}
    item={target}
    {aksi}
    onclose={() => { target = null; aksi = null; }}
/>