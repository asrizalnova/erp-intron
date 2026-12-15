<script>
    import { inertia, page } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import StatCard from '../../Components/UI/StatCard.svelte';
    import Badge from '../../Components/UI/Badge.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import DonutChart from '../../Components/Charts/DonutChart.svelte';
    import BarList from '../../Components/Charts/BarList.svelte';
    import { SERIES } from '../../Components/Charts/palette.js';
    import { can } from '../../lib/permissions.js';
    import { t } from '../../lib/i18n.js';

    let {
        ringkasan = {},
        status_siswa = [],
        program = [],
        level_kelas = [],
        siswa_per_kelas = [],
        beban_sensei = [],
        kelas_aktif = [],
        saya = null,
    } = $props();

    const warnaKelas = (s) => ({ Berjalan: 'green', Persiapan: 'amber' })[s] ?? 'slate';
</script>

<svelte:head>
    <title>{t('Dashboard Akademik')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Dashboard Akademik" description="Ringkasan siswa pelatihan, kelas yang berjalan, dan sensei pengajar." />

{#if saya}
    <div class="card mb-5 border-brand-200 bg-gradient-to-r from-brand-50 to-white p-5">
        <div class="flex flex-wrap items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-600 text-white"><Icon name="chalkboard" size={18} /></span>
            <div class="flex-1">
                <p class="font-semibold text-slate-900">{t('Kelas Saya')} · {saya.nama}</p>
                <p class="text-xs text-slate-500">{t('Kelas berjalan & persiapan yang Anda ajar')}</p>
            </div>
        </div>
        {#if saya.kelas.length}
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {#each saya.kelas as k (k.id)}
                    <a href={`/akademik/siswa?kelas=${k.id}`} use:inertia class="rounded-xl border border-slate-200 bg-white p-4 transition hover:border-brand-300 hover:shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-medium text-slate-800">{k.nama_kelas}</p>
                            <Badge variant={warnaKelas(k.status)} dot>{t(k.status)}</Badge>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">{k.level} · {t(':n siswa', { n: k.siswa })}</p>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-500" style="width:{k.persen}%"></div></div>
                        <p class="mt-1 text-xs text-slate-400">{k.periode} · {k.persen}%</p>
                    </a>
                {/each}
            </div>
        {:else}
            <p class="mt-3 text-sm text-slate-500">{t('Belum ada kelas aktif yang Anda ajar.')}</p>
        {/if}
    </div>
{/if}

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <StatCard label="Siswa Pelatihan" value={ringkasan.siswa_pelatihan} icon="graduation" tone="brand" hint={t('dari :n siswa', { n: ringkasan.siswa_total ?? 0 })} />
    <StatCard label="Menunggu Kelas" value={ringkasan.siswa_menunggu} icon="history" tone="amber" hint={t('lulus psikotes, belum masuk kelas')} />
    <StatCard label="Kelas Berjalan" value={ringkasan.kelas_berjalan} icon="layers" tone="green" hint={t(':n kelas persiapan', { n: ringkasan.kelas_persiapan ?? 0 })} />
    <StatCard label="Sensei Aktif" value={ringkasan.sensei_aktif} icon="chalkboard" tone="sky" hint={t(':n siswa lulus pelatihan', { n: ringkasan.siswa_lulus ?? 0 })} />
</div>

{#if ringkasan.siswa_menunggu > 0 && can($page, 'akademik-siswa', 'update')}
    <a href="/akademik/siswa?kelas=tanpa" use:inertia class="card mt-4 flex items-center gap-3 border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 transition hover:bg-amber-100">
        <Icon name="alert" size={16} />
        <span class="flex-1">{t(':n siswa sudah lulus psikotes tapi belum punya kelas.', { n: ringkasan.siswa_menunggu })}</span>
        <span class="flex items-center gap-1 font-medium">{t('Tempatkan sekarang')} <Icon name="chevronRight" size={14} /></span>
    </a>
{/if}

<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">{t('Status Pelatihan Siswa')}</h2></div>
        <div class="p-5"><DonutChart items={status_siswa} centerLabel="Siswa" emptyText="Belum ada siswa." /></div>
    </div>
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">{t('Siswa per Program')}</h2></div>
        <div class="p-5"><DonutChart items={program} centerLabel="Siswa" emptyText="Belum ada siswa." /></div>
    </div>
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Level Kelas Aktif')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Kelas berjalan & persiapan')}</p>
        </div>
        <div class="p-5"><DonutChart items={level_kelas} centerLabel="Kelas" emptyText="Belum ada kelas aktif." /></div>
    </div>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">{t('Jumlah Siswa per Kelas')}</h2></div>
        <div class="p-5"><BarList items={siswa_per_kelas} color={SERIES[0]} emptyText="Belum ada kelas aktif." /></div>
    </div>
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Beban Mengajar Sensei')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Jumlah siswa di kelas aktif yang diajar')}</p>
        </div>
        <div class="p-5"><BarList items={beban_sensei} color={SERIES[2]} emptyText="Belum ada sensei aktif." /></div>
    </div>
</div>

<div class="card mt-5">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <h2 class="text-sm font-semibold text-slate-900">{t('Kelas Aktif')}</h2>
        {#if can($page, 'akademik-kelas')}
            <a href="/akademik/kelas" use:inertia class="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700">{t('Lihat semua')} <Icon name="chevronRight" size={14} /></a>
        {/if}
    </div>
    <ul class="divide-y divide-slate-100">
        {#each kelas_aktif as k (k.id)}
            <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-slate-800">{k.nama_kelas}</p>
                    <p class="text-xs text-slate-500">{k.level} · {k.pengajar} · {k.periode}</p>
                </div>
                <div class="flex w-40 items-center gap-2">
                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-500" style="width:{k.persen}%"></div></div>
                    <span class="w-9 text-right text-xs text-slate-500 tabular-nums">{k.persen}%</span>
                </div>
                <span class="w-20 text-right text-xs text-slate-600">{t(':n siswa', { n: k.siswa })}</span>
                <Badge variant={warnaKelas(k.status)} dot>{t(k.status)}</Badge>
            </li>
        {:else}
            <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Belum ada kelas aktif.')}</li>
        {/each}
    </ul>
</div>
