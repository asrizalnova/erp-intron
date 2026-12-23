<script>
    import Icon from '../UI/Icon.svelte';
    import BarList from '../Charts/BarList.svelte';
    import TrendChart from '../Charts/TrendChart.svelte';
    import { t } from '../../lib/i18n.js';

    // Rekap semua divisi (Direktur, Manajer, Superadmin).
    let { laporan = {} } = $props();

    // Ribuan dipisah titik, desimal koma (format Indonesia).
    const angka = (n, digit = 0) => Number(n ?? 0).toLocaleString('id-ID', { maximumFractionDigits: digit });
    const tampil = (nilai, format) =>
        ({
            rupiah: `Rp ${angka(nilai)}`,
            persen: `${angka(nilai, 1)}%`,
            desimal: angka(nilai, 2),
        })[format] ?? angka(nilai);
    const ringkas = (n) => {
        const v = Number(n ?? 0);
        if (Math.abs(v) >= 1e9) return `${angka(v / 1e9, 2)} M`;
        if (Math.abs(v) >= 1e6) return `${angka(v / 1e6, 1)} jt`;
        return angka(v);
    };

</script>

<!-- Sorotan otomatis -->
<section class="card mb-5 p-5">
    <h2 class="text-sm font-semibold text-slate-800">{t('Sorotan')} {laporan.judul}</h2>
    <p class="mb-3 text-xs text-slate-500">{t('Perubahan terbesar dibanding :bulan.', { bulan: laporan.judul_lalu })}</p>
    {#if (laporan.sorotan ?? []).length === 0}
        <p class="text-sm text-slate-500">{t('Belum ada perubahan berarti untuk ditampilkan.')}</p>
    {:else}
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {#each laporan.sorotan as s (s.divisi + s.label)}
                <div class="rounded-xl border border-slate-200 p-3">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{t(s.divisi)}</p>
                    <p class="text-sm font-medium text-slate-700">{t(s.label)}</p>
                    <p class="mt-1 flex items-baseline gap-2">
                        <span class="text-xl font-semibold tabular-nums text-slate-900">{tampil(s.nilai, s.format)}</span>
                        <span class="text-xs font-semibold {s.perubahan >= 0 ? 'text-emerald-600' : 'text-rose-600'}">
                            {s.perubahan >= 0 ? '▲' : '▼'} {angka(Math.abs(s.perubahan), 1)}%
                        </span>
                    </p>
                </div>
            {/each}
        </div>
    {/if}
</section>

<!-- Tren 6 bulan -->
<div class="mb-5 grid gap-5 lg:grid-cols-2">
    <section class="card p-5">
        <h2 class="mb-3 text-sm font-semibold text-slate-800">{t('Calon siswa & lulus psikotes (6 bulan)')}</h2>
        <TrendChart items={laporan.tren ?? []} barKey="leads" lineKey="lulus" barLabel="Calon siswa baru" lineLabel="Lulus psikotes" format={angka} />
    </section>
    <section class="card p-5">
        <h2 class="mb-3 text-sm font-semibold text-slate-800">{t('Dana masuk vs keluar (6 bulan)')}</h2>
        <TrendChart
            items={laporan.tren ?? []}
            barKey="masuk"
            lineKey="keluar"
            barLabel="Dana masuk"
            lineLabel="Dana keluar"
            barColor="#1baf7a"
            lineColor="#e5484d"
            format={(v) => `Rp ${angka(v)}`}
            axisFormat={ringkas}
        />
    </section>
</div>

<!-- Per divisi -->
<div class="space-y-5">
    {#each laporan.divisi ?? [] as d (d.kode)}
        <section class="card overflow-hidden">
            <div class="flex items-center gap-2.5 border-b border-slate-200 px-5 py-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><Icon name={d.icon} size={17} /></span>
                <h2 class="text-base font-semibold text-slate-800">{t(d.nama)}</h2>
            </div>

            <div class="grid gap-0 lg:grid-cols-5">
                <div class="overflow-x-auto lg:col-span-3">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-5 py-2.5">{t('Indikator')}</th>
                                <th class="px-3 py-2.5 text-right">{laporan.judul}</th>
                                <th class="px-3 py-2.5 text-right">{laporan.judul_lalu}</th>
                                <th class="px-5 py-2.5 text-right">{t('Perubahan')}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            {#each d.indikator as i (i.label)}
                                <tr class={i.tercatat ? '' : 'bg-slate-50/60 text-slate-400'}>
                                    <td class="px-5 py-2.5">
                                        {t(i.label)}
                                        {#if !i.tercatat}<span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">{t('belum tercatat di sistem')}</span>{/if}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap {i.tercatat ? 'text-slate-900' : ''}">{tampil(i.nilai, i.format)}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-500">{tampil(i.lalu, i.format)}</td>
                                    <td class="px-5 py-2.5 text-right text-xs font-semibold whitespace-nowrap">
                                        {#if i.perubahan === null}
                                            <span class="text-slate-300">–</span>
                                        {:else}
                                            <span class={i.perubahan >= 0 ? 'text-emerald-600' : 'text-rose-600'}>{i.perubahan >= 0 ? '▲' : '▼'} {angka(Math.abs(i.perubahan), 1)}%</span>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                <div class="space-y-5 border-t border-slate-200 p-5 lg:col-span-2 lg:border-t-0 lg:border-l">
                    {#each d.grafik as g (g.judul)}
                        <div>
                            <h3 class="mb-2 text-xs font-semibold text-slate-600">{t(g.judul)}</h3>
                            <BarList items={g.items} format={(v) => (g.format === 'rupiah' ? `Rp ${angka(v)}` : angka(v))} />
                        </div>
                    {/each}
                </div>
            </div>
        </section>
    {/each}
</div>

<p class="mt-4 text-xs text-slate-500">
    {t('Angka diambil otomatis dari data di sistem untuk bulan terpilih dan dibandingkan dengan bulan sebelumnya. Indikator bertanda "belum tercatat di sistem" belum punya data di aplikasi, jadi ditampilkan 0.')}
</p>
