<script>
    import { router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import ToggleInput from '../../../Components/UI/ToggleInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import { t } from '../../../lib/i18n.js';
    import KpiSaya from '../Saya/Index.svelte';
    import DaftarEvaluasi from '../Evaluasi/Index.svelte';

    // gabung: Direktur & Manajer, satu menu berisi Penilaian, Daftar Evaluasi, dan Resume.
    let { baris = [], ringkasan = {}, filters = {}, opsi = {}, gabung = false, tab: tabAwal = 'penilaian', penilaian = null, daftarEvaluasi = null } = $props();

    let tab = $state(tabAwal);
    const jumlahPerluNilai = $derived((penilaian?.perluDinilaiAtasan?.length ?? 0) + (penilaian?.perluDinilaiPimpinan?.length ?? 0));
    const daftarTab = $derived([
        { kunci: 'penilaian', label: 'Penilaian', badge: jumlahPerluNilai },
        { kunci: 'evaluasi', label: 'Daftar Evaluasi', badge: 0 },
        { kunci: 'resume', label: 'Resume', badge: 0 },
    ]);

    const ubah = (kunci, nilai) => {
        router.get(
            '/kpi/resume',
            { ...filters, ...(gabung ? { tab } : {}), [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // Warna kategori mengikuti urutan rubrik, dari terbaik ke terburuk.
    const warnaKategori = (kategori) =>
        ({
            Outstanding: 'brand',
            'Exceeds Expectations': 'sky',
            'Meets Expectations': 'green',
            'Needs Improvement': 'amber',
            Unsatisfactory: 'red',
        })[kategori] ?? 'slate';

    const terbesar = $derived(
        Math.max(1, ...(ringkasan.sebaran ?? []).map((s) => s.jumlah)),
    );
</script>

<svelte:head>
    <title>{t(gabung ? 'KPI Staff' : 'Resume KPI')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={gabung ? 'KPI Staff' : 'Resume KPI'}
    description={gabung
        ? 'Nilai KPI staf yang menunggu penilaianmu, pantau seluruh evaluasi, dan lihat rekap nilai akhir per periode.'
        : 'Rekap nilai akhir seluruh karyawan dalam satu periode. Halaman ini hanya membaca, penilaian tetap di KPI Saya.'}
/>

{#if gabung}
    <div class="mb-5 flex gap-1 rounded-xl bg-slate-200/60 p-1">
        {#each daftarTab as tb (tb.kunci)}
            <button
                type="button"
                class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === tb.kunci ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}"
                onclick={() => (tab = tb.kunci)}
            >
                {t(tb.label)}
                {#if tb.badge > 0}
                    <span class="ml-1.5 rounded-full bg-rose-500 px-2 py-0.5 text-xs font-semibold text-white">{tb.badge}</span>
                {/if}
            </button>
        {/each}
    </div>

    {#if tab === 'penilaian' && penilaian}
        <KpiSaya {...penilaian} tersemat={true} urlSkor="/kpi/resume" />
    {:else if tab === 'evaluasi' && daftarEvaluasi}
        <DaftarEvaluasi {...daftarEvaluasi} tersemat={true} urlDasar="/kpi/resume" kueriTambahan={{ tab: 'evaluasi' }} />
    {/if}
{/if}

{#if !gabung || tab === 'resume'}

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
    <SelectInput
        value={filters.periode ?? ''}
        options={(opsi.periode ?? []).map((p) => ({ value: p, label: p }))}
        placeholder="Pilih periode"
        onchange={(value) => ubah('periode', value)}
    />

    <SelectInput
        value={filters.jabatan ?? ''}
        options={(opsi.jabatan ?? []).map((j) => ({ value: j, label: j }))}
        placeholder="Semua jabatan"
        onchange={(value) => ubah('jabatan', value)}
    />

    <ToggleInput
        checked={Boolean(filters.hanya_selesai)}
        onchange={(value) => ubah('hanya_selesai', value)}
        label="Hanya yang sudah selesai"
        description="Sembunyikan evaluasi yang masih berjalan."
    />
</div>

{#if ringkasan.jumlah_final > 0}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card px-4 py-3">
            <p class="text-xs text-slate-500">{t('Rata-rata')}</p>
            <p class="text-2xl font-semibold text-slate-900">{ringkasan.rata_rata}%</p>
        </div>

        <div class="card px-4 py-3">
            <p class="text-xs text-slate-500">{t('Tertinggi')}</p>
            <p class="text-2xl font-semibold text-emerald-600">{ringkasan.tertinggi}%</p>
        </div>

        <div class="card px-4 py-3">
            <p class="text-xs text-slate-500">{t('Terendah')}</p>
            <p class="text-2xl font-semibold text-amber-600">{ringkasan.terendah}%</p>
        </div>

        <div class="card px-4 py-3">
            <p class="text-xs text-slate-500">{t('Sudah selesai')}</p>
            <p class="text-2xl font-semibold text-slate-900">
                {ringkasan.jumlah_final}
                <span class="text-base font-normal text-slate-400">/ {ringkasan.jumlah}</span>
            </p>
        </div>
    </div>

    <div class="card mb-5 p-4">
        <p class="mb-3 text-sm font-medium text-slate-700">{t('Sebaran kategori')}</p>

        <div class="space-y-2">
            {#each ringkasan.sebaran ?? [] as s (s.kategori)}
                <div class="flex items-center gap-3">
                    <span class="w-44 shrink-0 text-xs text-slate-600">
                        {t(s.kategori)}
                        <span class="text-slate-400">({s.min}%+)</span>
                    </span>

                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-brand-500"
                            style="width: {(s.jumlah / terbesar) * 100}%"
                        ></div>
                    </div>

                    <span class="w-8 shrink-0 text-right text-xs font-medium text-slate-700">{s.jumlah}</span>
                </div>
            {/each}
        </div>

        <p class="mt-3 text-xs text-slate-500">
            {t('Hanya evaluasi berstatus Selesai yang dihitung. Yang masih berjalan nilainya belum final karena skor tahap atasan atau pimpinan masih bisa mengubahnya.')}
        </p>
    </div>
{/if}

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Karyawan')}</th>
                    <th class="px-4 py-3">{t('Jabatan')}</th>
                    <th class="px-4 py-3">{t('Teknis')}</th>
                    <th class="px-4 py-3">{t('Personaliti')}</th>
                    <th class="px-4 py-3">{t('Total')}</th>
                    <th class="px-4 py-3">{t('Kategori')}</th>
                    <th class="px-4 py-3">{t('Multiplier')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each baris as b (b.id)}
                    <tr class="transition hover:bg-slate-50/60 {b.selesai ? '' : 'bg-slate-50/40'}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{b.nama_karyawan}</p>
                            <p class="text-xs text-slate-400">{b.nomor_dokumen}</p>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{b.jabatan}</td>
                        <td class="px-4 py-3 text-slate-600">{b.teknis_persen}%</td>
                        <td class="px-4 py-3 text-slate-600">{b.personaliti_persen}%</td>

                        <td class="px-4 py-3 font-semibold text-slate-900">{b.total_persen}%</td>

                        <td class="px-4 py-3">
                            <Badge variant={warnaKategori(b.kategori)}>{t(b.kategori)}</Badge>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{b.multiplier}</td>

                        <td class="px-4 py-3">
                            <Badge variant={opsi.warna_status?.[b.status] ?? 'slate'} dot>{t(b.status)}</Badge>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </ScrollableTable>

    {#if baris.length === 0}
        <EmptyState
            icon="chartColumn"
            title={filters.periode ? 'Belum ada evaluasi' : 'Belum ada data KPI'}
            description={filters.periode
                ? t('Tidak ada evaluasi untuk periode :periode dengan filter ini.', { periode: filters.periode })
                : 'Belum ada satu pun evaluasi KPI yang dibuat. Mulai dari menu Evaluasi KPI.'}
        />
    {/if}
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Baris berlatar abu artinya evaluasinya masih berjalan, jadi nilainya belum final dan tidak ikut dihitung di ringkasan atas. Kolom Multiplier berasal dari template Excel aslinya dan ditampilkan sebagai referensi saja, tidak dipakai menghitung apa pun.')}
</p>
{/if}
