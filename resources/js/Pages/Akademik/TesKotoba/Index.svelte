<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import InputGroup from '../../../Components/UI/InputGroup.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { kelas = null, filter = {}, buku = '', bab = 1, tanggal = '', sudah_diisi = false, siswa = [], rekap = { tes: [], siswa: [] }, opsi = {} } = $props();

    const MENU = 'akademik-teskotoba';
    const URL = '/akademik/tes-kotoba';

    const target = $derived(opsi.target ?? 300);
    const bolehIsi = $derived(can($page, MENU, 'create'));

    let isian = $state([]);
    let tgl = $state('');
    let processing = $state(false);
    let errors = $state({});
    let tab = $state('isi');

    $effect(() => {
        isian = siswa.map((s) => ({ ...s }));
        tgl = tanggal || opsi.hari_ini || '';
        errors = {};
    });

    const angka = (v) => (v === '' || v === null || v === undefined || Number.isNaN(Number(v)) ? null : Number(v));
    const bulat = (v) => Math.round(v * 100) / 100;

    // Total poin kalau nilai bab ini diganti dengan isian sekarang.
    const totalBaru = (b, asli) => bulat(b.total - (angka(asli) ?? 0) + (angka(b.nilai) ?? 0));

    const ringkasan = $derived.by(() => {
        const nilai = isian.map((b) => angka(b.nilai)).filter((v) => v !== null);
        return {
            terisi: nilai.length,
            rata: nilai.length ? Math.round((nilai.reduce((a, b) => a + b, 0) / nilai.length) * 10) / 10 : null,
            lulus: isian.filter((b, i) => totalBaru(b, siswa[i]?.nilai) >= target).length,
        };
    });

    // Query tanpa nilai kosong; dipakai untuk pindah halaman & link PDF.
    const query = (ubah = {}) =>
        Object.fromEntries(
            Object.entries({ level: filter.level, kelas: kelas?.id, buku, bab: bab || '', dari: filter.dari, hingga: filter.hingga, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined),
        );
    const pindah = (ubah) => router.get(URL, query(ubah), { preserveScroll: true, preserveState: false });
    // Excel & PDF rekap memakai filter yang sama dengan halaman.
    const unduh = (jenis) => (window.location.href = `${URL}/${jenis}?${new URLSearchParams(query())}`);

    const simpan = () =>
        router.post(
            URL,
            { kelas_id: kelas.id, buku, bab, tanggal: tgl, baris: isian.map(({ id, nilai }) => ({ siswa_id: id, nilai })) },
            { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r) },
        );

    const kunciEnter = (e, i) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        document.getElementById(`kotoba-${i + 1}`)?.focus();
    };

    const galat = $derived(Object.entries(errors).filter(([k]) => k.startsWith('baris')).map(([, v]) => v)[0]);
    const persen = (v) => Math.min(100, Math.round((v / target) * 100));
</script>

