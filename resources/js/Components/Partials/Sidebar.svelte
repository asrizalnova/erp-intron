
<script>
    import { page } from '@inertiajs/svelte';
    import SidebarItem from './SidebarItem.svelte';
    import Icon from '../UI/Icon.svelte';
    import { t, locale, gantiBahasa } from '../../lib/i18n.js';

    const bahasaAktif = locale();
    const pilihanBahasa = [
        { kode: 'id', label: 'ID', judul: 'Bahasa Indonesia' },
        { kode: 'ja', label: 'JP', judul: '日本語' },
    ];

    let {
        open = false,
        onclose = undefined,
        collapsed = false,
        ontogglecollapse = undefined
    } = $props();

    const navigation = $derived($page.props?.navigation ?? []);

    // Direktur & Manajer: menu sendiri sebagai daftar datar, lalu menu tiap
    // divisi dikumpulkan di bagian "Lihat sebagai divisi" (bisa dibuka-tutup).
    const GRUP_DIVISI = ['marketing-grup', 'hr-grup', 'administrasi-grup', 'akademik-grup', 'jobmatching-grup', 'finance-grup', 'ga-grup'];
    const isPimpinan = $derived(['direktur', 'manajer'].includes($page.props?.auth?.user?.role?.slug));
    const menuPimpinan = $derived(
        navigation
            .filter((item) => !GRUP_DIVISI.includes(item.slug))
            .flatMap((item) => (item.children?.length ? item.children : [item]))
            // Untuk pimpinan, Resume KPI berisi penilaian KPI staf: namanya "KPI Staff".
            .map((item) => (item.slug === 'kpi-resume' ? { ...item, name: 'KPI Staff' } : item)),
    );
    const menuDivisi = $derived(navigation.filter((item) => GRUP_DIVISI.includes(item.slug) && item.children?.length));
    const appName = $derived($page.props?.app?.name ?? 'ERP Intron');

    // Deteksi role Superadmin dari data user Inertia.
    const isSuperAdmin = $derived.by(() => {
        const user = $page.props?.auth?.user ?? {};

        const roles = Array.isArray(user.roles)
            ? user.roles
            : user.roles
                ? [user.roles]
                : [];

        const allRoles = [
            ...roles,
            ...(user.role ? [user.role] : []),
            ...(user.role_name ? [user.role_name] : [])
        ];

        const normalize = (value) =>
            String(value ?? '')
                .toLowerCase()
                .trim()
                .replace(/[\s_]+/g, '-');

        return (
            user.is_super_admin === true ||
            allRoles.some((role) => {
                const name =
                    typeof role === 'string'
                        ? role
                        : role?.slug ??
                          role?.name ??
                          role?.role_name ??
                          '';

                return ['super-admin', 'superadmin'].includes(
                    normalize(name)
                );
            })
        );
    });
</script>

