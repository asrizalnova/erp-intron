<script>
    import { inertia, page } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import DonutChart from '../../Components/Charts/DonutChart.svelte';
    import BarList from '../../Components/Charts/BarList.svelte';
    import TrendChart from '../../Components/Charts/TrendChart.svelte';
    import { can } from '../../lib/permissions.js';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    let { perhatian = [], marketing = {}, finance = {}, hr = {}, akademik = {}, jobmatching = {}, ga = {} } = $props();

    const angka = (n) => Number(n ?? 0).toLocaleString('id-ID');
    // Rupiah ringkas untuk sumbu grafik: 1,2 jt / 3,4 M.
    const ringkas = (n) => {
        const v = Number(n ?? 0);
        if (Math.abs(v) >= 1e9) return `${(v / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 2 })} M`;
        if (Math.abs(v) >= 1e6) return `${(v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
        if (Math.abs(v) >= 1e3) return `${(v / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 })} rb`;
        return String(v);
    };
</script>

<svelte:head>
    <title>{t('Dashboard Eksekutif')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Dashboard Eksekutif" description="Pemantauan dan grafik semua divisi dalam satu layar." />

{#snippet tile(label, nilai, icon, warna = 'text-slate-900', penuh = null)}
    <div class="rounded-xl border border-slate-200 bg-white p-3">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{t(label)}</p>
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><Icon name={icon} size={15} /></span>
        </div>
        <p class="mt-1 truncate text-xl font-semibold tracking-tight tabular-nums {warna}" title={penuh ?? String(nilai)}>{nilai}</p>
    </div>
{/snippet}

{#snippet judul(icon, nama)}
    <div class="mb-4 flex items-center gap-2.5">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><Icon name={icon} size={17} /></span>
        <h2 class="text-base font-semibold text-slate-800">{t(nama)}</h2>
    </div>
{/snippet}

{#snippet lihat(href, menu, label)}
    {#if can($page, menu)}
        <a {href} use:inertia class="mt-4 block rounded-lg border border-slate-200 py-2 text-center text-xs font-semibold text-slate-600 transition hover:border-brand-300 hover:text-brand-600">
            {t(label)} →
        </a>
    {/if}
{/snippet}

<!-- Perlu perhatian lintas divisi -->
<div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
    {#each perhatian as p (p.label)}
        {#snippet isi()}
            <div class="flex items-center gap-2 text-slate-500">
                <Icon name={p.icon} size={15} />
                <p class="line-clamp-2 text-[11px] leading-tight font-medium">{t(p.label)}</p>
            </div>
            <p class="mt-2 text-2xl font-semibold tabular-nums {p.jumlah > 0 ? 'text-brand-600' : 'text-slate-300'}">{angka(p.jumlah)}</p>
        {/snippet}
        {#if can($page, p.menu)}
            <a href={p.url} use:inertia class="card block p-3.5 transition hover:border-brand-300 hover:shadow">{@render isi()}</a>
        {:else}
            <div class="card p-3.5">{@render isi()}</div>
        {/if}
    {/each}
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <!-- Marketing -->
    <section class="card p-5">
        {@render judul('megaphone', 'Marketing')}
        <div class="grid grid-cols-3 gap-3">
            {@render tile('Total calon siswa', angka(marketing.total), 'users')}
            {@render tile('Masuk bulan ini', angka(marketing.bulan_ini), 'calendar')}
            {@render tile('Lulus psikotes', angka(marketing.lulus), 'check', 'text-emerald-600')}
        </div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Sumber calon siswa')}</h3>
        <div class="rounded-xl border border-slate-200 p-4"><DonutChart items={marketing.sumber ?? []} format={angka} /></div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Tren calon siswa per bulan')}</h3>
        <div class="rounded-xl border border-slate-200 p-4">
            <TrendChart items={marketing.tren ?? []} barLabel="Calon siswa masuk" lineKey={null} format={angka} />
        </div>
        {@render lihat('/marketing/dashboard', 'marketing-dashboard', 'Lihat sebagai Marketing')}
    </section>

    <!-- Finance -->
    <section class="card p-5">
        {@render judul('wallet', 'Finance')}
        <div class="grid grid-cols-3 gap-3">
            {@render tile('Total dana masuk', 'Rp ' + ringkas(finance.masuk), 'handCoin', 'text-emerald-600', rupiah(finance.masuk))}
            {@render tile('Total dana keluar', 'Rp ' + ringkas(finance.keluar), 'transfer', 'text-rose-600', rupiah(finance.keluar))}
            {@render tile('Saldo bersih', 'Rp ' + ringkas(finance.saldo), 'bank', 'text-slate-900', rupiah(finance.saldo))}
        </div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Komposisi dana masuk')}</h3>
        <div class="rounded-xl border border-slate-200 p-4">
            <DonutChart items={finance.komposisi ?? []} format={rupiah} centerFormat={ringkas} />
        </div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Dana masuk vs keluar per bulan')}</h3>
        <div class="rounded-xl border border-slate-200 p-4">
            <TrendChart
                items={finance.tren ?? []}
                barKey="masuk"
                lineKey="keluar"
                barLabel="Dana masuk"
                lineLabel="Dana keluar"
                barColor="#1baf7a"
                lineColor="#e5484d"
                format={rupiah}
                axisFormat={ringkas}
                ariaLabel="Dana masuk dan keluar per bulan"
            />
        </div>
        {@render lihat('/finance/dashboard', 'finance-dashboard', 'Lihat sebagai Finance')}
    </section>

    <!-- HR -->
    <section class="card p-5">
        {@render judul('userCheck', 'HR')}
        <div class="grid grid-cols-3 gap-3">
            {@render tile('Karyawan aktif', angka(hr.karyawan_aktif), 'idCard')}
            {@render tile('Antrean psikotes', angka(hr.antrean), 'clipboard', hr.antrean > 0 ? 'text-amber-600' : 'text-slate-900')}
            {@render tile('Lulus psikotes', `${angka(hr.lulus)} / ${angka(hr.diuji)}`, 'check', 'text-emerald-600')}
        </div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Psikotes per bulan')}</h3>
        <div class="rounded-xl border border-slate-200 p-4">
            <TrendChart items={hr.tren ?? []} barLabel="Diuji" lineLabel="Lulus" format={angka} ariaLabel="Psikotes per bulan" />
        </div>
        {@render lihat('/hr/dashboard', 'hr-dashboard', 'Lihat sebagai HR')}
    </section>

    <!-- Akademik -->
    <section class="card p-5">
        {@render judul('graduation', 'Akademik')}
        <div class="grid grid-cols-3 gap-3">
            {@render tile('Siswa dalam pelatihan', `${angka(akademik.pelatihan)} / ${angka(akademik.siswa)}`, 'users')}
            {@render tile('Lulus JFT Basic A2', angka(akademik.lulus_jft), 'certificate', 'text-emerald-600')}
            {@render tile('Lulus SSW (semua bidang)', angka(akademik.lulus_ssw), 'certificate', 'text-emerald-600')}
        </div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Lulus SSW per bidang')}</h3>
        <div class="rounded-xl border border-slate-200 p-4"><BarList items={akademik.ssw_per_bidang ?? []} format={angka} /></div>
        {@render lihat('/akademik/dashboard', 'akademik-dashboard', 'Lihat sebagai Akademik')}
    </section>

    <!-- Job Matching -->
    <section class="card p-5">
        {@render judul('briefcase', 'Job Matching')}
        <div class="grid grid-cols-3 gap-3">
            {@render tile('Total kandidat', angka(jobmatching.total), 'users')}
        </div>
        <h3 class="mt-5 mb-2 text-sm font-semibold text-slate-700">{t('Distribusi status kandidat')}</h3>
        <div class="rounded-xl border border-slate-200 p-4"><DonutChart items={jobmatching.status ?? []} format={angka} /></div>
    </section>

    <!-- GA -->
    <section class="card p-5">
        {@render judul('wrench', 'General Affairs')}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            {@render tile('Kerusakan terbuka', angka(ga.kerusakan_terbuka), 'wrench', ga.kerusakan_terbuka > 0 ? 'text-amber-600' : 'text-slate-900')}
            {@render tile('Mendesak', angka(ga.mendesak), 'alert', ga.mendesak > 0 ? 'text-rose-600' : 'text-slate-900')}
            {@render tile('Stok menipis', angka(ga.stok_menipis), 'box', ga.stok_menipis > 0 ? 'text-amber-600' : 'text-slate-900')}
            {@render tile('Biaya perbaikan bulan ini', 'Rp ' + ringkas(ga.biaya_bulan_ini), 'money', 'text-slate-900', rupiah(ga.biaya_bulan_ini))}
        </div>
        {@render lihat('/ga/dashboard', 'ga', 'Lihat sebagai GA')}
    </section>
</div>
