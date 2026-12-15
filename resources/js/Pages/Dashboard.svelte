<script>
    import { inertia, page } from '@inertiajs/svelte';
    import PageHeader from '../Components/UI/PageHeader.svelte';
    import StatCard from '../Components/UI/StatCard.svelte';
    import Badge from '../Components/UI/Badge.svelte';
    import Icon from '../Components/UI/Icon.svelte';
    import DonutChart from '../Components/Charts/DonutChart.svelte';
    import BarList from '../Components/Charts/BarList.svelte';
    import TrendChart from '../Components/Charts/TrendChart.svelte';
    import { SERIES } from '../Components/Charts/palette.js';
    import { can } from '../lib/permissions.js';
    import { t } from '../lib/i18n.js';

    let {
        canSeeSystem = true,
        shortcuts = [],
        stats = {},
        divisionBreakdown = [],
        roleBreakdown = [],
        recentUsers = [],
        recentLogs = [],
        aktivitasHarian = [],
        aktivitasModul = [],
        aktivitasJenis = [],
        me = {},
    } = $props();

    const user = $derived($page.props?.auth?.user ?? null);
    const firstName = $derived(user?.name?.split(' ')[0] ?? t('Pengguna'));

    const divisi = $derived(divisionBreakdown.map((d) => ({ label: d.name, jumlah: d.users_count })));
    const role = $derived(roleBreakdown.map((r) => ({ label: r.name, jumlah: r.users_count })));
    const userNonaktif = $derived(Math.max(0, (stats.users ?? 0) - (stats.users_active ?? 0)));
    const totalAktivitas = $derived(aktivitasHarian.reduce((n, d) => n + d.jumlah, 0));

    // Kelompokkan pintasan per grup menu supaya mudah dicari.
    const grupPintasan = $derived.by(() => {
        const peta = new Map();
        for (const item of shortcuts) {
            const g = item.group ?? 'Umum';
            if (!peta.has(g)) peta.set(g, []);
            peta.get(g).push(item);
        }
        return [...peta.entries()];
    });

    const eventTone = (event) =>
        ({
            created: 'green',
            updated: 'sky',
            deleted: 'red',
            login: 'brand',
            logout: 'slate',
            approved: 'green',
            rejected: 'red',
            exported: 'amber',
        })[event] ?? 'slate';
</script>

