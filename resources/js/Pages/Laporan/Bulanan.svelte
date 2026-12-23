<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import AppButton from '../../Components/UI/AppButton.svelte';
    import SelectInput from '../../Components/UI/SelectInput.svelte';
    import SearchSelect from '../../Components/UI/SearchSelect.svelte';
    import TextInput from '../../Components/UI/TextInput.svelte';
    import RekapDivisi from '../../Components/Laporan/RekapDivisi.svelte';
    import { can } from '../../lib/permissions.js';
    import { t } from '../../lib/i18n.js';

    let { tab = 'saya', pimpinan = false, bolehUbah = false, laporan = null, laporanDivisi = null, opsi = {} } = $props();

    const angka = (n, digit = 0) => Number(n ?? 0).toLocaleString('id-ID', { maximumFractionDigits: digit });
    const tampil = (nilai, format) => (format === 'rupiah' ? `Rp ${angka(nilai)}` : format === 'persen' ? `${angka(nilai, 1)}%` : angka(nilai));

    // Isian yang bisa diubah (pekerjaan lain + catatan). Diisi ulang tiap data laporan berganti.
    let otomatis = $state([]);
    let manual = $state([]);
    let catatan = $state({ pencapaian: '', kendala: '', rencana: '' });
    let errors = $state({});
    let processing = $state(false);
    let kunciData = '';

    $effect(() => {
        const k = `${laporan?.pengguna?.username}|${laporan?.periode}|${laporan?.diperbarui}`;
        if (laporan && k !== kunciData) {
            kunciData = k;
            otomatis = laporan.otomatis.map((o) => ({ ...o }));
            manual = laporan.manual.map((m) => ({ ...m }));
            catatan = { ...laporan.catatan };
            errors = {};
        }
    });

    const buka = (ubahan) =>
        router.get('/laporan-bulanan', { tab, periode: opsi.periode_terpilih, username: opsi.username, ...ubahan }, { preserveScroll: true });

    const tambahBaris = () => (manual = [...manual, { kunci: null, label: '', satuan: '', nilai: 0, tambahan: true }]);
    const hapusBaris = (i) => (manual = manual.filter((_, j) => j !== i));

    const simpan = () => {
        router.put(
            '/laporan-bulanan/saya',
            {
                periode: laporan.periode,
                // Hanya angka sistem yang benar-benar dikoreksi yang dikirim.
                otomatis: otomatis.filter((o) => Number(o.nilai) !== Number(o.sistem)).map((o) => ({ kunci: o.kunci, nilai: o.nilai })),
                manual,
                ...catatan,
            },
            {
                preserveScroll: true,
                onStart: () => (processing = true),
                onFinish: () => (processing = false),
                onError: (e) => (errors = e),
            },
        );
    };

    const urlPdf = $derived(
        tab === 'divisi'
            ? `/laporan-bulanan/pdf?jenis=divisi&periode=${opsi.periode_terpilih}`
            : `/laporan-bulanan/pdf?periode=${opsi.periode_terpilih}&username=${encodeURIComponent(opsi.username ?? '')}`,
    );
</script>

