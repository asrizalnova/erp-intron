<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import MenuFormModal from '../../../Components/Forms/MenuFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import { t } from '../../../lib/i18n.js';

    let { menus = [], parentOptions = [], routeOptions = [] } = $props();

    const MENU = 'master-menus';

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const openCreate = () => {
        editing = null;
        showForm = true;
    };

    const openEdit = (menu) => {
        editing = menu;
        showForm = true;
    };

    const destroy = () => {
        processing = true;

        router.delete(`/master/menu/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Menu Aplikasi')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Menu Aplikasi')}
    description="Daftar menu yang muncul di sidebar dan bisa diatur hak aksesnya per role."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah Menu')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="mb-5 flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
    <Icon name="info" size={18} class="mt-0.5 shrink-0 text-brand-600" />
    <div class="text-sm text-slate-600">
        <p class="font-medium text-slate-800">{t('Cara menambah modul baru')}</p>
        <p class="mt-0.5">
            {t('Buat controller dan route-nya di')} <code class="rounded bg-slate-100 px-1 text-xs">routes/web.php</code>
            {t('dengan middleware')}
            <code class="rounded bg-slate-100 px-1 text-xs">{'permission:{slug},{aksi}'}</code>{t(', daftarkan menunya di sini, lalu atur hak aksesnya di halaman Role.')}
        </p>
    </div>
</div>

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Menu')}</th>
                    <th class="px-4 py-3">{t('Slug')}</th>
                    <th class="px-4 py-3">{t('Route')}</th>
                    <th class="px-4 py-3">{t('Urutan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each menus as menu (menu.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2" style="padding-left: {menu.depth * 20}px">
                                <Icon name={menu.icon ?? 'folder'} size={17} class="text-slate-400" />

                                <div class="min-w-0">
                                    <p class="flex items-center gap-2 font-medium text-slate-800">
                                        {menu.name}
                                        {#if menu.is_group}<Badge variant="slate">{t('grup')}</Badge>{/if}
                                    </p>
                                    {#if menu.description}
                                        <p class="truncate text-xs text-slate-500">{menu.description}</p>
                                    {/if}
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">{menu.slug}</code>
                        </td>

                        <td class="px-4 py-3 text-xs text-slate-500">{menu.route ?? '-'}</td>
                        <td class="px-4 py-3 text-slate-600">{menu.sort_order}</td>

                        <td class="px-4 py-3">
                            <Badge variant={menu.is_active ? 'green' : 'amber'} dot>
                                {menu.is_active ? t('Aktif') : t('Non-aktif')}
                            </Badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah menu')}
                                        onclick={() => openEdit(menu)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus menu')}
                                        onclick={() => (deleting = menu)}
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
        </ScrollableTable>

    {#if menus.length === 0}
        <EmptyState
            icon="list"
            title="Belum ada menu"
            description="Tambahkan menu pertama untuk mulai mengatur hak akses."
        />
    {/if}
</div>

<MenuFormModal
    show={showForm}
    menu={editing}
    {parentOptions}
    {routeOptions}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title={t('Hapus menu')}
    message={t('Menu :nama dan seluruh pengaturan hak aksesnya akan dihapus.', { nama: deleting?.name ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>
