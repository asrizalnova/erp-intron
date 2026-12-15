<script>
    import { inertia, page } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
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
        antrean = [],
        tren = [],
        status_bayar = [],
        per_jenis = [],
        sisa_per_batch = [],
        rfa_status = [],
        rfa_kategori = [],
        tahun = new Date().getFullYear(),
        setelan_belum_lengkap = [],
    } = $props();

    // Rupiah ringkas untuk sumbu & angka besar: 1,5 jt / 2 M.
    const ringkas = (v) => {
        const n = Number(v) || 0;
        if (Math.abs(n) >= 1e9) return `${(n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
        if (Math.abs(n) >= 1e6) return `${(n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
        if (Math.abs(n) >= 1e3) return `${Math.round(n / 1e3)} rb`;
        return String(Math.round(n));
    };

    const persenBayar = $derived(ringkasan.tagihan > 0 ? Math.min(100, Math.round((ringkasan.dibayar / ringkasan.tagihan) * 100)) : 0);
    const totalAntrean = $derived(antrean.reduce((n, a) => n + a.jumlah, 0));
</script>

<svelte:head>
    <title>{t('Dashboard Finance')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Dashboard Finance" description="Ringkasan piutang siswa, uang masuk, dana talang, dan pengajuan dana dalam satu layar." />

{#if setelan_belum_lengkap.length > 0}
    <p class="card mb-5 border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        {t('Setelan biaya belum lengkap, tagihan masih memakai nilai bawaan. Isi dulu di menu Setelan Biaya.')}
    </p>
{/if}

<!-- KPI utama -->
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Total tagihan siswa')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{rupiah(ringkasan.tagihan)}</p>
        <p class="mt-1 text-xs text-slate-500">{t(':n siswa lulus psikotes', { n: ringkasan.siswa ?? 0 })}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Sudah dibayar')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-emerald-600 tabular-nums">{rupiah(ringkasan.dibayar)}</p>
        <div class="mt-2 flex items-center gap-2">
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-600" style="width:{persenBayar}%"></div>
            </div>
            <span class="text-xs text-slate-500 tabular-nums">{persenBayar}%</span>
        </div>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Sisa piutang')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-amber-600 tabular-nums">{rupiah(ringkasan.sisa)}</p>
        <p class="mt-1 text-xs text-slate-500">{t('Masuk bulan ini :n', { n: rupiah(ringkasan.masuk_bulan_ini) })}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Sisa dana talang')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{rupiah(ringkasan.talang_sisa)}</p>
        <p class="mt-1 text-xs text-slate-500">{t('dari :n ditalangi', { n: rupiah(ringkasan.talangan) })}</p>
    </div>
</div>

<!-- Antrean pekerjaan -->
<div class="card mt-5">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{t('Perlu Ditindaklanjuti')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{totalAntrean > 0 ? t(':n pekerjaan menunggu Finance', { n: totalAntrean }) : t('Semua beres, tidak ada antrean.')}</p>
        </div>
    </div>
    <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
        {#snippet isi(a)}
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {a.jumlah > 0 ? 'bg-amber-100 text-amber-600' : 'bg-slate-100 text-slate-400'}">
                <Icon name={a.icon} size={18} />
            </span>
            <span class="min-w-0">
                <span class="block text-xl font-semibold text-slate-900 tabular-nums">{a.jumlah}</span>
                <span class="block text-xs leading-tight text-slate-600">{t(a.label)}</span>
            </span>
        {/snippet}

        {#each antrean as a (a.label)}
            {@const warna = a.jumlah > 0 ? 'border-amber-200 bg-amber-50/60' : 'border-slate-200'}
            {#if can($page, a.menu)}
                <a href={a.url} use:inertia class="flex items-center gap-3 rounded-xl border px-3 py-3 transition hover:border-brand-300 hover:shadow {warna}">
                    {@render isi(a)}
                </a>
            {:else}
                <div class="flex items-center gap-3 rounded-xl border px-3 py-3 {warna}">{@render isi(a)}</div>
            {/if}
        {/each}
    </div>
</div>

<!-- Tren arus -->
<div class="card mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{t('Uang Masuk vs Dana RFA Dicairkan (12 bulan)')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Uang masuk = pembayaran pelatihan siswa. Dana keluar = RFA berstatus Dana Dicairkan.')}</p>
        </div>
        <div class="flex items-center gap-4 text-xs text-slate-600">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{SERIES[2]}"></span>{t('Uang masuk')}</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:{SERIES[7]}"></span>{t('Dana RFA dicairkan')}</span>
        </div>
    </div>
    <div class="px-3 py-3 sm:px-5">
        <TrendChart
            items={tren}
            barKey="masuk"
            lineKey="keluar"
            barLabel="Uang masuk"
            lineLabel="Dana RFA dicairkan"
            barColor={SERIES[2]}
            lineColor={SERIES[7]}
            format={rupiah}
            axisFormat={ringkas}
            ariaLabel="Tren uang masuk dan dana keluar"
        />
    </div>
</div>

<!-- Pembayaran siswa -->
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Status Pembayaran Siswa')}</h2>
        </div>
        <div class="p-5"><DonutChart items={status_bayar} centerLabel="Siswa" emptyText="Belum ada siswa lulus psikotes." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Uang Masuk per Tahap')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Total seluruh pembayaran tercatat')}</p>
        </div>
        <div class="p-5"><DonutChart items={per_jenis} format={rupiah} centerFormat={ringkas} centerLabel="Masuk" emptyText="Belum ada pembayaran." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Sisa Piutang per Batch')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('8 batch dengan sisa terbesar')}</p>
        </div>
        <div class="p-5"><BarList items={sisa_per_batch} color={SERIES[3]} format={rupiah} emptyText="Tidak ada sisa piutang." /></div>
    </div>
</div>

<!-- RFA -->
<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Status Pengajuan RFA')}</h2>
        </div>
        <div class="p-5"><DonutChart items={rfa_status} centerLabel="RFA" emptyText="Belum ada pengajuan RFA." /></div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Nilai RFA per Kategori (:tahun)', { tahun })}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{t('Di luar pengajuan yang ditolak')}</p>
        </div>
        <div class="p-5"><BarList items={rfa_kategori} color={SERIES[6]} format={rupiah} emptyText="Belum ada pengajuan RFA tahun ini." /></div>
    </div>
</div>