{#if open}
    <button
        type="button"
        aria-label={t('Tutup menu')}
        class="fixed inset-0 z-30 h-full w-full cursor-default bg-slate-900/50 lg:hidden"
        onclick={() => onclose?.()}
    ></button>
{/if}

<aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col overflow-visible bg-sidebar-900 transition-[width,transform] duration-200 lg:translate-x-0 {collapsed ? 'lg:w-20' : 'lg:w-64'} {open
        ? 'translate-x-0'
        : '-translate-x-full'}"
>
    <!-- Header -->
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5 {collapsed ? 'lg:justify-center lg:px-2' : ''}">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white p-1">
            <img src="/images/logo-iga.png" alt="Logo Intron Global Academy" class="h-full w-full object-contain" />
        </span>

        {#if !collapsed}
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white">
                    {appName}
                </p>
                <p class="truncate text-[11px] text-slate-400">
                    Intron Global Indonesia
                </p>
            </div>
        {/if}

        <button
            type="button"
            aria-label={t('Tutup menu')}
            class="ml-auto rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white lg:hidden"
            onclick={() => onclose?.()}
        >
            <Icon name="close" size={18} />
        </button>
    </div>

    <!-- Tombol minimize / expand -->
    <button
        type="button"
        aria-label={collapsed ? t('Perbesar sidebar') : t('Kecilkan sidebar')}
        title={collapsed ? t('Perbesar sidebar') : t('Kecilkan sidebar')}
        class="absolute -right-3 top-[4.5rem] z-50 hidden h-7 w-7 items-center justify-center rounded-full border border-slate-700 bg-slate-800 text-slate-300 shadow-lg transition hover:bg-brand-600 hover:text-white lg:flex"
        onclick={() => ontogglecollapse?.()}
    >
        <Icon
            name={collapsed ? 'chevronRight' : 'chevronLeft'}
            size={15}
        />
    </button>

    <!-- Navigation -->
    <nav class="flex-1 overflow-x-hidden overflow-y-auto px-3 py-4">
        {#if !collapsed}
            <p class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                {t('Menu')}
            </p>
        {/if}

        {#if isPimpinan}
            <ul class="space-y-1">
                {#each menuPimpinan as item (item.id)}
                    <SidebarItem {item} onnavigate={() => onclose?.()} {collapsed} />
                {/each}
            </ul>

            {#if menuDivisi.length}
                {#if collapsed}
                    <div class="mx-2 my-3 border-t border-white/10"></div>
                {:else}
                    <p class="mt-5 mb-2 border-t border-white/10 px-3 pt-4 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        {t('Lihat sebagai divisi')}
                    </p>
                {/if}
                <ul class="space-y-1">
                    {#each menuDivisi as item (item.id)}
                        <!-- isSuperAdmin = tampil sebagai grup yang bisa dibuka-tutup -->
                        <SidebarItem {item} onnavigate={() => onclose?.()} isSuperAdmin={true} {collapsed} />
                    {/each}
                </ul>
            {/if}
        {:else}
        <ul class="space-y-1">
            {#each navigation as item, i (item.id)}
                <SidebarItem
                    {item}
                    sekat={!isSuperAdmin && !item.children?.length && i > 0 && navigation[i - 1].children?.length > 0}
                    onnavigate={() => onclose?.()}
                    {isSuperAdmin}
                    {collapsed}
                />
            {/each}
        </ul>
        {/if}

        {#if navigation.length === 0 && !collapsed}
            <p class="px-3 text-xs text-slate-400">
                {t('Belum ada menu yang bisa Anda akses. Hubungi administrator.')}
            </p>
        {/if}
    </nav>

    <!-- Footer -->
    <div class="shrink-0 border-t border-white/10 px-5 py-3 {collapsed ? 'lg:px-2 lg:text-center' : ''}">
        <!-- Pilihan bahasa -->
        <div
            role="group"
            aria-label={t('Bahasa')}
            class="mb-2 flex gap-1 rounded-lg bg-white/5 p-1 {collapsed ? 'lg:flex-col' : ''}"
        >
            {#each pilihanBahasa as b (b.kode)}
                <button
                    type="button"
                    title={b.judul}
                    aria-pressed={bahasaAktif === b.kode}
                    class="flex-1 rounded-md px-2 py-1 text-xs font-semibold transition {bahasaAktif === b.kode
                        ? 'bg-brand-600 text-white'
                        : 'text-slate-400 hover:bg-white/10 hover:text-white'}"
                    onclick={() => bahasaAktif !== b.kode && gantiBahasa(b.kode)}
                >
                    {b.label}
                </button>
            {/each}
        </div>

        {#if !collapsed}
            <p class="text-[11px] text-slate-500">
                ERP Internal v1.0
            </p>
        {:else}
            <span title="ERP Internal v1.0" class="text-[10px] text-slate-500">
                v1.0
            </span>
        {/if}
    </div>
</aside>
