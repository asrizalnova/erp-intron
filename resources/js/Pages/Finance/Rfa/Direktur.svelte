<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import RfaDetail from '../../../Components/Finance/RfaDetail.svelte';
    import RfaKeputusanModal from '../../../Components/Forms/RfaKeputusanModal.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { pengajuan, filters = {}, menunggu = 0, opsi = {} } = $props();

    const MENU = 'rfa-direktur';
    const URL = '/rfa/direktur/';

    let detail = $state(null);
    let target = $state(null);
    let aksi = $state(null);

    const AKSI = {
        setuju: {
            url: URL,
            jalur: 'setuju',
            judul: 'Setujui Pengajuan',
            tombol: 'Setujui',
            wajib: false,
            maks: 2000,
            hint: 'Opsional.',
            placeholder: 'Contoh: disetujui penuh, segera proses transfer',
            peringatan: 'Setelah disetujui, Finance yang akan mentransfer dananya.',
        },
        tolak: {
            url: URL,
            jalur: 'tolak',
            judul: 'Tolak Pengajuan',
            tombol: 'Tolak',
            variant: 'danger',
            wajib: true,
            maks: 2000,
            hint: 'Jelaskan alasannya, supaya pemohon tahu apa yang perlu diperbaiki.',
            placeholder: 'Contoh: belum prioritas kuartal ini, ajukan lagi Januari',
            peringatan: 'Penolakan ini final. Pemohon harus mengajukan RFA baru kalau masih diperlukan.',
        },
    };

    const buka = (item, nama) => {
        target = item;
        aksi = AKSI[nama];
    };

    // Tanggal persis dan bulan/tahun saling meniadakan, sama seperti RFA Review.
    const ubahFilter = (kunci, nilai) => {
        const ubah = { [kunci]: nilai };
        if (kunci === 'tanggal' && nilai) Object.assign(ubah, { bulan: '', tahun: '' });
        if ((kunci === 'bulan' || kunci === 'tahun') && nilai) ubah.tanggal = '';

        router.get(
            '/rfa/direktur',
            { ...filters, ...ubah },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
    const penjelasan = (status) => opsi.penjelasan_status?.[status] ?? '';
</script>

<svelte:head>
    <title>{t('RFA Persetujuan Direktur')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('RFA Persetujuan Direktur')}
    description="Pengajuan yang sudah lolos pemeriksaan Finance dan menunggu keputusan akhir."
/>

<button
    type="button"
    class="card mb-5 flex w-full items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
    onclick={() => ubahFilter('status', 'Menunggu Direktur')}
>
    <div>
        <p class="text-xs text-slate-500">{t('Menunggu keputusan')}</p>
        <p class="text-2xl font-semibold text-slate-900">{menunggu}</p>
    </div>
    <Icon name="history" size={20} class="text-sky-500" />
</button>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari proyek, nomor RFA, pemohon..."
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
            onclick={() => router.get('/rfa/direktur', { ...filters, tanggal: '', bulan: '', tahun: '' }, { preserveState: true, preserveScroll: true, replace: true })}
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
                    <th class="px-4 py-3">{t('Pemohon')}</th>
                    <th class="px-4 py-3">{t('Kategori')}</th>
                    <th class="px-4 py-3">{t('Diajukan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Total')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each pengajuan.data as r (r.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{r.nama_proyek}</p>
                            <p class="text-xs text-slate-500">{r.form_no}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-slate-700">{r.nama_pemohon}</p>
                            <p class="text-xs text-slate-500">{r.divisi || t('tanpa divisi')}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{r.kategori_biaya}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{r.diajukan}</td>
                        <td class="px-4 py-3"><Badge variant={warnaStatus(r.status)} dot>{t(r.status)}</Badge></td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900">{rupiah(r.total)}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detail = r)}>
                                <Icon name="eye" size={16} />
                            </button>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

{#if pengajuan.data.length === 0}
    <EmptyState
        icon="wallet"
        title="Tidak ada pengajuan"
        description="Belum ada pengajuan yang lolos Finance dan cocok dengan filter ini."
    />
{/if}

<Pagination paginator={pengajuan} />

<p class="mt-4 text-xs text-slate-500">
    {t('Halaman ini sengaja hanya memuat pengajuan yang sudah lolos Finance. Yang masih diperiksa Finance atau sudah ditolak Finance tidak ditampilkan, karena bukan keputusan yang perlu diambil di sini. Menolak wajib disertai alasan dan keputusannya final.')}
</p>

<Modal
    show={Boolean(detail)}
    title={detail?.nama_proyek ?? ''}
    subtitle={detail ? `${detail.form_no} · ${detail.nama_pemohon}` : ''}
    maxWidth="3xl"
    onclose={() => (detail = null)}
>
    {#if detail}
        <RfaDetail pengajuan={detail} penjelasan={penjelasan(detail.status)} />
    {/if}

    {#snippet footer()}
        {#if detail}
            {@const r = detail}
            {#if can($page, MENU, 'approve') && r.status === 'Menunggu Direktur'}
                <AppButton variant="danger" icon="close" onclick={() => { buka(r, 'tolak'); detail = null; }}>{t('Tolak')}</AppButton>
                <AppButton icon="check" onclick={() => { buka(r, 'setuju'); detail = null; }}>{t('Setujui')}</AppButton>
            {:else}
                <AppButton variant="secondary" onclick={() => (detail = null)}>{t('Tutup')}</AppButton>
            {/if}
        {/if}
    {/snippet}
</Modal>

<RfaKeputusanModal
    show={Boolean(target && aksi)}
    item={target}
    {aksi}
    onclose={() => { target = null; aksi = null; }}
/>