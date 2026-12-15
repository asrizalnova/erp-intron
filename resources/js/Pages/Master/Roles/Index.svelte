<script>
    import { inertia, page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import RoleFormModal from '../../../Components/Forms/RoleFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { roles, filters: initialFilters = {} } = $props();

    const MENU = 'master-roles';

    const filters = createFilters('/master/role', { search: initialFilters.search ?? '' }, ['roles']);

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const openCreate = () => {
        editing = null;
        showForm = true;
    };

    const openEdit = (role) => {
        editing = role;
        showForm = true;
    };

    const destroy = () => {
        processing = true;

        router.delete(`/master/role/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Role & Hak Akses')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Role & Hak Akses')}
    description="Buat role sesuai struktur organisasi, lalu tentukan menu dan aksi yang boleh diakses."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah Role')}</AppButton>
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
                placeholder="Cari nama role atau slug..."
                class="pl-9"
            />
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Role')}</th>
                    <th class="px-4 py-3">{t('Slug')}</th>
                    <th class="px-4 py-3">{t('Pengguna')}</th>
                    <th class="px-4 py-3">{t('Menu Diizinkan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each roles.data as role (role.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="flex items-center gap-2 font-medium text-slate-800">
                                {role.name}
                                {#if role.is_locked}
                                    <Icon name="lock" size={13} class="text-slate-400" />
                                {/if}
                            </p>
                            <p class="truncate text-xs text-slate-500">{role.description ?? t('Tanpa keterangan')}</p>
                        </td>

                        <td class="px-4 py-3">
                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">{role.slug}</code>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{t(':n orang', { n: role.users_count ?? 0 })}</td>

                        <td class="px-4 py-3">
                            {#if role.is_superadmin}
                                <Badge variant="brand">{t('Akses penuh')}</Badge>
                            {:else}
                                <span class="text-slate-600">{t(':n menu', { n: role.menus_count ?? 0 })}</span>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <Badge variant={role.is_active ? 'green' : 'red'} dot>
                                {role.is_active ? t('Aktif') : t('Non-aktif')}
                            </Badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <a
                                    href={`/master/role/${role.id}/hak-akses`}
                                    use:inertia
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-2.5 py-1.5 text-xs font-medium text-brand-700 transition hover:bg-brand-100"
                                >
                                    <Icon name="shield" size={14} />
                                    {t('Hak Akses')}
                                </a>

                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah role')}
                                        onclick={() => openEdit(role)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete') && !role.is_locked}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus role')}
                                        onclick={() => (deleting = role)}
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

    {#if roles.data.length === 0}
        <EmptyState
            icon="shield"
            title="Role tidak ditemukan"
            description={filters.hasActive ? 'Coba kata kunci lain.' : 'Belum ada role yang dibuat.'}
        />
    {/if}

    <Pagination paginator={roles} />
</div>

<RoleFormModal show={showForm} role={editing} onclose={() => (showForm = false)} />

<ConfirmDialog
    show={Boolean(deleting)}
    title={t('Hapus role')}
    message={t('Role :nama beserta pengaturan hak aksesnya akan dihapus. Role yang masih dipakai pengguna tidak bisa dihapus.', { nama: deleting?.name ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>
