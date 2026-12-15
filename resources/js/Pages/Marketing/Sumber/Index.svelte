<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import SumberLeadFormModal from '../../../Components/Forms/SumberLeadFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { sumber = [], filters: initialFilters = {} } = $props();

    const MENU = 'marketing-sumber';

    const filters = createFilters('/marketing/sumber', { search: initialFilters.search ?? '' }, ['sumber']);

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
        router.patch(`/marketing/sumber/${item.id}/status`, {}, { preserveScroll: true });
    };

    const destroy = () => {
        processing = true;

        router.delete(`/marketing/sumber/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Kelola Sumber')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Kelola Sumber"
    description="Daftar pilihan sumber yang muncul di form calon siswa."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah Sumber')}</AppButton>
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
                placeholder="Cari nama sumber..."
                class="pl-9"
            />
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Nama Sumber')}</th>
                    <th class="px-4 py-3">{t('Dipakai')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each sumber as item (item.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-800">{item.nama}</span>

                            {#if item.terkunci}
                                <Badge variant="slate">
                                    <Icon name="lock" size={12} />
                                    {t('Bawaan')}
                                </Badge>
                            {/if}
                        </td>

                        <td class="px-4 py-3 text-slate-600">
                            {t(':n calon siswa', { n: item.dipakai })}
                        </td>

                        <td class="px-4 py-3">
                            <Badge variant={item.is_aktif ? 'green' : 'slate'} dot>{t(item.status)}</Badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:cursor-not-allowed disabled:opacity-40"
                                        disabled={item.terkunci && item.is_aktif}
                                        title={item.terkunci && item.is_aktif
                                            ? t('Sumber bawaan tidak bisa dinonaktifkan')
                                            : item.is_aktif
                                              ? t('Nonaktifkan')
                                              : t('Aktifkan')}
                                        onclick={() => toggleStatus(item)}
                                    >
                                        <Icon name="power" size={16} />
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600 disabled:cursor-not-allowed disabled:opacity-40"
                                        disabled={item.terkunci}
                                        title={item.terkunci ? t('Sumber bawaan tidak bisa diubah') : t('Ubah nama')}
                                        onclick={() => openEdit(item)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-40"
                                        disabled={item.terkunci || item.dipakai > 0}
                                        title={item.terkunci
                                            ? t('Sumber bawaan tidak bisa dihapus')
                                            : item.dipakai > 0
                                              ? t('Masih dipakai, nonaktifkan saja')
                                              : t('Hapus')}
                                        onclick={() => (deleting = item)}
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

    {#if sumber.length === 0}
        <EmptyState
            icon="share"
            title="Sumber tidak ditemukan"
            description={filters.hasActive
                ? 'Coba kata kunci lain.'
                : 'Belum ada sumber yang terdaftar.'}
        >
            {#if filters.hasActive}
                <AppButton variant="secondary" icon="refresh" onclick={() => filters.reset()}>{t('Reset Filter')}</AppButton>
            {/if}
        </EmptyState>
    {/if}
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Sumber yang sudah dipakai calon siswa sebaiknya dinonaktifkan, bukan dihapus, supaya riwayat lead lama tetap terbaca. Mengganti nama sumber otomatis memperbarui seluruh calon siswa yang memakainya.')}
</p>

<SumberLeadFormModal show={showForm} sumber={editing} onclose={() => (showForm = false)} />

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus sumber"
    message={t('Sumber :nama akan dihapus permanen dari daftar pilihan.', { nama: deleting?.nama ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>
