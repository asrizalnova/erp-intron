<script>
    import { router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import BuktiUpload from '../../../Components/Kpi/BuktiUpload.svelte';
    import { t } from '../../../lib/i18n.js';

    let {
        evaluasiSaya = [],
        perluDinilaiAtasan = [],
        perluDinilaiPimpinan = [],
        timSaya = [],
        opsi = {},
        // Disematkan di Resume KPI (Direktur & Manajer): tanpa judul halaman dan
        // tanpa tab "Evaluasi Saya"; skor dikirim ke rute Resume KPI.
        tersemat = false,
        urlSkor = '/kpi/saya',
    } = $props();

    // Di KPI Staff (Direktur & Manajer) cukup satu daftar: semua KPI yang perlu
    // dinilai, baik sebagai atasan maupun pimpinan.
    const tabs = $derived(
        tersemat
            ? [{ kunci: 'nilai', label: 'Perlu Saya Nilai', data: [...perluDinilaiAtasan, ...perluDinilaiPimpinan] }]
            : [
            { kunci: 'saya', label: 'Evaluasi Saya', data: evaluasiSaya },
            { kunci: 'atasan', label: 'Perlu Saya Nilai', data: perluDinilaiAtasan },
            { kunci: 'pimpinan', label: 'Penilaian Pimpinan', data: perluDinilaiPimpinan },
        ].filter((t) => t.kunci === 'saya' || t.data.length > 0),
    );

    let tab = $state(tersemat ? 'nilai' : 'saya');
    let dibuka = $state(null);

    // Nilai form per evaluasi: { [idEvaluasi]: { [idSkor]: { skor, realisasi } } }
    let isian = $state({});
    let errors = $state({});
    let processing = $state(false);

    const daftar = $derived(tabs.find((t) => t.kunci === tab)?.data ?? []);

    const skala = $derived(
        Array.from(
            { length: (opsi.skor_maks ?? 5) - (opsi.skor_min ?? 1) + 1 },
            (_, i) => (opsi.skor_min ?? 1) + i,
        ),
    );

    // Detail evaluasi dibuka lewat ikon mata di popup; ambil data terbaru dari props.
    const detail = $derived([...evaluasiSaya, ...perluDinilaiAtasan, ...perluDinilaiPimpinan].find((e) => e.id === dibuka) ?? null);

    const buka = (ev) => {
        dibuka = ev.id;
        errors = {};

        if (!isian[ev.id]) {
            // Prefill dari skor tahap ini kalau sudah pernah diisi sebagian.
            const awal = {};

            for (const ind of ev.indikator) {
                awal[ind.id] = { skor: '', realisasi: ind.realisasi ?? '' };
            }

            isian[ev.id] = awal;
        }
    };

    const setSkor = (evId, indId, nilai) => {
        isian[evId][indId].skor = nilai;
    };

    const terisi = (ev) =>
        ev.indikator.filter((i) => isian[ev.id]?.[i.id]?.skor !== '' && isian[ev.id]?.[i.id]?.skor != null).length;

    const submit = (ev) => {
        const payload = ev.indikator.map((i) => ({
            id: i.id,
            skor: isian[ev.id][i.id].skor,
            realisasi: ev.isi_realisasi ? isian[ev.id][i.id].realisasi : undefined,
        }));

        router.put(
            `${urlSkor}/${ev.id}/skor`,
            { skor: payload },
            {
                preserveScroll: true,
                onStart: () => (processing = true),
                onFinish: () => (processing = false),
                onError: (received) => (errors = received),
                onSuccess: () => {
                    errors = {};
                    dibuka = null;
                },
            },
        );
    };

    const warnaKategori = (kategori) =>
        ({
            Outstanding: 'green',
            'Exceeds Expectations': 'green',
            'Meets Expectations': 'sky',
            'Needs Improvement': 'amber',
            Unsatisfactory: 'red',
        })[kategori] ?? 'slate';
</script>

<svelte:head>
    {#if !tersemat}<title>{t('KPI Saya')} - ERP Intron</title>{/if}
</svelte:head>

{#if !tersemat}
    <PageHeader
        title="KPI Saya"
        description="Penilaian kinerja kamu, dan penilaian yang menunggu giliranmu."
    />
{/if}

{#if timSaya.length}
    <!-- Bawahan langsung: menjelaskan kenapa seseorang belum bisa dinilai -->
    <div class="card mb-5 overflow-hidden">
        <div class="border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold text-slate-900">{t('Tim Saya')}</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {t('Bawahan langsungmu. Kamu baru bisa menilai setelah HR membuat evaluasi dan karyawan mengisi Evaluasi Mandiri.')}
            </p>
        </div>
        <ScrollableTable>
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">{t('Karyawan')}</th>
                        <th class="px-4 py-2.5 font-medium">{t('Periode')}</th>
                        <th class="px-4 py-2.5 font-medium">{t('Status')}</th>
                        <th class="px-4 py-2.5 font-medium">{t('Keterangan')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each timSaya as b (b.username)}
                        <tr>
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-slate-800">{b.nama}</p>
                                <p class="text-xs text-slate-500">{b.jabatan ?? t('Jabatan belum diisi')}</p>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-600">{b.periode ?? '-'}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <Badge variant={opsi.warna?.[b.status] ?? 'slate'} dot>{t(b.status)}</Badge>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">
                                {#if b.giliran_saya}
                                    <button
                                        type="button"
                                        class="font-medium text-brand-600 hover:text-brand-700"
                                        onclick={() => {
                                            // Langsung buka popup penilaian, sama seperti ikon mata.
                                            tab = tersemat ? 'nilai' : 'atasan';
                                            const ev = perluDinilaiAtasan.find((e) => e.id === b.evaluasi_id);
                                            if (ev) buka(ev);
                                        }}
                                    >
                                        {b.tindakan} {t('Buka')} →
                                    </button>
                                {:else}
                                    {b.tindakan}
                                {/if}
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </ScrollableTable>
    </div>
{/if}

{#if tabs.length > 1}
    <div class="mb-5 flex gap-1 rounded-xl bg-slate-200/60 p-1">
        {#each tabs as tb (tb.kunci)}
            <button
                type="button"
                class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === tb.kunci
                    ? 'bg-white text-slate-900 shadow-sm'
                    : 'text-slate-600 hover:text-slate-900'}"
                onclick={() => (tab = tb.kunci)}
            >
                {t(tb.label)}
                <span class="ml-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">
                    {tb.data.length}
                </span>
            </button>
        {/each}
    </div>
{/if}

<div class="space-y-4">
    {#each daftar as ev (ev.id)}
        <div class="card overflow-hidden">
            <!-- Ringkasan evaluasi; detail lewat ikon mata -->
            <div class="flex w-full items-center gap-4 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 font-medium text-slate-800">
                        {ev.periode}
                        <Badge variant={opsi.warna?.[ev.status] ?? 'slate'} dot>{t(ev.status)}</Badge>
                        {#if ev.boleh_isi}
                            <Badge variant="amber">{t('Giliran kamu')}</Badge>
                        {/if}
                        {#if ev.lewat_batas_mandiri}
                            <Badge variant="red">{t('Terlambat')}</Badge>
                        {/if}
                    </p>
                    {#if ev.batas_mandiri && ev.status === 'Menunggu Mandiri'}
                        <p class="mt-0.5 text-xs {ev.lewat_batas_mandiri ? 'text-rose-600' : 'text-amber-700'}">
                            {ev.lewat_batas_mandiri
                                ? t('Batas isi mandiri (:batas) sudah lewat. Hubungi HR untuk membuka kembali.', { batas: ev.batas_mandiri })
                                : t('Batas isi mandiri: :batas', { batas: ev.batas_mandiri })}
                        </p>
                    {/if}
                    <p class="mt-0.5 truncate text-xs text-slate-500">
                        {ev.nama_karyawan} &middot; {ev.jabatan}
                        {#if ev.nomor_dokumen}
                            <span class="text-slate-300">&middot;</span> {ev.nomor_dokumen}
                        {/if}
                    </p>
                </div>

                <div class="hidden text-right sm:block">
                    <p class="text-lg font-semibold text-slate-900">{ev.total_persen}%</p>
                    <Badge variant={warnaKategori(ev.kategori)}>{t(ev.kategori)}</Badge>
                </div>

                <button
                    type="button"
                    class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                    title={t('Lihat detail')}
                    aria-label={t('Lihat detail')}
                    onclick={() => buka(ev)}
                >
                    <Icon name="eye" size={18} />
                </button>
            </div>
        </div>
    {/each}
</div>

<!-- Detail evaluasi -->
<Modal show={Boolean(detail)} title={detail ? `${detail.periode} · ${detail.nama_karyawan}` : ''} maxWidth="6xl" onclose={() => (dibuka = null)}>
    {#if detail}
        {@const ev = detail}
        <p class="-mt-2 mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <Badge variant={opsi.warna?.[ev.status] ?? 'slate'} dot>{t(ev.status)}</Badge>
            {#if ev.boleh_isi}<Badge variant="amber">{t('Giliran kamu')}</Badge>{/if}
            {ev.jabatan}{#if ev.nomor_dokumen} · {ev.nomor_dokumen}{/if}
            <span class="ml-auto"><Badge variant={warnaKategori(ev.kategori)}>{t(ev.kategori)}</Badge></span>
        </p>
                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <!-- Pecahan nilai -->
                    <div class="grid grid-cols-2 gap-3 border-b border-slate-200 p-4 sm:grid-cols-4">
                        <div>
                            <p class="text-xs text-slate-500">{t('Teknis (maks :n%)', { n: opsi.bobot_teknis })}</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{ev.teknis_persen}%</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">{t('Personaliti (maks :n%)', { n: opsi.bobot_personaliti })}</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{ev.personaliti_persen}%</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">{t('Total')}</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{ev.total_persen}%</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">{t('Atasan Penilai')}</p>
                            <p class="mt-0.5 truncate font-semibold text-slate-900">{ev.atasan_username ?? '-'}</p>
                        </div>
                    </div>

                    {#if errors.skor}
                        <p class="border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs text-rose-700">
                            {errors.skor}
                        </p>
                    {/if}

                    <ScrollableTable>
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">{t('Indikator')}</th>
                                    <th class="px-4 py-3 whitespace-nowrap">{t('Bobot')}</th>
                                    <th class="px-4 py-3">{t('Realisasi')}</th>
                                    <th class="px-4 py-3 whitespace-nowrap">{t('Mandiri')}</th>
                                    <th class="px-4 py-3 whitespace-nowrap">{t('Atasan')}</th>
                                    <th class="px-4 py-3 whitespace-nowrap">{t('Pimpinan')}</th>

                                    {#if ev.boleh_isi}
                                        <th class="px-4 py-3 whitespace-nowrap">{t('Skor Kamu')}</th>
                                    {:else}
                                        <th class="px-4 py-3 whitespace-nowrap">{t('Nilai')}</th>
                                    {/if}

                                    <th class="px-4 py-3 whitespace-nowrap">{t('Bukti')}</th>
                                </tr>
                            </thead>
                           
                            <tbody class="divide-y divide-slate-100">
                                {#each ev.indikator as ind (ind.id)}
                                    <tr class="align-top">
                                        <!-- Indikator -->
                                        <td class="px-4 py-3">
                                            <Badge variant={ind.jenis === 'Teknis' ? 'sky' : 'slate'}>
                                                {t(ind.jenis)}
                                            </Badge>
                                            <p class="mt-1 font-medium text-slate-800">
                                                {ind.area_fokus}
                                            </p>
                                            <p class="mt-0.5 max-w-sm text-xs text-slate-500">
                                                {ind.kpi_target}
                                            </p>
                                        </td>

                                        <!-- Bobot -->
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                            {ind.bobot}%
                                        </td>

                                        <!-- Realisasi -->
                                        <td class="px-4 py-3">
                                            {#if ev.boleh_isi && ev.isi_realisasi}
                                                <textarea
                                                    rows="2"
                                                    class="form-input-base min-w-[180px] text-xs"
                                                    placeholder={t('Apa yang sudah dicapai?')}
                                                    value={isian[ev.id]?.[ind.id]?.realisasi ?? ''}
                                                    oninput={(e) =>
                                                        (isian[ev.id][ind.id].realisasi = e.currentTarget.value)}
                                                ></textarea>
                                            {:else}
                                                <p class="max-w-xs text-xs text-slate-600">
                                                    {ind.realisasi ?? '-'}
                                                </p>
                                            {/if}
                                        </td>

                                        <!-- Skor Mandiri -->
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                            {ind.skor_mandiri ?? '-'}
                                        </td>

                                        <!-- Skor Atasan -->
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                            {ind.skor_atasan ?? '-'}
                                        </td>

                                        <!-- Skor Pimpinan -->
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                            {ind.skor_pimpinan ?? '-'}
                                        </td>

                                        <!-- Skoring -->
                                        <td class="px-4 py-3">
                                            {#if ev.boleh_isi}
                                                <select
                                                    class="form-input-base w-36 text-xs"
                                                    value={isian[ev.id]?.[ind.id]?.skor ?? ''}
                                                    onchange={(e) =>
                                                        setSkor(
                                                            ev.id,
                                                            ind.id,
                                                            e.currentTarget.value === ''
                                                                ? ''
                                                                : Number(e.currentTarget.value),
                                                        )}
                                                >
                                                    <option value="">{t('Pilih skor')}</option>
                                                    {#each skala as n (n)}
                                                        <option value={n}>
                                                            {n} - {t(({
                                                                1: 'Sangat Kurang',
                                                                2: 'Kurang',
                                                                3: 'Cukup',
                                                                4: 'Baik',
                                                                5: 'Sangat Baik',
                                                            })[n] ?? 'Skor :n', { n })}
                                                        </option>
                                                    {/each}
                                                </select>
                                            {:else}
                                                <span class="font-medium text-slate-800">
                                                    {ind.skor_efektif || '-'}
                                                </span>
                                                <span class="block text-xs text-slate-400">
                                                    {ind.kontribusi}%
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- Bukti -->
                                        <td class="px-4 py-3">
                                            <BuktiUpload
                                                indikator={ind}
                                                bolehUnggah={ev.boleh_unggah_bukti}
                                                bolehNilai={ev.boleh_nilai_bukti}
                                            />
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>

                        </table>
                    </ScrollableTable>

                </div>
    {/if}

    {#snippet footer()}
        {#if detail?.boleh_isi}
            <p class="mr-auto text-xs text-slate-500">
                {t('Terisi :a dari :b indikator. Semua harus diisi sebelum tahap ini bisa disubmit.', { a: terisi(detail), b: detail.indikator.length })}
            </p>
            <AppButton variant="secondary" onclick={() => (dibuka = null)}>{t('Tutup')}</AppButton>
            <AppButton loading={processing} disabled={terisi(detail) < detail.indikator.length} onclick={() => submit(detail)}>
                {t('Submit :status', { status: t(detail.status) })}
            </AppButton>
        {:else}
            <AppButton variant="secondary" onclick={() => (dibuka = null)}>{t('Tutup')}</AppButton>
        {/if}
    {/snippet}
</Modal>

{#if daftar.length === 0}
    <EmptyState
        icon="chartColumn"
        title={tersemat ? 'Tidak ada KPI yang perlu dinilai' : 'Belum ada evaluasi'}
        description={tab === 'saya'
            ? 'HR belum membuat periode evaluasi KPI untuk kamu.'
            : 'Tidak ada evaluasi yang menunggu penilaianmu.'}
    />
{/if}

<p class="mt-4 text-xs text-slate-500">
    {t('Penilaian berjalan tiga tahap berurutan: Mandiri oleh kamu sendiri, lalu Atasan, lalu Pimpinan. Tahap berikutnya baru terbuka setelah tahap sebelumnya disubmit lengkap. Nilai akhir memakai skor dari tahap terakhir yang sudah terisi.')}
</p>
<p class="mt-2 text-xs text-slate-500">
    {t('Bukti pendukung bisa diunggah satu berkas per indikator, maksimal 5 MB, berupa PDF, gambar, Word, atau Excel. Yang dinilai boleh mengganti buktinya sampai evaluasi berstatus Selesai, jadi bukti yang ditolak atasan masih bisa diperbaiki. Mengganti berkas menghapus penilaian bukti sebelumnya, karena penilaian itu menyangkut berkas yang lama.')}
</p>