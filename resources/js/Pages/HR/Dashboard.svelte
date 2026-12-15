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
    import { t } from '../../lib/i18n.js';

    let {
        ringkasan = {},
        tren_psikotes = [],
        hasil_psikotes = [],
        departemen = [],
        jabatan = [],
        kepegawaian = [],
        jenis_kelamin = [],
        status_karyawan = [],
        kontrak = [],
        ulang_tahun = [],
        bulan_ini = '',
    } = $props();

    const bolehPsikotes = $derived(can($page, 'hr'));
    const bolehKaryawan = $derived(can($page, 'data-karyawan'));
</script>

<svelte:head>
    <title>{t('Dashboard HR')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Dashboard HR" description="Ringkasan psikotes calon siswa dan data karyawan dalam satu layar." />

<!-- KPI utama -->
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    {#snippet kpi(label, nilai, ket, warna = 'text-slate-900')}
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t(label)}</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight tabular-nums {warna}">{nilai}</p>
        <p class="mt-1 text-xs text-slate-500">{ket}</p>
    {/snippet}

    {#if bolehPsikotes}
        <a href="/hr/psikotes" use:inertia class="card block p-4 transition hover:border-brand-300 hover:shadow">
            {@render kpi('Antrean psikotes', ringkasan.antrean_psikotes ?? 0, t('calon siswa menunggu dites'), (ringkasan.antrean_psikotes ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900')}
        </a>
    {:else}
        <div class="card p-4">{@render kpi('Antrean psikotes', ringkasan.antrean_psikotes ?? 0, t('calon siswa menunggu dites'))}</div>
    {/if}

    <div class="card p-4">
        {@render kpi('Tingkat lulus psikotes', `${ringkasan.persen_lulus ?? 0}%`, t(':lulus dari :diuji peserta', { lulus: ringkasan.lulus ?? 0, diuji: ringkasan.diuji ?? 0 }), 'text-emerald-600')}
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-emerald-600" style="width:{Math.min(100, ringkasan.persen_lulus ?? 0)}%"></div>
        </div>
    </div>

    {#if bolehKaryawan}
        <a href="/hr/karyawan" use:inertia class="card block p-4 transition hover:border-brand-300 hover:shadow">
            {@render kpi('Karyawan aktif', ringkasan.karyawan_aktif ?? 0, t(':n masuk tahun ini', { n: ringkasan.masuk_tahun_ini ?? 0 }))}
        </a>
    {:else}
        <div class="card p-4">{@render kpi('Karyawan aktif', ringkasan.karyawan_aktif ?? 0, t(':n masuk tahun ini', { n: ringkasan.masuk_tahun_ini ?? 0 }))}</div>
    {/if}

    <div class="card p-4">
        {@render kpi('Kontrak habis ≤ 30 hari', ringkasan.kontrak_30 ?? 0, t('perlu diperpanjang atau diakhiri'), (ringkasan.kontrak_30 ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900')}
    </div>
</div>

<!-- Tren psikotes -->
<div class="card mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{t('Tren Psikotes (12 bulan terakhir)')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Berdasarkan tanggal psikotes')}</p>
        </div>
        <div class="flex items-center gap-4 text-xs text-slate-600">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{SERIES[0]}"></span>{t('Peserta')}</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:{SERIES[2]}"></span>{t('Lulus')}</span>
        </div>
    </div>
    <div class="px-3 py-3 sm:px-5">
        <TrendChart items={tren_psikotes} barLabel="Peserta" lineLabel="Lulus" lineColor={SERIES[2]} ariaLabel="Tren psikotes per bulan" />
    </div>
</div>

<!-- Donat -->
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Hasil Psikotes')}</h2>
        </div>
        <div class="p-5"><DonutChart items={hasil_psikotes} centerLabel="Peserta" emptyText="Belum ada hasil psikotes." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Status Kepegawaian')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Karyawan aktif')}</p>
        </div>
        <div class="p-5"><DonutChart items={kepegawaian} centerLabel="Karyawan" emptyText="Belum ada data karyawan." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Jenis Kelamin Karyawan')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Karyawan aktif')}</p>
        </div>
        <div class="p-5"><DonutChart items={jenis_kelamin} centerLabel="Karyawan" emptyText="Belum ada data karyawan." /></div>
    </div>
</div>

<!-- Sebaran karyawan -->
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Karyawan per Departemen')}</h2>
        </div>
        <div class="p-5"><BarList items={departemen} color={SERIES[0]} emptyText="Belum ada data karyawan." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Karyawan per Jabatan')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('8 jabatan terbanyak')}</p>
        </div>
        <div class="p-5"><BarList items={jabatan} color={SERIES[6]} emptyText="Belum ada data karyawan." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Status Karyawan')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t(':n karyawan tercatat', { n: ringkasan.karyawan_total ?? 0 })}</p>
        </div>
        <div class="p-5"><DonutChart items={status_karyawan} centerLabel="Karyawan" emptyText="Belum ada data karyawan." /></div>
    </div>
</div>

<!-- Perlu perhatian -->
<div class="mt-5 grid gap-5 xl:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Kontrak Akan Berakhir')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Dalam 60 hari ke depan')}</p>
        </div>
        <ul class="divide-y divide-slate-100">
            {#each kontrak as k (k.id)}
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {k.sisa_hari <= 30 ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600'}">
                        <Icon name="history" size={16} />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{k.nama}</p>
                        <p class="truncate text-xs text-slate-500">{k.jabatan || '-'} · {k.status || '-'}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-600">{k.tanggal}</p>
                        <Badge variant={k.sisa_hari <= 30 ? 'red' : 'amber'}>{t(':n hari lagi', { n: k.sisa_hari })}</Badge>
                    </div>
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Tidak ada kontrak yang berakhir dalam 60 hari.')}</li>
            {/each}
        </ul>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Ulang Tahun Bulan Ini')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{bulan_ini}</p>
        </div>
        <ul class="divide-y divide-slate-100">
            {#each ulang_tahun as u (u.id)}
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-pink-50 text-pink-500">
                        <Icon name="star" size={16} />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{u.nama}</p>
                        <p class="truncate text-xs text-slate-500">{u.jabatan || '-'}</p>
                    </div>
                    <div class="text-right text-xs text-slate-600">
                        <p>{u.tanggal}</p>
                        <p class="text-slate-400">{t(':n tahun', { n: u.usia })}</p>
                    </div>
                </li>
            {:else}
                <li class="px-5 py-6 text-center text-sm text-slate-500">{t('Tidak ada yang berulang tahun bulan ini.')}</li>
            {/each}
        </ul>
    </div>
</div>
