<script>
    import { inertia, page, router } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import AppButton from '../../Components/UI/AppButton.svelte';
    import Badge from '../../Components/UI/Badge.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import SelectInput from '../../Components/UI/SelectInput.svelte';
    import TextInput from '../../Components/UI/TextInput.svelte';
    import DonutChart from '../../Components/Charts/DonutChart.svelte';
    import BarList from '../../Components/Charts/BarList.svelte';
    import TrendChart from '../../Components/Charts/TrendChart.svelte';
    import { SERIES } from '../../Components/Charts/palette.js';
    import { can } from '../../lib/permissions.js';
    import { createFilters } from '../../lib/filters.svelte.js';
    import { t } from '../../lib/i18n.js';

    let {
        filters: initialFilters = {},
        ringkasan = {},
        status = [],
        jenis_kelamin = [],
        program = [],
        pendidikan = [],
        sumber = [],
        provinsi = [],
        tanda_jadi = [],
        tren = [],
        pic = [],
        terbaru = [],
        opsi = {},
    } = $props();

    const filters = createFilters('/marketing/dashboard', {
        batch: initialFilters.batch ?? '',
        program: initialFilters.program ?? '',
        dari: initialFilters.dari ?? '',
        sampai: initialFilters.sampai ?? '',
    });

    const asOptions = (list = []) => list.map((item) => ({ value: item, label: item }));

    // Warna kartu status mengikuti urutan warna di donat status.
    const statusColor = (label) => SERIES[Math.max(0, status.findIndex((s) => s.label === label)) % SERIES.length];

    const statusVariant = {
        Dihubungi: 'sky',
        'Siap Psikotes': 'amber',
        'Lulus Psikotes': 'green',
        'Tidak Lanjut': 'red',
        Tolak: 'red',
    };

    const linkCalonSiswa = (params = {}) => {
        const query = new URLSearchParams(
            Object.entries({ batch: filters.values.batch, program: filters.values.program, ...params }).filter(([, v]) => v),
        ).toString();

        return `/marketing/calon-siswa${query ? `?${query}` : ''}`;
    };

    let refreshing = $state(false);

    const refresh = () => {
        refreshing = true;
        router.reload({ onFinish: () => (refreshing = false) });
    };

    const bisaLihatLeads = $derived(can($page, 'marketing'));
</script>

