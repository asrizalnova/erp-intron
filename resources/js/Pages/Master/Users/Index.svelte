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
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import UserFormModal from '../../../Components/Forms/UserFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { users, filters: initialFilters = {}, roles = [], divisions = [], jabatan = [], atasan = [] } = $props();

    const MENU = 'master-users';

    const filters = createFilters(
        '/master/pengguna',
        {
            search: initialFilters.search ?? '',
            role_id: initialFilters.role_id ?? '',
            division_id: initialFilters.division_id ?? '',
            status: initialFilters.status ?? '',
        },
        ['users'],
    );

    const roleOptions = $derived(roles.map((role) => ({ value: role.id, label: role.name })));
    const divisionOptions = $derived(divisions.map((division) => ({ value: division.id, label: division.name })));

    const statusOptions = [
        { value: 'active', label: 'Aktif' },
        { value: 'inactive', label: 'Non-aktif' },
    ];

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let resetting = $state(null);
    let processing = $state(false);

    const openCreate = () => {
        editing = null;
        showForm = true;
    };

    const openEdit = (user) => {
        editing = user;
        showForm = true;
    };

    const destroy = () => {
        processing = true;

        router.delete(`/master/pengguna/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const resetPassword = () => {
        processing = true;

        router.patch(`/master/pengguna/${resetting.id}/reset-password`, {}, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                resetting = null;
            },
        });
    };

    const toggleStatus = (user) => {
        router.patch(`/master/pengguna/${user.id}/status`, {}, { preserveScroll: true });
    };
</script>

<svelte:head>
    <title>{t('Pengguna')} - ERP Intron</title>
</svelte:head>

<PageHeader title={t('Pengguna')} description={t('Kelola akun pengguna beserta role dan divisinya.')}>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah Pengguna')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card overflow-hidden">
    <!-- Filter -->
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="relative lg:col-span-2">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput
                value={filters.values.search}
                oninput={(value) => filters.set('search', value)}
                placeholder="Cari nama, email, nomor induk..."
                class="pl-9"
            />
        </div>

        <SelectInput
            value={filters.values.role_id}
            options={roleOptions}
            placeholder="Semua role"
            onchange={(value) => filters.set('role_id', value)}
        />

        <SelectInput
            value={filters.values.division_id}
            options={divisionOptions}
            placeholder="Semua divisi"
            onchange={(value) => filters.set('division_id', value)}
        />

        <div class="flex gap-2">
            <SelectInput
                value={filters.values.status}
                options={statusOptions}
                placeholder="Semua status"
                onchange={(value) => filters.set('status', value)}
            />

            {#if filters.hasActive}
                <AppButton variant="ghost" icon="close" title={t('Reset filter')} onclick={() => filters.reset()} />
            {/if}
        </div>
    </div>

    <!-- Tabel -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Pengguna')}</th>
                    <th class="px-4 py-3">{t('Role')}</th>
                    <th class="px-4 py-3">{t('Divisi')}</th>
                    <th class="px-4 py-3">{t('Jabatan')}</th>
                    <th class="px-4 py-3">{t('Atasan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3">{t('Login Terakhir')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each users.data as user (user.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">
                                    {user.initials}
                                </span>

                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-800">{user.name}</p>
                                    <p class="truncate text-xs text-slate-500">{user.email}</p>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <Badge variant={user.role?.is_superadmin ? 'brand' : 'slate'}>
                                {user.role?.name ?? '-'}
                            </Badge>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{user.division?.name ?? '-'}</td>

                        <td class="px-4 py-3">
                            {#if user.jabatan_nama}
                                <span class="text-slate-600">{user.jabatan_nama}</span>
                            {:else}
                                <!-- Jabatan kosong bikin KPI orang ini tidak bisa dibuat,
                                     jadi ditandai, bukan sekadar ditampilkan strip. -->
                                <Badge variant="amber">{t('Belum diisi')}</Badge>
                            {/if}
                        </td>

                        <td class="px-4 py-3 text-slate-600">{user.atasan_nama ?? '-'}</td>

                        <td class="px-4 py-3">
                            <Badge variant={user.is_active ? 'green' : 'red'} dot>
                                {user.is_active ? t('Aktif') : t('Non-aktif')}
                            </Badge>
                        </td>

                        <td class="px-4 py-3 text-xs text-slate-500">{user.last_login_at ?? t('Belum pernah')}</td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title={user.is_active ? t('Non-aktifkan akun') : t('Aktifkan akun')}
                                        onclick={() => toggleStatus(user)}
                                    >
                                        <Icon name="power" size={16} />
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title={t('Reset password')}
                                        onclick={() => (resetting = user)}
                                    >
                                        <Icon name="key" size={16} />
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah data')}
                                        onclick={() => openEdit(user)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus')}
                                        onclick={() => (deleting = user)}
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

    {#if users.data.length === 0}
        <EmptyState
            icon="users"
            title="Pengguna tidak ditemukan"
            description={filters.hasActive
                ? 'Coba ubah kata kunci atau reset filter pencarian.'
                : 'Belum ada pengguna yang terdaftar.'}
        >
            {#if filters.hasActive}
                <AppButton variant="secondary" icon="refresh" onclick={() => filters.reset()}>{t('Reset Filter')}</AppButton>
            {/if}
        </EmptyState>
    {/if}

    <Pagination paginator={users} />
</div>

<UserFormModal
    show={showForm}
    user={editing}
    {roles}
    {divisions}
    {jabatan}
    {atasan}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus pengguna"
    message={t('Akun :nama akan dihapus dari sistem. Data lama tetap tersimpan di log aktivitas.', { nama: deleting?.name ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>

<ConfirmDialog
    show={Boolean(resetting)}
    variant="warning"
    title={t('Reset password')}
    message={t('Password :nama akan diganti dengan password acak yang ditampilkan setelah proses selesai.', { nama: resetting?.name ?? '' })}
    confirmLabel="Reset sekarang"
    {processing}
    onconfirm={resetPassword}
    onclose={() => (resetting = null)}
/>