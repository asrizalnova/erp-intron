<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { role, menus = [], actions: actionLabels = {}, permissions = {} } = $props();

    const actionKeys = Object.keys(actionLabels);
    const readOnly = $derived(role.is_superadmin || !can($page, 'master-roles', 'update'));

    const buildMatrix = () => {
        const result = {};

        for (const menu of menus) {
            const current = permissions[menu.id] ?? {};

            result[menu.id] = {};

            for (const action of actionKeys) {
                result[menu.id][action] = Boolean(current[action]);
            }
        }

        return result;
    };

    let matrix = $state(buildMatrix());
    let processing = $state(false);

    const cell = (menuId, action) => matrix[menuId]?.[action] ?? false;

    const setCell = (menuId, action, value) => {
        matrix[menuId][action] = value;

        // Aksi lain tidak masuk akal tanpa hak lihat.
        if (value && action !== 'view') {
            matrix[menuId].view = true;
        }

        // Mematikan hak lihat berarti mematikan seluruh aksi pada menu itu.
        if (!value && action === 'view') {
            for (const key of actionKeys) {
                matrix[menuId][key] = false;
            }
        }
    };

    const rowChecked = (menuId) => actionKeys.every((action) => cell(menuId, action));
    const rowPartial = (menuId) => !rowChecked(menuId) && actionKeys.some((action) => cell(menuId, action));
    const columnChecked = (action) => menus.every((menu) => cell(menu.id, action));

    const toggleRow = (menuId) => {
        const value = !rowChecked(menuId);

        for (const action of actionKeys) {
            matrix[menuId][action] = value;
        }
    };

    const toggleColumn = (action) => {
        const value = !columnChecked(action);

        for (const menu of menus) {
            setCell(menu.id, action, value);
        }
    };

    const toggleAll = () => {
        const value = !menus.every((menu) => rowChecked(menu.id));

        for (const menu of menus) {
            for (const action of actionKeys) {
                matrix[menu.id][action] = value;
            }
        }
    };

    const allowedMenuCount = $derived(menus.filter((menu) => cell(menu.id, 'view')).length);

    const submit = () => {
        router.put(
            `/master/role/${role.id}/hak-akses`,
            { permissions: $state.snapshot(matrix) },
            {
                preserveScroll: true,
                onStart: () => (processing = true),
                onFinish: () => (processing = false),
            },
        );
    };
</script>

<svelte:head>
    <title>{t('Hak Akses')} {role.name} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Hak Akses: :nama', { nama: role.name })}
    description={role.description ?? 'Tentukan menu dan aksi yang boleh diakses role ini.'}
>
    {#snippet actions()}
        <AppButton variant="secondary" href="/master/role" icon="chevronLeft">{t('Kembali')}</AppButton>

        {#if !readOnly}
            <AppButton icon="check" loading={processing} onclick={submit}>{t('Simpan Hak Akses')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<!-- Ringkasan role -->
<div class="mb-5 grid gap-4 sm:grid-cols-3">
    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500">{t('Slug Role')}</p>
        <code class="mt-1 inline-block rounded bg-slate-100 px-2 py-0.5 text-sm text-slate-700">{role.slug}</code>
    </div>

    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500">{t('Jumlah Pengguna')}</p>
        <p class="mt-1 text-sm font-semibold text-slate-800">{t(':n orang', { n: role.users_count })}</p>
    </div>

    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500">{t('Menu Bisa Dilihat')}</p>
        <p class="mt-1 text-sm font-semibold text-slate-800">{t(':a dari :b menu', { a: allowedMenuCount, b: menus.length })}</p>
    </div>
</div>

{#if role.is_superadmin}
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3">
        <Icon name="info" size={18} class="mt-0.5 text-brand-600" />
        <p class="text-sm text-brand-800">
            {t('Role superadmin otomatis memiliki akses penuh ke seluruh menu, termasuk menu yang dibuat di kemudian hari, sehingga tidak perlu diatur manual.')}
        </p>
    </div>
{/if}

<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{t('Matriks Hak Akses')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {t('Centang aksi yang diizinkan. Menu bertanda grup hanya pembungkus, tampil otomatis bila ada sub menu yang bisa diakses.')}
            </p>
        </div>

        {#if !readOnly}
            <AppButton variant="secondary" size="sm" onclick={toggleAll}>{t('Centang / Hapus Semua')}</AppButton>
        {/if}
    </div>

    <!-- Tabel menggulir di dalam kotaknya sendiri supaya header kolom bisa sticky. -->
    <div class="max-h-[70vh] overflow-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="sticky top-0 z-10 bg-slate-50 shadow-sm">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Menu')}</th>

                    {#each actionKeys as action (action)}
                        <th class="px-3 py-3 text-center text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <button
                                type="button"
                                class="inline-flex flex-col items-center gap-1"
                                disabled={readOnly}
                                onclick={() => toggleColumn(action)}
                            >
                                <span>{t(actionLabels[action])}</span>
                                {#if !readOnly}
                                    <span class="text-[10px] font-normal text-brand-600 normal-case">
                                        {columnChecked(action) ? t('hapus') : t('semua')}
                                    </span>
                                {/if}
                            </button>
                        </th>
                    {/each}

                    <th class="px-3 py-3 text-center text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Baris')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each menus as menu (menu.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2" style="padding-left: {menu.depth * 18}px">
                                {#if menu.icon}
                                    <Icon name={menu.icon} size={16} class="text-slate-400" />
                                {/if}

                                <div class="min-w-0">
                                    <p class="flex items-center gap-2 font-medium text-slate-800">
                                        {t(menu.name)}
                                        {#if menu.is_group}<Badge variant="slate">{t('grup')}</Badge>{/if}
                                        {#if !menu.is_active}<Badge variant="amber">{t('non-aktif')}</Badge>{/if}
                                    </p>
                                    <code class="text-[11px] text-slate-400">{menu.slug}</code>
                                </div>
                            </div>
                        </td>

                        {#each actionKeys as action (action)}
                            <td class="px-3 py-3 text-center">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 disabled:opacity-50"
                                    checked={cell(menu.id, action)}
                                    disabled={readOnly}
                                    aria-label={`${actionLabels[action]} ${menu.name}`}
                                    onchange={(event) => setCell(menu.id, action, event.currentTarget.checked)}
                                />
                            </td>
                        {/each}

                        <td class="px-3 py-3 text-center">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium transition {rowChecked(
                                    menu.id,
                                )
                                    ? 'bg-brand-50 text-brand-700'
                                    : rowPartial(menu.id)
                                      ? 'bg-amber-50 text-amber-700'
                                      : 'text-slate-500 hover:bg-slate-100'}"
                                disabled={readOnly}
                                onclick={() => toggleRow(menu.id)}
                            >
                                <Icon name="check" size={13} />
                                {rowChecked(menu.id) ? t('Penuh') : rowPartial(menu.id) ? t('Sebagian') : t('Kosong')}
                            </button>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if !readOnly}
        <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3">
            <p class="text-xs text-slate-500">
                {t('Perubahan hak akses langsung berlaku untuk semua pengguna dengan role ini.')}
            </p>

            <AppButton icon="check" loading={processing} onclick={submit}>{t('Simpan Hak Akses')}</AppButton>
        </div>
    {/if}
</div>