<svelte:head>
    <title>{t('Dashboard')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Selamat datang, :nama', { nama: firstName })}
    description={me.last_login_at ? t('Login terakhir Anda: :waktu', { waktu: me.last_login_at }) : t('Selamat bekerja hari ini.')}
/>

{#if !canSeeSystem}
    <!-- User non-admin: menu yang boleh dibuka, dikelompokkan per modul -->
    <div class="card mb-5 flex flex-wrap items-center gap-4 p-5">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-lg font-semibold text-brand-600">
            {firstName.charAt(0)}
        </span>
        <div class="min-w-0 flex-1">
            <p class="font-semibold text-slate-900">{user?.name}</p>
            <p class="text-sm text-slate-500">
                {user?.division?.name ? `${t('Divisi :nama', { nama: user.division.name })} · ` : ''}{t('sesuai hak akses role :role', { role: user?.role?.name ?? '-' })}
            </p>
        </div>
        <Badge variant="brand">{t(':n menu tersedia', { n: shortcuts.length })}</Badge>
    </div>

    {#if shortcuts.length}
        <div class="space-y-5">
            {#each grupPintasan as [grup, items] (grup)}
                <div>
                    <p class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">{t(grup)}</p>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {#each items as item (item.url)}
                            <a
                                href={item.url}
                                use:inertia
                                class="card flex items-center gap-3 px-4 py-3 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                    <Icon name={item.icon ?? 'folder'} size={18} />
                                </span>
                                <span class="min-w-0 flex-1 truncate text-sm font-medium text-slate-800">{t(item.name)}</span>
                                <Icon name="chevronRight" size={16} class="text-slate-300" />
                            </a>
                        {/each}
                    </div>
                </div>
            {/each}
        </div>
    {:else}
        <p class="card px-5 py-8 text-center text-sm text-slate-500">
            {t('Belum ada menu yang diberikan untuk role Anda. Hubungi admin untuk mengatur hak akses.')}
        </p>
    {/if}
{:else}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total Pengguna" value={stats.users} icon="users" tone="brand" hint={t(':n akun aktif', { n: stats.users_active })} />
        <StatCard label="Role" value={stats.roles} icon="shield" tone="sky" hint="Termasuk role custom" />
        <StatCard label="Divisi" value={stats.divisions} icon="building" tone="green" hint="Departemen terdaftar" />
        <StatCard label="Menu Aplikasi" value={stats.menus} icon="list" tone="amber" hint="Bisa diatur hak aksesnya" />
    </div>

    {#if can($page, 'master-activity-logs')}
        <div class="card mt-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">{t('Aktivitas Sistem (14 hari terakhir)')}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{t(':n aktivitas tercatat', { n: totalAktivitas })}</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{SERIES[0]}"></span>{t('Semua aktivitas')}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:{SERIES[1]}"></span>{t('Login')}</span>
                </div>
            </div>
            <div class="px-3 py-3 sm:px-5">
                <TrendChart items={aktivitasHarian} barLabel="Semua aktivitas" lineLabel="Login" ariaLabel="Tren aktivitas harian" />
            </div>
        </div>
    {/if}

    <div class="mt-5 grid gap-5 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">{t('Sebaran Pengguna per Divisi')}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{t('Jumlah akun aktif maupun non-aktif di setiap divisi')}</p>
            </div>
            <div class="p-5"><BarList items={divisi} color={SERIES[0]} emptyText="Belum ada data divisi." /></div>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">{t('Status Akun')}</h2>
            </div>
            <div class="p-5">
                <DonutChart
                    items={[
                        { label: 'Aktif', jumlah: stats.users_active ?? 0 },
                        { label: 'Non-aktif', jumlah: userNonaktif },
                    ]}
                    centerLabel="Akun"
                />
            </div>
        </div>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-3">
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">{t('Komposisi Role')}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{t('Role yang paling banyak dipakai')}</p>
            </div>
            <div class="p-5"><DonutChart items={role} centerLabel="Pengguna" /></div>
        </div>

        {#if can($page, 'master-activity-logs')}
            <div class="card">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{t('Modul Paling Sibuk')}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{t('30 hari terakhir, di luar login/logout')}</p>
                </div>
                <div class="p-5"><BarList items={aktivitasModul} color={SERIES[2]} /></div>
            </div>

            <div class="card">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{t('Jenis Aktivitas')}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{t('30 hari terakhir')}</p>
                </div>
                <div class="p-5"><DonutChart items={aktivitasJenis} centerLabel="Aktivitas" /></div>
            </div>
        {/if}
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        {#if can($page, 'master-users')}
            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{t('Pengguna Terbaru')}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{t('5 akun yang paling baru dibuat')}</p>
                    </div>
                    <a href="/master/pengguna" use:inertia class="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700">
                        {t('Lihat semua')} <Icon name="chevronRight" size={14} />
                    </a>
                </div>

                <ul class="divide-y divide-slate-100">
                    {#each recentUsers as item (item.id)}
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">
                                {item.initials}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-800">{item.name}</p>
                                <p class="truncate text-xs text-slate-500">
                                    {item.role?.name ?? t('Tanpa role')} &middot; {item.division?.name ?? t('Tanpa divisi')}
                                </p>
                            </div>
                            <Badge variant={item.is_active ? 'green' : 'red'} dot>
                                {item.is_active ? t('Aktif') : t('Non-aktif')}
                            </Badge>
                        </li>
                    {:else}
                        <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Belum ada pengguna.')}</li>
                    {/each}
                </ul>
            </div>
        {/if}

        {#if can($page, 'master-activity-logs')}
            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{t('Aktivitas Terakhir')}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{t('Rekam jejak perubahan data')}</p>
                    </div>
                    <a href="/master/log-aktivitas" use:inertia class="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700">
                        {t('Lihat semua')} <Icon name="chevronRight" size={14} />
                    </a>
                </div>

                <ul class="divide-y divide-slate-100">
                    {#each recentLogs as log (log.id)}
                        <li class="flex items-start gap-3 px-5 py-3">
                            <Icon name="history" size={16} class="mt-0.5 text-slate-400" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-800">{log.description}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{log.user_name} &middot; {log.created_at}</p>
                            </div>
                            <Badge variant={eventTone(log.event)}>{t(log.event)}</Badge>
                        </li>
                    {:else}
                        <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Belum ada aktivitas tercatat.')}</li>
                    {/each}
                </ul>
            </div>
        {/if}
    </div>
{/if}