<svelte:head>
    <title>{t('Tes Kotoba')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Tes Kotoba" description="Tes kosakata per bab buku いろどり. Siswa lulus kotoba kalau total poinnya mencapai target.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => unduh('ekspor')}>{t('Download Excel Rekap')}</AppButton>
            <AppButton variant="secondary" icon="filePdf" onclick={() => unduh('pdf')}>{t('Download PDF Rekap')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-3">
    <SelectInput value={filter.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => pindah({ level: v, kelas: '' })} />
    <SelectInput value={kelas ? String(kelas.id) : ''} options={opsi.kelas ?? []} placeholder="Pilih kelas" onchange={(v) => pindah({ kelas: v })} />
    <SelectInput value={buku} options={opsi.buku ?? []} placeholder="Pilih buku" onchange={(v) => pindah({ buku: v, bab: '' })} />
    <SelectInput value={bab ? String(bab) : ''} options={opsi.bab ?? []} placeholder="Pilih bab" disabled={!buku} onchange={(v) => pindah({ bab: v })} />
    <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari tanggal" oninput={(v) => pindah({ dari: v })} />
    <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga tanggal" oninput={(v) => pindah({ hingga: v })} />
</div>

{#if !kelas}
    <div class="card">
        <EmptyState icon="layers" title="Pilih kelas dulu" description="Pilih kelas, buku, dan bab di atas untuk mengisi nilai. Download Excel/PDF Rekap tanpa memilih kelas memuat semua kelas sesuai filter level." />
    </div>
{:else}
    <div class="mb-4 flex gap-1 rounded-xl bg-slate-200/60 p-1 sm:w-80">
        {#each [['isi', 'Isi Nilai'], ['rekap', 'Rekap Nilai']] as [kunci, label] (kunci)}
            <button type="button" class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === kunci ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}" onclick={() => (tab = kunci)}>{t(label)}</button>
        {/each}
    </div>

    {#if tab === 'isi' && !bab}
        <div class="card">
            <EmptyState icon="language" title="Pilih buku dan bab dulu" description="Pilih buku dan bab di atas untuk mengisi nilainya, atau buka tab Rekap Nilai." />
        </div>
    {:else if tab === 'isi'}
        <div class="mb-4 grid grid-cols-3 gap-3">
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Siswa dinilai')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.terisi}<span class="text-sm text-slate-400">/{isian.length}</span></p></div>
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Rata-rata bab ini')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.rata ?? '-'}</p></div>
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Lulus kotoba (≥ :target poin)', { target })}</p><p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.lulus}</p></div>
        </div>

        <div class="card">
            <div class="flex flex-wrap items-end gap-3 border-b border-slate-200 px-5 py-4">
                <div class="flex-1">
                    <h2 class="text-sm font-semibold text-slate-900">{buku} · Bab {bab}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{kelas.nama} · {kelas.level} · {kelas.pengajar}</p>
                </div>
                <InputGroup label="Tanggal Tes" error={errors.tanggal} required>
                    <TextInput type="date" value={tgl} oninput={(v) => (tgl = v)} disabled={!bolehIsi} invalid={Boolean(errors.tanggal)} />
                </InputGroup>
                {#if sudah_diisi}<Badge variant="green" dot>{t('Sudah diisi')}</Badge>{:else}<Badge variant="amber" dot>{t('Belum diisi')}</Badge>{/if}
            </div>

            {#if isian.length === 0}
                <EmptyState icon="graduation" title="Belum ada siswa di kelas ini" description="Masukkan siswa ke kelas ini lewat menu Manajemen Siswa." />
            {:else}
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">{t('Siswa')}</th>
                                <th class="px-2 py-3 text-center">{t('Nilai')}</th>
                                <th class="px-4 py-3">{t('Total Poin')}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            {#each isian as b, i (b.id)}
                                {@const total = totalBaru(b, siswa[i]?.nilai)}
                                <tr>
                                    <td class="px-4 py-2">
                                        <p class="font-medium whitespace-nowrap text-slate-800">{i + 1}. {b.nama}</p>
                                        {#if b.status_pelatihan && b.status_pelatihan !== 'Pelatihan'}<p class="text-xs text-slate-400">{t(b.status_pelatihan)}</p>{/if}
                                    </td>
                                    <td class="px-1.5 py-2 text-center">
                                        <input
                                            id={`kotoba-${i}`}
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.5"
                                            inputmode="decimal"
                                            disabled={!bolehIsi}
                                            class="form-input-base w-24 py-1.5 text-center tabular-nums"
                                            value={b.nilai}
                                            oninput={(e) => (isian[i].nilai = e.currentTarget.value)}
                                            onkeydown={(e) => kunciEnter(e, i)}
                                        />
                                    </td>
                                    <td class="w-1/2 px-4 py-2">
                                        <div class="flex items-center gap-3">
                                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {total >= target ? 'bg-emerald-500' : 'bg-brand-500'}" style="width: {persen(total)}%"></div>
                                            </div>
                                            <span class="w-24 text-right text-xs whitespace-nowrap tabular-nums text-slate-600">{total} / {target}</span>
                                            {#if total >= target}<Badge variant="green" dot>{t('Lulus')}</Badge>{/if}
                                        </div>
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                {#if galat}<p class="px-5 pt-2 text-xs text-rose-600">{galat}</p>{/if}

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-5 py-3">
                    <p class="text-xs text-slate-500">{t('Tekan Enter untuk pindah ke siswa berikutnya. Kosongkan nilai seorang siswa untuk menghapus nilainya di bab ini.')}</p>
                    {#if bolehIsi}
                        <AppButton icon="check" loading={processing} onclick={simpan}>{t('Simpan Nilai')}</AppButton>
                    {/if}
                </div>
            {/if}
        </div>
    {:else}
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Siswa')}</th>
                        {#each rekap.tes as x (x.kunci)}<th class="px-3 py-3 text-center whitespace-nowrap">{x.label}</th>{/each}
                        <th class="px-4 py-3 text-center">{t('Total Poin')}</th>
                        <th class="px-4 py-3">{t('Keterangan')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each rekap.siswa as r (r.id)}
                        <tr>
                            <td class="px-4 py-2.5 font-medium whitespace-nowrap text-slate-800">{r.nama}</td>
                            {#each rekap.tes as x (x.kunci)}
                                <td class="px-3 py-2.5 text-center tabular-nums {r.nilai[x.kunci] === undefined ? 'text-slate-300' : ''}">{r.nilai[x.kunci] ?? '-'}</td>
                            {/each}
                            <td class="px-4 py-2.5 text-center font-semibold tabular-nums">{r.total}</td>
                            <td class="px-4 py-2.5">{#if r.total >= target}<Badge variant="green" dot>{t('Lulus')}</Badge>{:else}<Badge variant="amber" dot>{t('Belum')}</Badge>{/if}</td>
                        </tr>
                    {:else}
                        <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-slate-500">{t('Belum ada siswa di kelas ini.')}</td></tr>
                    {/each}
                </tbody>
            </table>
            <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
                {rekap.tes.length ? t('Kolom bab mengikuti filter buku & tanggal. Total poin = jumlah nilai semua bab. Lulus kotoba kalau total mencapai :target poin.', { target }) : t('Belum ada nilai tes kotoba untuk kelas ini.')}
            </p>
        </div>
    {/if}
{/if}
