<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import RfaFormModal from '../../../Components/Forms/RfaFormModal.svelte';
    import RfaDetail from '../../../Components/Finance/RfaDetail.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { pengajuan = [], opsi = {} } = $props();

    const MENU = 'rfa-saya';

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);
    let detail = $state(null);

    const destroy = () => {
        processing = true;

        router.delete(`/rfa/saya/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
    const penjelasan = (status) => opsi.penjelasan_status?.[status] ?? '';
</script>

<svelte:head>
    <title>{t('RFA Saya')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('RFA Saya')}
    description="Pengajuan dana operasional divisimu. Diperiksa Finance, lalu diputuskan Direktur."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => { editing = null; showForm = true; }}>
                Ajukan RFA
            </AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Proyek')}</th>
                    <th class="px-4 py-3">{t('Kategori')}</th>
                    <th class="px-4 py-3">{t('Diajukan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Total')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each pengajuan as r (r.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{r.nama_proyek}</p>
                            <p class="text-xs text-slate-500">{r.form_no || t('tanpa nomor')}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{r.kategori_biaya}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{r.diajukan}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge variant={warnaStatus(r.status)} dot>{t(r.status)}</Badge>
                                {#if r.perlu_lpj}
                                    <Badge variant="amber">{t('Perlu LPJ')}</Badge>
                                {:else if r.status_lpj}
                                    <Badge variant="slate">LPJ {t(r.status_lpj)}</Badge>
                                {/if}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900">{rupiah(r.total)}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detail = r)}>
                                    <Icon name="eye" size={16} />
                                </button>
                                {#if r.boleh_ubah}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => { editing = r; showForm = true; }}>
                                        <Icon name="pencil" size={16} />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus')}
                                        onclick={() => (deleting = r)}
                                    >
                                        <Icon name="trash" size={16} />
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

{#if pengajuan.length === 0}
    <EmptyState
        icon="wallet"
        title="Belum ada pengajuan"
        description="Butuh dana operasional untuk divisimu? Ajukan lewat tombol di atas."
    />
{/if}

<p class="mt-4 text-xs text-slate-500">
    {t('Nomor RFA dibuat otomatis saat diajukan. Selama status masih Menunggu Finance, pengajuan masih bisa kamu ubah atau hapus sendiri. Setelah Finance memproses, pengajuan terkunci karena sudah jadi bahan keputusan orang lain. Kalau kategorinya wajib LPJ, laporkan penggunaan dananya di menu LPJ Saya setelah dana dicairkan.')}
</p>

<Modal show={Boolean(detail)} title={detail?.nama_proyek ?? ''} subtitle={detail?.form_no ?? ''} maxWidth="3xl" onclose={() => (detail = null)}>
    {#if detail}
        <RfaDetail pengajuan={detail} penjelasan={penjelasan(detail.status)} />
    {/if}

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (detail = null)}>{t('Tutup')}</AppButton>
    {/snippet}
</Modal>

<RfaFormModal
    show={showForm}
    item={editing}
    {opsi}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus pengajuan RFA"
    message={t('Pengajuan ":nama" (:nomor) beserta seluruh rincian itemnya akan dihapus.', { nama: deleting?.nama_proyek ?? '', nomor: deleting?.form_no ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>