<svelte:head>
    <title>{t('Dashboard Marketing')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Dashboard Marketing"
    description="Ringkasan & grafik calon siswa: status, jenis kelamin, sumber, asal daerah, tanda jadi, dan kinerja PIC."
>
    <!-- {#snippet actions()}
        <AppButton variant="secondary" icon="refresh" loading={refreshing} onclick={refresh}>{t('Muat ulang')}</AppButton>
    {/snippet} -->
</PageHeader>

<!-- Filter: satu baris, berlaku untuk semua grafik -->
<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
    <label class="block">
        <span class="mb-1 block text-xs font-medium text-slate-500">{t('Batch')}</span>
        <SelectInput
            value={filters.values.batch}
            options={asOptions(opsi.batch)}
            placeholder="Semua batch"
            onchange={(v) => filters.set('batch', v)}
        />
    </label>
    <label class="block">
        <span class="mb-1 block text-xs font-medium text-slate-500">{t('Program')}</span>
        <SelectInput
            value={filters.values.program}
            options={asOptions(opsi.program)}
            placeholder="Semua program"
            onchange={(v) => filters.set('program', v)}
        />
    </label>
    <label class="block">
        <span class="mb-1 block text-xs font-medium text-slate-500">{t('Masuk dari')}</span>
        <TextInput type="date" value={filters.values.dari} oninput={(v) => filters.set('dari', v)} />
    </label>
    <label class="block">
        <span class="mb-1 block text-xs font-medium text-slate-500">{t('Sampai')}</span>
        <TextInput type="date" value={filters.values.sampai} oninput={(v) => filters.set('sampai', v)} />
    </label>
    <div>
        {#if filters.hasActive}
            <AppButton variant="ghost" icon="close" onclick={() => filters.reset()}>{t('Reset filter')}</AppButton>
        {/if}
    </div>
</div>

<!-- KPI utama -->
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Total calon siswa')}</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">{ringkasan.total ?? 0}</p>
        <p class="mt-1 text-xs text-slate-500">{t('sesuai filter')}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Masuk bulan ini')}</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">{ringkasan.bulan_ini ?? 0}</p>
        <p class="mt-1 text-xs text-slate-500">{t(':n di minggu ini', { n: ringkasan.minggu_ini ?? 0 })}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Lulus psikotes')}</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
            {status.find((s) => s.label === 'Lulus Psikotes')?.jumlah ?? 0}
        </p>
        <p class="mt-1 text-xs text-slate-500">{t('siap lanjut ke tanda jadi')}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Konversi')}</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">{ringkasan.konversi ?? 0}%</p>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-emerald-600" style="width:{Math.min(100, ringkasan.konversi ?? 0)}%"></div>
        </div>
    </div>
</div>

<!-- Kartu per status -->
<div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
    {#snippet isiStatus(item)}
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 shrink-0 rounded-full" style="background:{statusColor(item.label)}"></span>
            <p class="truncate text-xs font-medium text-slate-500">{t(item.label)}</p>
        </div>
        <p class="mt-1 text-xl font-semibold text-slate-900 tabular-nums">{item.jumlah}</p>
    {/snippet}

    {#each status as item (item.label)}
        {#if bisaLihatLeads}
            <a
                href={linkCalonSiswa({ status: item.label })}
                use:inertia
                title={t('Lihat daftar calon siswa berstatus :status', { status: t(item.label) })}
                class="card block px-4 py-3 transition hover:border-brand-300 hover:shadow"
            >
                {@render isiStatus(item)}
            </a>
        {:else}
            <div class="card px-4 py-3">{@render isiStatus(item)}</div>
        {/if}
    {/each}
</div>

<!-- Tren bulanan -->
<div class="card mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{t('Tren Calon Siswa (12 bulan terakhir)')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Mengikuti filter batch & program; rentang tanggal tidak berlaku di sini.')}</p>
        </div>
        <div class="flex items-center gap-4 text-xs text-slate-600">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{SERIES[0]}"></span>{t('Masuk')}</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:{SERIES[1]}"></span>{t('Lulus psikotes')}</span>
        </div>
    </div>
    <div class="px-3 py-3 sm:px-5">
        <TrendChart items={tren} barColor={SERIES[0]} lineColor={SERIES[1]} />
    </div>
</div>

<!-- Donat: status, jenis kelamin, tanda jadi -->
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Distribusi Status Calon Siswa')}</h2>
        </div>
        <div class="p-5"><DonutChart items={status} /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Distribusi Jenis Kelamin')}</h2>
        </div>
        <div class="p-5"><DonutChart items={jenis_kelamin} /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Status Tanda Jadi')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Khusus calon siswa yang sudah lulus psikotes')}</p>
        </div>
        <div class="p-5">
            <DonutChart items={tanda_jadi} centerLabel="Lulus" emptyText="Belum ada calon siswa yang lulus psikotes." />
        </div>
    </div>
</div>

<!-- Sumber & asal daerah -->
<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Distribusi Sumber')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Dari kanal mana calon siswa datang')}</p>
        </div>
        <div class="p-5"><BarList items={sumber} color={SERIES[0]} /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Asal Daerah (Provinsi) Terbanyak')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('10 provinsi teratas')}</p>
        </div>
        <div class="p-5"><BarList items={provinsi} color={SERIES[2]} /></div>
    </div>
</div>

<!-- Program & pendidikan -->
<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Distribusi Program')}</h2>
        </div>
        <div class="p-5"><DonutChart items={program} /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Pendidikan Terakhir')}</h2>
        </div>
        <div class="p-5"><BarList items={pendidikan} color={SERIES[6]} /></div>
    </div>
</div>

<!-- Kinerja PIC & lead terbaru -->
<div class="mt-5 grid gap-5 xl:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Kinerja PIC Marketing')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Jumlah calon siswa yang ditangani & tingkat lulus psikotes')}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">{t('PIC')}</th>
                        <th class="px-3 py-2.5 text-right font-medium">{t('Leads')}</th>
                        <th class="px-3 py-2.5 text-right font-medium">{t('Lulus')}</th>
                        <th class="px-3 py-2.5 text-right font-medium">{t('Gugur')}</th>
                        <th class="px-5 py-2.5 font-medium">{t('Konversi')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each pic as row (row.pic)}
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-slate-800">{row.pic}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{row.total}</td>
                            <td class="px-3 py-2.5 text-right text-emerald-700 tabular-nums">{row.lulus}</td>
                            <td class="px-3 py-2.5 text-right text-rose-700 tabular-nums">{row.gugur}</td>
                            <td class="px-5 py-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-emerald-600" style="width:{Math.min(100, row.konversi)}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-600 tabular-nums">{row.konversi}%</span>
                                </div>
                            </td>
                        </tr>
                    {:else}
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">{t('Belum ada data.')}</td></tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">{t('Calon Siswa Terbaru')}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{t('8 data yang paling baru masuk')}</p>
            </div>
            {#if bisaLihatLeads}
                <a href={linkCalonSiswa()} use:inertia class="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700">
                    {t('Lihat semua')} <Icon name="chevronRight" size={14} />
                </a>
            {/if}
        </div>
        <ul class="divide-y divide-slate-100">
            {#each terbaru as lead (lead.id)}
                <li class="flex items-center gap-3 px-5 py-2.5">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{lead.nama}</p>
                        <p class="truncate text-xs text-slate-500">
                            {lead.tanggal} · {lead.sumber}{lead.provinsi ? ` · ${lead.provinsi}` : ''} · PIC {lead.pic}
                        </p>
                    </div>
                    <Badge variant={statusVariant[lead.status] ?? 'slate'}>{lead.status}</Badge>
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Belum ada calon siswa.')}</li>
            {/each}
        </ul>
    </div>
</div>
