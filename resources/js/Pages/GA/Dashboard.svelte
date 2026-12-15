<script>
    import { inertia, page } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import Badge from '../../Components/UI/Badge.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import DonutChart from '../../Components/Charts/DonutChart.svelte';
    import BarList from '../../Components/Charts/BarList.svelte';
    import TrendChart from '../../Components/Charts/TrendChart.svelte';
    import { SERIES } from '../../Components/Charts/palette.js';
    import { can } from '../../lib/permissions.js';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    let {
        ringkasan = {},
        tren_pemeliharaan = [],
        kondisi_aset = [],
        status_pengajuan = [],
        kerusakan_per_area = [],
        skor_5s = [],
        kerusakan = [],
        stok_menipis = [],
        area_5s = [],
        pengajuan_terbaru = [],
        warna = {},
        interval = {},
    } = $props();

    // Kartu & daftar hanya jadi tautan kalau menunya boleh dibuka.
    const boleh = $derived({
        inventaris: can($page, 'ga-inventaris'),
        pemeliharaan: can($page, 'ga-pemeliharaan'),
        aset: can($page, 'ga-aset'),
        limaS: can($page, 'ga-5s'),
    });
    const warnaAngka = (n, w) => (n > 0 ? w : 'text-slate-900');
</script>

<svelte:head>
    <title>{t('Dashboard GA')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Dashboard GA" description="Ringkasan stok & pengadaan, kerusakan fasilitas, kondisi aset, dan 5S kantor dalam satu layar." />

<!-- KPI utama -->
{#snippet kpi(label, nilai, ket, warnaNilai = 'text-slate-900')}
    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t(label)}</p>
    <p class="mt-1 text-3xl font-semibold tracking-tight tabular-nums {warnaNilai}">{nilai}</p>
    <p class="mt-1 text-xs text-slate-500">{ket}</p>
{/snippet}

{#snippet kartu(href, bolehBuka, isi)}
    {#if bolehBuka}
        <a {href} use:inertia class="card block p-4 transition hover:border-brand-300 hover:shadow">{@render isi()}</a>
    {:else}
        <div class="card p-4">{@render isi()}</div>
    {/if}
{/snippet}

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    {#snippet k1()}{@render kpi('Kerusakan belum selesai', ringkasan.kerusakan_terbuka ?? 0, t(':n prioritas tinggi', { n: ringkasan.mendesak ?? 0 }), warnaAngka(ringkasan.mendesak ?? 0, 'text-rose-600'))}{/snippet}
    {@render kartu('/ga/pemeliharaan?status=terbuka', boleh.pemeliharaan, k1)}

    {#snippet k2()}{@render kpi('Stok menipis', ringkasan.menipis ?? 0, t('dari :n barang aktif', { n: ringkasan.barang_aktif ?? 0 }), warnaAngka(ringkasan.menipis ?? 0, 'text-amber-600'))}{/snippet}
    {@render kartu('/ga/inventaris?stok=menipis', boleh.inventaris, k2)}

    {#snippet k3()}{@render kpi('Pengajuan menunggu', ringkasan.menunggu_persetujuan ?? 0, t(':n sedang dibeli / disetujui', { n: ringkasan.pengajuan_proses ?? 0 }), warnaAngka(ringkasan.menunggu_persetujuan ?? 0, 'text-amber-600'))}{/snippet}
    {@render kartu('/ga/inventaris?tab=pengajuan&status=Diajukan', boleh.inventaris, k3)}

    {#snippet k4()}{@render kpi('Aset perlu dicek', ringkasan.aset_perlu_cek ?? 0, t('dari :n aset aktif', { n: ringkasan.aset_total ?? 0 }), warnaAngka(ringkasan.aset_perlu_cek ?? 0, 'text-amber-600'))}{/snippet}
    {@render kartu('/ga/pemantauan-aset?perlu_cek=1', boleh.aset, k4)}
</div>

<!-- Tren pemeliharaan + ringkasan bulan ini -->
<div class="mt-5 grid gap-5 xl:grid-cols-3">
    <div class="card xl:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">{t('Laporan Kerusakan (12 bulan terakhir)')}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{t('Dilaporkan per bulan dibanding yang selesai diperbaiki')}</p>
            </div>
            <div class="flex items-center gap-4 text-xs text-slate-600">
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{SERIES[0]}"></span>{t('Dilaporkan')}</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:{SERIES[2]}"></span>{t('Selesai')}</span>
            </div>
        </div>
        <div class="px-3 py-3 sm:px-5">
            <TrendChart items={tren_pemeliharaan} barLabel="Dilaporkan" lineLabel="Selesai" lineColor={SERIES[2]} ariaLabel="Tren laporan kerusakan per bulan" />
        </div>
    </div>

    <div class="grid gap-3">
        <div class="card p-4">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Selesai diperbaiki bulan ini')}</p>
            <p class="mt-1 text-3xl font-semibold tracking-tight text-emerald-600 tabular-nums">{ringkasan.selesai_bulan_ini ?? 0}</p>
            <p class="mt-1 text-xs text-slate-500">{t('Biaya :n', { n: rupiah(ringkasan.biaya_bulan_ini ?? 0) })}</p>
        </div>
        {#snippet k5()}
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Rata-rata skor 5S')}</p>
            <p class="mt-1 text-3xl font-semibold tracking-tight tabular-nums {ringkasan.rata_5s === null ? 'text-slate-400' : ringkasan.rata_5s >= 4 ? 'text-emerald-600' : ringkasan.rata_5s >= 3 ? 'text-amber-600' : 'text-rose-600'}">
                {ringkasan.rata_5s ?? '-'}<span class="text-base font-normal text-slate-400"> / 5</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">{t(':n dari :total area perlu perhatian', { n: ringkasan.area_perhatian ?? 0, total: ringkasan.area_total ?? 0 })}</p>
        {/snippet}
        {@render kartu('/ga/5s', boleh.limaS, k5)}
    </div>
</div>

<!-- Komposisi -->
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Kondisi Aset')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Kondisi terakhir tiap aset aktif')}</p>
        </div>
        <div class="p-5"><DonutChart items={kondisi_aset} centerLabel="Aset" emptyText="Belum ada aset terdaftar." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Kerusakan Belum Selesai per Area')}</h2>
        </div>
        <div class="p-5"><BarList items={kerusakan_per_area} color={SERIES[3]} emptyText="Tidak ada kerusakan yang belum selesai." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Status Pengajuan Pembelian')}</h2>
        </div>
        <div class="p-5"><DonutChart items={status_pengajuan} centerLabel="Pengajuan" emptyText="Belum ada pengajuan pembelian." /></div>
    </div>
</div>

<!-- Perlu ditindaklanjuti -->
<div class="mt-5 grid gap-5 xl:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Kerusakan Perlu Ditangani')}</h2>
            {#if boleh.pemeliharaan}<a href="/ga/pemeliharaan?status=terbuka" use:inertia class="text-xs font-medium text-brand-600 hover:underline">{t('Lihat semua')} →</a>{/if}
        </div>
        <ul class="divide-y divide-slate-100">
            {#each kerusakan as k (k.id)}
                <li class="flex items-start gap-3 px-5 py-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {k.prioritas === 'Tinggi' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600'}"><Icon name="wrench" size={16} /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{k.area}{k.aset ? ` · ${k.aset}` : ''}</p>
                        <p class="line-clamp-1 text-xs text-slate-500">{k.deskripsi}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <Badge variant={warna.prioritas?.[k.prioritas] ?? 'slate'}>{t(k.prioritas)}</Badge>
                        <p class="mt-1 text-xs {k.hari > 7 ? 'text-amber-600' : 'text-slate-400'}">{k.hari === 0 ? t('hari ini') : t(':n hari', { n: k.hari })} · {t(k.status)}</p>
                    </div>
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Tidak ada kerusakan yang belum selesai.')}</li>
            {/each}
        </ul>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Stok Menipis')}</h2>
            {#if boleh.inventaris}<a href="/ga/inventaris?stok=menipis" use:inertia class="text-xs font-medium text-brand-600 hover:underline">{t('Lihat semua')} →</a>{/if}
        </div>
        <ul class="divide-y divide-slate-100">
            {#each stok_menipis as b (b.id)}
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {b.stok === 0 ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600'}"><Icon name="box" size={16} /></span>
                    <p class="min-w-0 flex-1 truncate text-sm font-medium text-slate-800">{b.nama}</p>
                    <div class="w-32 shrink-0">
                        <p class="text-right text-xs tabular-nums"><span class="font-semibold {b.stok === 0 ? 'text-rose-600' : 'text-amber-600'}">{b.stok}</span> <span class="text-slate-400">/ {t('min')} {b.minimum} {b.satuan}</span></p>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {b.stok === 0 ? 'bg-rose-500' : 'bg-amber-500'}" style="width:{Math.min(100, (b.stok / Math.max(1, b.minimum)) * 100)}%"></div>
                        </div>
                    </div>
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Semua stok aman.')}</li>
            {/each}
        </ul>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Pengajuan Menunggu Persetujuan')}</h2>
            {#if boleh.inventaris}<a href="/ga/inventaris?tab=pengajuan&status=Diajukan" use:inertia class="text-xs font-medium text-brand-600 hover:underline">{t('Lihat semua')} →</a>{/if}
        </div>
        <ul class="divide-y divide-slate-100">
            {#each pengajuan_terbaru as p (p.id)}
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-600"><Icon name="clipboard" size={16} /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{p.nama} <span class="font-normal text-slate-500">× {p.jumlah} {p.satuan ?? ''}</span></p>
                        <p class="text-xs text-slate-500">{t('Diajukan :tgl', { tgl: p.diajukan })}</p>
                    </div>
                    {#if p.estimasi !== null}<p class="shrink-0 text-sm font-medium text-slate-700 tabular-nums">{rupiah(p.estimasi)}</p>{/if}
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Tidak ada pengajuan yang menunggu.')}</li>
            {/each}
        </ul>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">{t('Area 5S Perlu Perhatian')}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{t('Skor di bawah 3 atau belum dicek > :n hari', { n: interval.lima_s })}</p>
            </div>
            {#if boleh.limaS}<a href="/ga/5s" use:inertia class="text-xs font-medium text-brand-600 hover:underline">{t('Lihat semua')} →</a>{/if}
        </div>
        <ul class="divide-y divide-slate-100">
            {#each area_5s as a (a.nama)}
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600"><Icon name="broom" size={16} /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{a.nama}</p>
                        <p class="text-xs text-slate-500">{a.hari === null ? t('Belum pernah dicek') : a.hari === 0 ? t('Dicek hari ini') : t('Dicek :n hari lalu', { n: a.hari })}</p>
                    </div>
                    {#if a.status}
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-semibold tabular-nums">{a.rata}</p>
                            <Badge variant={warna['5s']?.[a.status] ?? 'slate'} dot>{t(a.status)}</Badge>
                        </div>
                    {/if}
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Semua area dalam kondisi baik dan rutin dicek.')}</li>
            {/each}
        </ul>
    </div>
</div>

{#if skor_5s.length}
    <div class="card mt-5">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Skor 5S per Area')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Rata-rata pemeriksaan terakhir (1–5), terendah di atas')}</p>
        </div>
        <ul class="grid gap-x-10 gap-y-3 p-5 md:grid-cols-2">
            {#each skor_5s as a (a.label)}
                <li>
                    <div class="mb-1 flex items-center justify-between text-xs">
                        <span class="truncate text-slate-700">{a.label}</span>
                        <span class="font-semibold tabular-nums {a.jumlah >= 4 ? 'text-emerald-600' : a.jumlah >= 3 ? 'text-amber-600' : 'text-rose-600'}">{a.jumlah}</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {a.jumlah >= 4 ? 'bg-emerald-500' : a.jumlah >= 3 ? 'bg-amber-400' : 'bg-rose-500'}" style="width:{(a.jumlah / 5) * 100}%"></div>
                    </div>
                </li>
            {/each}
        </ul>
    </div>
{/if}
