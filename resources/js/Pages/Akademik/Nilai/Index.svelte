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

    let { kelas = null, filter = {}, checkpoint = '', tanggal_ujian = '', sudah_diisi = false, siswa = [], rekap = { checkpoint: [], siswa: [] }, opsi = {} } = $props();

    const MENU = 'akademik-nilai';
    const URL = '/akademik/nilai';

    const aspek = $derived(Object.entries(opsi.aspek ?? {}));
    const kkm = $derived(opsi.kkm ?? 75);
    const bolehIsi = $derived(can($page, MENU, 'create'));

    let isian = $state([]);
    let tanggal = $state('');
    let processing = $state(false);
    let errors = $state({});
    let tab = $state('isi');

    $effect(() => {
        isian = siswa.map((s) => ({ siswa_id: s.id, nama: s.nama, status_pelatihan: s.status_pelatihan, nilai: { ...s.nilai } }));
        tanggal = tanggal_ujian || opsi.hari_ini || '';
        errors = {};
    });

    const rata = (nilai) => {
        const ada = Object.values(nilai).filter((v) => v !== '' && v !== null && !Number.isNaN(Number(v)));
        return ada.length ? Math.round((ada.reduce((n, v) => n + Number(v), 0) / ada.length) * 10) / 10 : null;
    };

    const ringkasan = $derived.by(() => {
        const nilai = isian.map((b) => rata(b.nilai)).filter((v) => v !== null);
        return {
            terisi: nilai.length,
            rata: nilai.length ? Math.round((nilai.reduce((a, b) => a + b, 0) / nilai.length) * 10) / 10 : null,
            tuntas: nilai.filter((v) => v >= kkm).length,
            remedial: nilai.filter((v) => v < kkm).length,
        };
    });

    const kelasNilai = (v) => (v === '' || v === null || v === undefined ? '' : Number(v) < kkm ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50/50');
    const warnaRata = (v) => (v === null ? 'text-slate-400' : v >= kkm ? 'text-emerald-600' : 'text-rose-600');

    // Query tanpa nilai kosong; dipakai untuk pindah halaman & link PDF.
    const query = (ubah = {}) =>
        Object.fromEntries(
            Object.entries({ level: filter.level, kelas: kelas?.id, checkpoint, status: filter.status, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined),
        );
    const pindah = (ubah) => router.get(URL, query(ubah), { preserveScroll: true, preserveState: false });
    // Excel & PDF rekap memakai filter yang sama dengan halaman.
    const unduh = (jenis) => (window.location.href = `${URL}/${jenis}?${new URLSearchParams(query())}`);

    const simpan = () =>
        router.post(
            URL,
            { kelas_id: kelas.id, checkpoint, tanggal_ujian: tanggal, baris: isian.map(({ siswa_id, nilai }) => ({ siswa_id, nilai })) },
            { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r) },
        );

    // Enter pindah ke kotak di bawahnya (kolom yang sama), seperti spreadsheet.
    const kunciEnter = (e, i, a) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        document.getElementById(`nilai-${i + 1}-${a}`)?.focus();
    };

    const galat = $derived(Object.entries(errors).filter(([k]) => k.startsWith('baris.')).map(([, v]) => v)[0]);
</script>

