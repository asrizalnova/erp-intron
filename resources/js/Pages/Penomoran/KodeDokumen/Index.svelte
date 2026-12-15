<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import KodeDokumenFormModal from '../../../Components/Forms/KodeDokumenFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { data, filters: initialFilters = {} } = $props();

    const MENU = 'penomoran';

    // Kolom Aksi hanya muncul kalau role punya akses ubah atau hapus.
    const bolehAksi = $derived(can($page, MENU, 'update') || can($page, MENU, 'delete'));

    const filters = createFilters('/penomoran/kode', { search: initialFilters.search ?? '' }, ['data']);

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const openCreate = () => {
        editing = null;
        showForm = true;
    };

    const openEdit = (item) => {
        editing = item;
        showForm = true;
    };

    const toggleStatus = (item) => {
        router.patch(`/penomoran/kode/${item.id}/status`, {}, { preserveScroll: true });
    };

    const destroy = () => {
        processing = true;

        router.delete(`/penomoran/kode/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Penomoran Dokumen')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Penomoran Dokumen" description="Kode yang dipakai menyusun nomor surat, contoh RFA-HR-ASH/11/26/0004.">
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card overflow-hidden">
    <div class="border-b border-slate-200 p-4">
        <div class="relative max-w-sm">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput
                value={filters.values.search}
                oninput={(value) => filters.set('search', value)}
                placeholder="Cari..."
                class="pl-9"
            />
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Kode')}</th>
                    <th class="px-4 py-3">{t('Nama Dokumen')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    {#if bolehAksi}
                        <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                    {/if}
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each data.data as item (item.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3 text-slate-600">{item.kode ?? '-'}</td>
                        <td class="px-4 py-3 text-slate-600">{item.nama ?? '-'}</td>
                        <td class="px-4 py-3">
                            <Badge variant={item.is_aktif ? 'green' : 'slate'} dot>{t(item.status)}</Badge>
                        </td>

                        {#if bolehAksi}
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    {#if can($page, MENU, 'update')}
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                            title={item.is_aktif ? t('Nonaktifkan') : t('Aktifkan')}
                                            onclick={() => toggleStatus(item)}
                                        >
                                            <Icon name="power" size={16} />
                                        </button>

                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                            title={t('Ubah')}
                                            onclick={() => openEdit(item)}
                                        >
                                            <Icon name="pencil" size={16} />
                                        </button>
                                    {/if}

                                    {#if can($page, MENU, 'delete')}
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                            title={t('Hapus')}
                                            onclick={() => (deleting = item)}
                                        >
                                            <Icon name="trash" size={16} />
                                        </button>
                                    {/if}
                                </div>
                            </td>
                        {/if}
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if data.data.length === 0}
        <EmptyState
            icon="listOrdered"
            title="Data tidak ditemukan"
            description={filters.hasActive ? 'Coba kata kunci lain.' : 'Belum ada data yang tercatat.'}
        >
            {#if filters.hasActive}
                <AppButton variant="secondary" icon="refresh" onclick={() => filters.reset()}>{t('Reset Filter')}</AppButton>
            {/if}
        </EmptyState>
    {/if}

    <Pagination paginator={data} />
</div>

<KodeDokumenFormModal show={showForm} item={editing} onclose={() => (showForm = false)} />

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus data"
    message={t('Data :nama akan dihapus permanen.', { nama: deleting?.kode ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>
