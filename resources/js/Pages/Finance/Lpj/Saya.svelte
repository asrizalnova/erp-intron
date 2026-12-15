<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import LpjDetail from '../../../Components/Finance/LpjDetail.svelte';
    import LpjFormModal from '../../../Components/Forms/LpjFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { laporan = [], rfaSiap = [], opsi = {} } = $props();

    const MENU = 'lpj-saya';

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);
    // Detail dibuka lewat ikon mata di popup; ambil data terbaru dari props supaya ikut ter-refresh.
    let dibuka = $state(null);
    const detail = $derived(laporan.find((l) => l.id === dibuka) ?? null);

    const destroy = () => {
        processing = true;

        router.delete(`/lpj/saya/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
</script>

<svelte:head>
    <title>{t('LPJ Saya')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('LPJ Saya')}
    description="Pertanggungjawaban penggunaan dana RFA yang sudah cair ke rekeningmu."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton
                icon="plus"
                disabled={rfaSiap.length === 0}
                onclick={() => { editing = null; showForm = true; }}
            >
                {t('Buat LPJ')}
            </AppButton>
        {/if}
    {/snippet}
</PageHeader>

{#if rfaSiap.length > 0}
    <div class="card mb-5 p-4">
        <p class="mb-2 text-sm font-medium text-slate-700">
            {t(':n RFA menunggu dilaporkan', { n: rfaSiap.length })}
        </p>

        <div class="space-y-1.5">
            {#each rfaSiap as r (r.id)}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs">
                    <span class="text-amber-900">
                        <span class="font-medium">{r.nama_proyek}</span>
                        <span class="text-amber-700">&middot; {r.form_no} &middot; cair {r.dicairkan}</span>
                    </span>

                    <span class="font-semibold text-amber-900">{rupiah(r.total)}</span>
                </div>
            {/each}
        </div>
    </div>
{/if}

<div class="space-y-3">
    {#each laporan as l (l.id)}
        <div class="card flex items-start gap-4 px-4 py-3">
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-slate-800">{l.rfa?.nama_proyek ?? t('RFA terhapus')}</span>
                    <Badge variant={warnaStatus(l.status)} dot>{t(l.status)}</Badge>
                </p>

                <p class="mt-0.5 truncate text-xs text-slate-500">
                    {l.rfa?.form_no}
                    <span class="text-slate-300">&middot;</span> {t(':n baris', { n: l.items.length })}
                    <span class="text-slate-300">&middot;</span> {t('dilaporkan :tanggal', { tanggal: l.diajukan })}
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <span class="font-semibold text-slate-900">{rupiah(l.total_pengeluaran)}</span>

                <button
                    type="button"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                    title={t('Lihat detail')}
                    aria-label={t('Lihat detail')}
                    onclick={() => (dibuka = l.id)}
                >
                    <Icon name="eye" size={18} />
                </button>
            </div>
        </div>
    {/each}
</div>

{#if laporan.length === 0}
    <EmptyState
        icon="receipt"
        title="Belum ada laporan"
        description={rfaSiap.length > 0
            ? 'Ada RFA yang dananya sudah cair dan menunggu dipertanggungjawabkan. Buat laporannya lewat tombol di atas.'
            : 'LPJ baru bisa dibuat setelah ada RFA milikmu yang dananya dicairkan Finance.'}
    />
{/if}

<p class="mt-4 text-xs text-slate-500">
    {t('Satu RFA punya satu laporan. Selama Finance belum menyetujui, laporan masih bisa kamu perbaiki atau batalkan. Kalau dikembalikan Finance, perbaiki lalu ajukan ulang laporan yang sama, jangan buat baru. Bukti dan nomor invoice diisi per baris, di form atau dari detail laporan, dan keduanya opsional.')}
</p>

<Modal show={Boolean(detail)} title={detail ? (detail.rfa?.nama_proyek ?? t('RFA terhapus')) : ''} maxWidth="3xl" onclose={() => (dibuka = null)}>
    {#if detail}
        <p class="mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <Badge variant={warnaStatus(detail.status)} dot>{t(detail.status)}</Badge>
            {detail.rfa?.form_no} &middot; {t('dilaporkan :tanggal', { tanggal: detail.diajukan })}
        </p>

        <LpjDetail laporan={detail} />

        {#if !detail.boleh_ubah}
            <p class="mt-4 text-xs text-slate-500">
                {t('Laporan ini sudah disetujui Finance, jadi sudah jadi catatan resmi penggunaan dana dan tidak bisa diubah lagi.')}
            </p>
        {/if}
    {/if}

    {#snippet footer()}
        {#if detail?.boleh_ubah}
            <AppButton variant="ghost" icon="trash" onclick={() => { deleting = detail; dibuka = null; }}>
                {t('Batalkan')}
            </AppButton>
            <AppButton
                variant={detail.ditolak ? 'primary' : 'secondary'}
                icon="pencil"
                onclick={() => { editing = detail; dibuka = null; showForm = true; }}
            >
                {detail.ditolak ? t('Revisi & Ajukan Ulang') : t('Ubah')}
            </AppButton>
        {:else}
            <AppButton variant="secondary" onclick={() => (dibuka = null)}>{t('Tutup')}</AppButton>
        {/if}
    {/snippet}
</Modal>

<LpjFormModal
    show={showForm}
    item={editing}
    {rfaSiap}
    {opsi}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Batalkan laporan"
    message={t('Laporan untuk RFA :nomor beserta seluruh baris dan berkas buktinya akan dihapus. RFA-nya bisa dilaporkan ulang kapan saja.', { nomor: deleting?.rfa?.form_no ?? '' })}
    confirmLabel="Ya, batalkan"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>