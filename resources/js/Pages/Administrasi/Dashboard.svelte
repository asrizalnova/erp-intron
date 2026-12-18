<script>
    import { inertia, page } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import DonutChart from '../../Components/Charts/DonutChart.svelte';
    import BarList from '../../Components/Charts/BarList.svelte';
    import { can } from '../../lib/permissions.js';
    import { t } from '../../lib/i18n.js';

    let { ringkasan = {}, status = [], dokumen = [], per_batch = [], kurang = [], paspor = [], bulan_paspor = 6 } = $props();

    const bolehBuka = $derived(can($page, 'administrasi'));
    const persen = (a, b) => (b > 0 ? Math.round((a / b) * 100) : 0);
</script>

<svelte:head>
    <title>{t('Dashboard Administrasi')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Dashboard Administrasi" description="Kelengkapan dokumen siswa yang sudah lulus psikotes.">
    {#if bolehBuka}
        <a href="/administrasi/kelengkapan" use:inertia class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-brand-700">
            <Icon name="folder" size={16} /> {t('Kelengkapan Data Siswa')}
        </a>
    {/if}
</PageHeader>

{#snippet kpi(label, nilai, ket, icon, warna = 'text-slate-900')}
    <div class="card p-4">
        <div class="flex items-start justify-between">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t(label)}</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><Icon name={icon} size={16} /></span>
        </div>
        <p class="mt-1 text-3xl font-semibold tracking-tight tabular-nums {warna}">{nilai}</p>
        <p class="mt-1 text-xs text-slate-500">{ket}</p>
    </div>
{/snippet}

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    {@render kpi('Siswa lulus psikotes', ringkasan.total ?? 0, t('Wajib melengkapi dokumen'), 'users')}
    {@render kpi('Dokumen lengkap', ringkasan.lengkap ?? 0, t(':persen% dari semua siswa', { persen: ringkasan.persen ?? 0 }), 'fileCheck', 'text-emerald-600')}
    {@render kpi('Belum lengkap', (ringkasan.belum_lengkap ?? 0) + (ringkasan.belum_didata ?? 0), t(':n belum didata sama sekali', { n: ringkasan.belum_didata ?? 0 }), 'alert', (ringkasan.belum_lengkap ?? 0) + (ringkasan.belum_didata ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900')}
    {@render kpi('Paspor segera habis', ringkasan.paspor ?? 0, t('Habis dalam :n bulan atau sudah lewat', { n: bulan_paspor }), 'idCard', (ringkasan.paspor ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900')}
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="card p-5">
        <h2 class="mb-3 text-sm font-semibold text-slate-700">{t('Status kelengkapan')}</h2>
        <DonutChart items={status} />
        <p class="mt-3 text-xs text-slate-500">{t('Ijazah dititipkan ke LPK')}: <span class="font-semibold text-slate-700">{ringkasan.titip_ijazah ?? 0}</span></p>
    </section>

    <section class="card p-5">
        <h2 class="mb-3 text-sm font-semibold text-slate-700">{t('Dokumen sudah diterima')}</h2>
        <BarList items={dokumen} format={(v) => `${v} / ${ringkasan.total ?? 0}`} />
    </section>

    <section class="card p-5">
        <h2 class="mb-3 text-sm font-semibold text-slate-700">{t('Kelengkapan per batch')}</h2>
        {#if per_batch.length === 0}
            <p class="py-6 text-center text-sm text-slate-500">{t('Belum ada data untuk ditampilkan.')}</p>
        {:else}
            <ul class="space-y-3">
                {#each per_batch as b (b.label)}
                    <li>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="truncate text-slate-700">{b.label}</span>
                            <span class="tabular-nums text-slate-500"><span class="font-semibold text-slate-900">{b.jumlah}</span> / {b.total} {t('lengkap')}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {persen(b.jumlah, b.total)}%"></div>
                        </div>
                    </li>
                {/each}
            </ul>
        {/if}
    </section>

    <section class="card p-5">
        <h2 class="mb-3 text-sm font-semibold text-slate-700">{t('Paspor segera habis')}</h2>
        {#if paspor.length === 0}
            <p class="py-6 text-center text-sm text-slate-500">{t('Tidak ada paspor yang habis dalam :n bulan.', { n: bulan_paspor })}</p>
        {:else}
            <ul class="divide-y divide-slate-100">
                {#each paspor as p (p.nama + p.tanggal)}
                    <li class="flex items-center justify-between gap-3 py-2 text-sm">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-800">{p.nama}</span>
                            <span class="text-xs text-slate-500">{p.batch || '-'}</span>
                        </span>
                        <span class="shrink-0 text-xs font-semibold {p.lewat ? 'text-rose-600' : 'text-amber-600'}">{p.lewat ? t('Sudah habis') : t('Habis')} {p.tanggal}</span>
                    </li>
                {/each}
            </ul>
        {/if}
    </section>
</div>

<section class="card mt-5 overflow-hidden">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
        <h2 class="text-sm font-semibold text-slate-700">{t('Siswa yang dokumennya belum lengkap')}</h2>
        {#if bolehBuka}<a href="/administrasi/kelengkapan?kelengkapan=belum" use:inertia class="text-xs font-medium text-brand-600 hover:underline">{t('Lihat semua')} →</a>{/if}
    </div>
    {#if kurang.length === 0}
        <p class="px-5 py-8 text-center text-sm text-slate-500">{t('Semua siswa sudah lengkap dokumennya.')}</p>
    {:else}
        <ul class="divide-y divide-slate-100">
            {#each kurang as s (s.id)}
                <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-2.5 text-sm">
                    <span class="min-w-0">
                        <span class="font-medium text-slate-800">{s.nama}</span>
                        <span class="ml-1 text-xs text-slate-500">{s.batch || ''}</span>
                    </span>
                    <span class="flex flex-wrap gap-1">
                        {#if !s.didata}
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{t('Belum didata')}</span>
                        {/if}
                        {#each s.kurang as d (d)}
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-amber-200">{t(d)}</span>
                        {/each}
                    </span>
                </li>
            {/each}
        </ul>
    {/if}
</section>
