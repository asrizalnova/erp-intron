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
    import DivisionFormModal from '../../../Components/Forms/DivisionFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { divisions, filters: initialFilters = {} } = $props();

    const MENU = 'master-divisions';

    const filters = createFilters('/master/divisi', { search: initialFilters.search ?? '' }, ['divisions']);

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const openCreate = () => {
        editing = null;
        showForm = true;
    };

    const openEdit = (division) => {
        editing = division;
        showForm = true;
    };

    const destroy = () => {
        processing = true;

        router.delete(`/master/divisi/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Divisi')} - ERP Intron</title>
</svelte:head>

<PageHeader title={t('Divisi')} description={t('Kelompok departemen perusahaan yang dipakai pada data pengguna.')}>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah Divisi')}</AppButton>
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
                placeholder="Cari nama atau kode divisi..."
                class="pl-9"
            />
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Kode')}</th>
                    <th class="px-4 py-3">{t('Nama Divisi')}</th>
                    <th class="px-4 py-3">{t('Keterangan')}</th>
                    <th class="px-4 py-3">{t('Jumlah Pengguna')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each divisions.data as division (division.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-700">
                                {division.code}
                            </code>
                        </td>

                        <td class="px-4 py-3 font-medium text-slate-800">{division.name}</td>
                        <td class="max-w-sm px-4 py-3 text-slate-600">{division.description ?? '-'}</td>
                        <td class="px-4 py-3 text-slate-600">{t(':n orang', { n: division.users_count ?? 0 })}</td>

                        <td class="px-4 py-3">
                            <Badge variant={division.is_active ? 'green' : 'red'} dot>
                                {division.is_active ? t('Aktif') : t('Non-aktif')}
                            </Badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah divisi')}
                                        onclick={() => openEdit(division)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus divisi')}
                                        onclick={() => (deleting = division)}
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

    {#if divisions.data.length === 0}
        <EmptyState
            icon="building"
            title="Divisi tidak ditemukan"
            description={filters.hasActive ? 'Coba kata kunci lain.' : 'Belum ada divisi yang dibuat.'}
        />
    {/if}

    <Pagination paginator={divisions} />
</div>

<DivisionFormModal show={showForm} division={editing} onclose={() => (showForm = false)} />

<ConfirmDialog
    show={Boolean(deleting)}
    title={t('Hapus divisi')}
    message={t('Divisi :nama akan dihapus. Divisi yang masih memiliki pengguna tidak bisa dihapus.', { nama: deleting?.name ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>