<svelte:head>
    <title>{t('Nilai Checkpoint')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Nilai Checkpoint" description="Nilai checkpoint lima aspek (0–100) per kelas. Rata-rata di bawah KKM berarti remedial.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => unduh('ekspor')}>{t('Download Excel Rekap')}</AppButton>
            <AppButton variant="secondary" icon="filePdf" onclick={() => unduh('pdf')}>{t('Download PDF Rekap')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <SelectInput value={filter.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => pindah({ level: v, kelas: '' })} />
    <SelectInput value={kelas ? String(kelas.id) : ''} options={opsi.kelas ?? []} placeholder="Pilih kelas" onchange={(v) => pindah({ kelas: v })} />
    <SelectInput value={checkpoint} options={opsi.checkpoint ?? []} placeholder="Pilih checkpoint" onchange={(v) => pindah({ checkpoint: v })} />
    <SelectInput value={filter.status ?? ''} options={opsi.status ?? []} placeholder="Semua status" onchange={(v) => pindah({ status: v })} />
</div>

{#if !kelas}
    <div class="card">
        <EmptyState icon="layers" title="Pilih kelas dulu" description="Pilih kelas dan checkpoint di atas untuk mengisi nilai. Download Excel/PDF Rekap tanpa memilih kelas memuat semua kelas sesuai filter level." />
    </div>
{:else}
    <div class="mb-4 flex gap-1 rounded-xl bg-slate-200/60 p-1 sm:w-80">
        {#each [['isi', 'Isi Nilai'], ['rekap', 'Rekap Nilai']] as [kunci, label] (kunci)}
            <button type="button" class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === kunci ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}" onclick={() => (tab = kunci)}>{t(label)}</button>
        {/each}
    </div>

    {#if tab === 'isi' && !checkpoint}
        <div class="card">
            <EmptyState icon="star" title="Pilih checkpoint dulu" description="Pilih checkpoint di atas untuk mengisi nilainya, atau buka tab Rekap Nilai." />
        </div>
    {:else if tab === 'isi'}
        <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Siswa dinilai')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.terisi}<span class="text-sm text-slate-400">/{isian.length}</span></p></div>
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Rata-rata kelas')}</p><p class="mt-1 text-2xl font-semibold tabular-nums {warnaRata(ringkasan.rata)}">{ringkasan.rata ?? '-'}</p></div>
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Tuntas (≥ KKM :kkm)', { kkm })}</p><p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.tuntas}</p></div>
            <div class="card p-4"><p class="text-xs text-slate-500">{t('Remedial')}</p><p class="mt-1 text-2xl font-semibold text-rose-600 tabular-nums">{ringkasan.remedial}</p></div>
        </div>

        <div class="card">
            <div class="flex flex-wrap items-end gap-3 border-b border-slate-200 px-5 py-4">
                <div class="flex-1">
                    <h2 class="text-sm font-semibold text-slate-900">{checkpoint}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{kelas.nama} · {kelas.level} · {kelas.pengajar}</p>
                </div>
                <InputGroup label="Tanggal Ujian" error={errors.tanggal_ujian} required>
                    <TextInput type="date" value={tanggal} oninput={(v) => (tanggal = v)} disabled={!bolehIsi} invalid={Boolean(errors.tanggal_ujian)} />
                </InputGroup>
                {#if sudah_diisi}<Badge variant="green" dot>{t('Sudah diisi')}</Badge>{:else}<Badge variant="amber" dot>{t('Belum diisi')}</Badge>{/if}
            </div>

            {#if isian.length === 0}
                {#if filter.status}<EmptyState icon="graduation" title="Tidak ada siswa dengan status ini" description="Ganti atau kosongkan filter status." />{:else}<EmptyState icon="graduation" title="Belum ada siswa di kelas ini" description="Masukkan siswa ke kelas ini lewat menu Manajemen Siswa." />{/if}
            {:else}
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">{t('Siswa')}</th>
                                {#each aspek as [kunci, label] (kunci)}<th class="px-2 py-3 text-center">{t(label)}</th>{/each}
                                <th class="px-4 py-3 text-center">{t('Rata-rata')}</th>
                                <th class="px-4 py-3">{t('Keterangan')}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            {#each isian as b, i (b.siswa_id)}
                                {@const r = rata(b.nilai)}
                                <tr>
                                    <td class="px-4 py-2">
                                        <p class="font-medium whitespace-nowrap text-slate-800">{i + 1}. {b.nama}</p>
                                        {#if b.status_pelatihan && b.status_pelatihan !== 'Pelatihan'}<p class="text-xs text-slate-400">{t(b.status_pelatihan)}</p>{/if}
                                    </td>
                                    {#each aspek as [kunci] (kunci)}
                                        <td class="px-1.5 py-2 text-center">
                                            <input
                                                id={`nilai-${i}-${kunci}`}
                                                type="number"
                                                min="0"
                                                max="100"
                                                step="0.5"
                                                inputmode="decimal"
                                                disabled={!bolehIsi}
                                                class="form-input-base w-20 py-1.5 text-center tabular-nums {kelasNilai(b.nilai[kunci])}"
                                                value={b.nilai[kunci]}
                                                oninput={(e) => (isian[i].nilai[kunci] = e.currentTarget.value)}
                                                onkeydown={(e) => kunciEnter(e, i, kunci)}
                                            />
                                        </td>
                                    {/each}
                                    <td class="px-4 py-2 text-center font-semibold tabular-nums {warnaRata(r)}">{r ?? '-'}</td>
                                    <td class="px-4 py-2">
                                        {#if r !== null}<Badge variant={r >= kkm ? 'green' : 'red'} dot>{r >= kkm ? t('Tuntas') : t('Remedial')}</Badge>{/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                {#if galat}<p class="px-5 pt-2 text-xs text-rose-600">{galat}</p>{/if}

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-5 py-3">
                    <p class="text-xs text-slate-500">{t('Tekan Enter untuk pindah ke siswa berikutnya. Kosongkan semua nilai seorang siswa untuk menghapus nilainya di checkpoint ini.')}</p>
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
                        {#each rekap.checkpoint as c (c)}<th class="px-3 py-3 text-center whitespace-nowrap">{c.replace('Checkpoint ', 'CP ')}</th>{/each}
                        <th class="px-4 py-3 text-center">{t('Rata-rata')}</th>
                        <th class="px-4 py-3 text-center">{t('Remedial')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each rekap.siswa as r (r.id)}
                        <tr>
                            <td class="px-4 py-2.5 font-medium whitespace-nowrap text-slate-800">{r.nama}</td>
                            {#each rekap.checkpoint as c (c)}
                                <td class="px-3 py-2.5 text-center tabular-nums {warnaRata(r.nilai[c] ?? null)}">{r.nilai[c] ?? '-'}</td>
                            {/each}
                            <td class="px-4 py-2.5 text-center font-semibold tabular-nums {warnaRata(r.rata)}">{r.rata ?? '-'}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums {r.remedial ? 'text-rose-600' : 'text-slate-300'}">{r.remedial}</td>
                        </tr>
                    {:else}
                        <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500">{filter.status ? t('Tidak ada siswa dengan status ini.') : t('Belum ada siswa di kelas ini.')}</td></tr>
                    {/each}
                </tbody>
            </table>
            <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
                {rekap.checkpoint.length ? t('Angka = rata-rata lima aspek di checkpoint itu. Merah = di bawah KKM :kkm.', { kkm }) : t('Belum ada nilai checkpoint untuk kelas ini.')}
            </p>
        </div>
    {/if}
{/if}