<svelte:head>
    <title>{t('Laporan Bulanan')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Laporan Bulanan" description="Laporan kerja per bulan: angka dari sistem terisi otomatis, pekerjaan lain diisi sendiri.">
    {#snippet actions()}
        <div class="flex flex-wrap items-center gap-2">
            <SelectInput value={opsi.periode_terpilih} options={opsi.periode ?? []} onchange={(v) => buka({ periode: v })} class="w-44" />
            {#if can($page, 'laporan-bulanan', 'export')}
                <a href={urlPdf} class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium whitespace-nowrap text-white shadow-sm transition hover:bg-brand-700">
                    <Icon name="filePdf" size={16} /> {t('Download PDF')}
                </a>
            {/if}
        </div>
    {/snippet}
</PageHeader>

{#if pimpinan}
    <div class="mb-5 flex gap-1 rounded-xl bg-slate-200/60 p-1">
        {#each [{ k: 'saya', l: 'Laporan Per Orang' }, { k: 'divisi', l: 'Semua Divisi' }] as tb (tb.k)}
            <button
                type="button"
                class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === tb.k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}"
                onclick={() => buka({ tab: tb.k })}
            >
                {t(tb.l)}
            </button>
        {/each}
    </div>
{/if}

{#if tab === 'divisi' && laporanDivisi}
    <RekapDivisi laporan={laporanDivisi} />
{:else if laporan}
    <!-- Identitas -->
    <section class="card mb-5 flex flex-wrap items-center gap-4 p-5">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{t('Laporan bulan')} {laporan.judul}</p>
            <p class="text-lg font-semibold text-slate-900">{laporan.pengguna.nama}</p>
            <p class="text-sm text-slate-500">
                {[laporan.pengguna.jabatan, laporan.pengguna.divisi, laporan.pengguna.role].filter(Boolean).join(' · ')}
            </p>
        </div>
        {#if pimpinan}
            <div class="w-full sm:w-72">
                <p class="mb-1 text-xs font-medium text-slate-500">{t('Lihat laporan')}</p>
                <SearchSelect value={opsi.username} options={opsi.pengguna ?? []} onchange={(v) => v && buka({ username: v })} />
            </div>
        {/if}
    </section>

    <!-- Data otomatis -->
    <section class="card mb-5 overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-800">{t('Data dari sistem')}</h2>
            <p class="text-xs text-slate-500">{t('Terisi otomatis dari data yang kamu input/proses di aplikasi, dibandingkan dengan :bulan.', { bulan: laporan.judul_lalu })}</p>
            {#if bolehUbah}<p class="mt-0.5 text-xs text-slate-500">{t('Angkanya bisa dikoreksi bila tidak sesuai; angka asli dari sistem tetap ditampilkan.')}</p>{/if}
        </div>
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
                {#each otomatis as i (i.kunci)}
                    {@const diubah = Number(i.nilai) !== Number(i.sistem)}
                    {@const perubahan = Number(i.lalu) ? Math.round(((Number(i.nilai) - i.lalu) / Math.abs(i.lalu)) * 1000) / 10 : null}
                    <tr>
                        <td class="px-5 py-2.5 text-slate-700">
                            {t(i.label)}
                            {#if diubah}
                                <span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 ring-1 ring-amber-200">{t('diubah')}</span>
                                <span class="block text-[11px] text-slate-400">{t('Sistem')}: {tampil(i.sistem, i.format)}</span>
                            {/if}
                        </td>
                        <td class="px-3 py-2 text-right font-semibold tabular-nums whitespace-nowrap text-slate-900">
                            {#if bolehUbah}
                                <div class="ml-auto flex w-44 items-center justify-end gap-1">
                                    <TextInput type={i.format === 'rupiah' ? 'rupiah' : 'number'} value={i.nilai} oninput={(v) => (i.nilai = v === '' ? 0 : Number(v))} class="text-right" />
                                    {#if diubah}
                                        <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title={t('Kembalikan ke angka sistem')} onclick={() => (i.nilai = i.sistem)}><Icon name="refresh" size={14} /></button>
                                    {/if}
                                </div>
                            {:else}
                                {tampil(i.nilai, i.format)}
                            {/if}
                        </td>
                        <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-500">{tampil(i.lalu, i.format)}</td>
                        <td class="px-5 py-2.5 text-right text-xs font-semibold whitespace-nowrap">
                            {#if perubahan === null}<span class="text-slate-300">–</span>{:else}
                                <span class={perubahan >= 0 ? 'text-emerald-600' : 'text-rose-600'}>{perubahan >= 0 ? '▲' : '▼'} {angka(Math.abs(perubahan), 1)}%</span>
                            {/if}
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </section>

    <!-- Pekerjaan lain (diisi sendiri) -->
    <section class="card mb-5 overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">{t('Pekerjaan lain (tidak tercatat di sistem)')}</h2>
                <p class="text-xs text-slate-500">{t('Bawaannya 0. Isi jumlahnya sendiri, dan tambahkan pekerjaan lain bila perlu.')}</p>
            </div>
            {#if bolehUbah}
                <AppButton size="sm" variant="secondary" icon="plus" onclick={tambahBaris}>{t('Tambah baris')}</AppButton>
            {/if}
        </div>
        <ul class="divide-y divide-slate-100">
            {#each manual as m, i (i)}
                <li class="flex flex-wrap items-center gap-3 px-5 py-2.5">
                    {#if m.tambahan && bolehUbah}
                        <input class="form-input-base min-w-48 flex-1" placeholder={t('Nama pekerjaan')} bind:value={m.label} maxlength="150" />
                    {:else}
                        <span class="min-w-48 flex-1 text-sm text-slate-700">{t(m.label)}</span>
                    {/if}
                    {#if bolehUbah}
                        <input type="number" min="0" class="form-input-base w-28 text-right tabular-nums" bind:value={m.nilai} />
                        {#if m.tambahan}
                            <input class="form-input-base w-28" placeholder={t('satuan')} bind:value={m.satuan} maxlength="30" />
                            <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => hapusBaris(i)}><Icon name="trash" size={16} /></button>
                        {:else}
                            <span class="w-28 text-xs text-slate-500">{m.satuan}</span>
                        {/if}
                    {:else}
                        <span class="text-sm font-semibold tabular-nums text-slate-900">{angka(m.nilai)} <span class="text-xs font-normal text-slate-500">{m.satuan ?? ''}</span></span>
                    {/if}
                    {#if errors[`manual.${i}.nilai`]}<p class="w-full text-xs text-rose-600">{errors[`manual.${i}.nilai`]}</p>{/if}
                </li>
            {/each}
        </ul>
    </section>

    <!-- Catatan -->
    <section class="card mb-5 grid gap-4 p-5 lg:grid-cols-3">
        {#each [{ k: 'pencapaian', l: 'Pencapaian utama' }, { k: 'kendala', l: 'Kendala' }, { k: 'rencana', l: 'Rencana bulan depan' }] as c (c.k)}
            <div>
                <p class="mb-1.5 text-sm font-medium text-slate-700">{t(c.l)}</p>
                {#if bolehUbah}
                    <textarea rows="5" class="form-input-base" bind:value={catatan[c.k]} maxlength="5000"></textarea>
                {:else}
                    <p class="min-h-20 rounded-lg bg-slate-50 p-3 text-sm whitespace-pre-line text-slate-700">{catatan[c.k] || '-'}</p>
                {/if}
            </div>
        {/each}
    </section>

    {#if bolehUbah}
        <div class="flex items-center justify-end gap-3">
            {#if laporan.diperbarui}<span class="text-xs text-slate-500">{t('Terakhir disimpan')} {laporan.diperbarui}</span>{/if}
            <AppButton icon="check" loading={processing} onclick={simpan}>{t('Simpan Laporan')}</AppButton>
        </div>
    {:else}
        <p class="text-xs text-slate-500">{t('Hanya pemilik laporan yang bisa mengubah isian dan catatan.')}</p>
    {/if}
{/if}
