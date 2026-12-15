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

    let { kelas = null, filter = {}, tanggal_ujian = '', pewawancara = '', siswa = [], opsi = {} } = $props();

    const MENU = 'akademik-ujian';
    const URL = '/akademik/ujian-akhir';

    const aspek = $derived(Object.entries(opsi.aspek ?? {}));
    const kkm = $derived(opsi.kkm ?? 75);
    const minHadir = $derived(opsi.min_hadir ?? 80);
    const bolehIsi = $derived(can($page, MENU, 'create'));
    const bolehCetak = $derived(can($page, MENU, 'export'));

    let isian = $state([]);
    let tanggal = $state('');
    let penguji = $state('');
    let processing = $state(false);
    let errors = $state({});

    $effect(() => {
        isian = siswa.map((s) => ({ ...s, nilai: { ...s.nilai } }));
        tanggal = tanggal_ujian || opsi.hari_ini || '';
        penguji = pewawancara || opsi.sensei_saya || '';
        errors = {};
    });

    const angka = (v) => (v === '' || v === null || v === undefined || Number.isNaN(Number(v)) ? null : Number(v));
    const rata = (nilai) => {
        const ada = Object.values(nilai).map(angka).filter((v) => v !== null);
        return ada.length ? Math.round((ada.reduce((n, v) => n + v, 0) / ada.length) * 10) / 10 : null;
    };

    // Sama dengan aturan server: keempat aspek terisi, rata-rata ≥ KKM, kehadiran ≥ batas (kalau sudah ada absensi).
    const statusOf = (b) => {
        const v = Object.values(b.nilai).map(angka);
        if (v.every((x) => x === null)) return 'Belum diuji';
        if (v.some((x) => x === null)) return 'Belum lengkap';
        return rata(b.nilai) >= kkm && (b.hadir === null || b.hadir >= minHadir) ? 'Lulus' : 'Tidak Lulus';
    };
    const WARNA = { Lulus: 'green', 'Tidak Lulus': 'red', 'Belum lengkap': 'amber', 'Belum diuji': 'slate' };

    const ringkasan = $derived.by(() => {
        const status = isian.map(statusOf);
        const nilai = isian.map((b) => rata(b.nilai)).filter((v) => v !== null);
        return {
            diuji: status.filter((s) => s !== 'Belum diuji').length,
            rata: nilai.length ? Math.round((nilai.reduce((a, b) => a + b, 0) / nilai.length) * 10) / 10 : null,
            lulus: status.filter((s) => s === 'Lulus').length,
            tidak: status.filter((s) => s === 'Tidak Lulus').length,
        };
    });

    const kelasNilai = (v) => (angka(v) === null ? '' : angka(v) < kkm ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50/50');
    const warnaRata = (v) => (v === null ? 'text-slate-400' : v >= kkm ? 'text-emerald-600' : 'text-rose-600');
    const warnaHadir = (v) => (v === null ? 'text-slate-400' : v >= minHadir ? 'text-slate-700' : 'text-rose-600');

    // Query tanpa nilai kosong; dipakai untuk pindah halaman, Excel & PDF.
    const query = (ubah = {}) =>
        Object.fromEntries(
            Object.entries({ level: filter.level, kelas: kelas?.id, status: filter.status, dari: filter.dari, hingga: filter.hingga, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined),
        );
    const pindah = (ubah) => router.get(URL, query(ubah), { preserveScroll: true, preserveState: false });
    const unduh = (jenis) => (window.location.href = `${URL}/${jenis}?${new URLSearchParams(query())}`);
    const sertifikat = (id) => (window.location.href = `${URL}/${id}/sertifikat`);

    const simpan = () =>
        router.post(
            URL,
            { kelas_id: kelas.id, tanggal_ujian: tanggal, pewawancara: penguji, baris: isian.map(({ id, nilai, catatan }) => ({ siswa_id: id, nilai, catatan })) },
            { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r) },
        );

    const kunciEnter = (e, i, a) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        document.getElementById(`ujian-${i + 1}-${a}`)?.focus();
    };

    const galat = $derived(Object.entries(errors).filter(([k]) => k.startsWith('baris')).map(([, v]) => v)[0]);
    // Pewawancara lama yang sudah tidak aktif tetap bisa dipilih.
    const opsiSensei = $derived(penguji && !(opsi.sensei ?? []).some((o) => o.value === penguji) ? [...(opsi.sensei ?? []), { value: penguji, label: penguji }] : (opsi.sensei ?? []));
</script>

<svelte:head>
    <title>{t('Ujian Akhir')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Ujian Akhir" description="Nilai ujian akhir empat aspek (0–100) dan wawancara per kelas. Siswa yang lulus bisa dicetakkan sertifikat.">
    {#snippet actions()}
        {#if bolehCetak}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => unduh('ekspor')}>{t('Download Excel Rekap')}</AppButton>
            <AppButton variant="secondary" icon="filePdf" onclick={() => unduh('pdf')}>{t('Download PDF Rekap')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
    <SelectInput value={filter.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => pindah({ level: v, kelas: '' })} />
    <SelectInput value={kelas ? String(kelas.id) : ''} options={opsi.kelas ?? []} placeholder="Pilih kelas" onchange={(v) => pindah({ kelas: v })} />
    <SelectInput value={filter.status ?? ''} options={opsi.status ?? []} placeholder="Semua status" onchange={(v) => pindah({ status: v })} />
    <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari tanggal" oninput={(v) => pindah({ dari: v })} />
    <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga tanggal" oninput={(v) => pindah({ hingga: v })} />
</div>

{#if !kelas}
    <div class="card">
        <EmptyState icon="layers" title="Pilih kelas dulu" description="Pilih kelas di atas untuk mengisi nilai ujian akhir. Download Excel/PDF Rekap tanpa memilih kelas memuat semua kelas sesuai filter level." />
    </div>
{:else}
    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card p-4"><p class="text-xs text-slate-500">{t('Siswa diuji')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.diuji}<span class="text-sm text-slate-400">/{isian.length}</span></p></div>
        <div class="card p-4"><p class="text-xs text-slate-500">{t('Rata-rata kelas')}</p><p class="mt-1 text-2xl font-semibold tabular-nums {warnaRata(ringkasan.rata)}">{ringkasan.rata ?? '-'}</p></div>
        <div class="card p-4"><p class="text-xs text-slate-500">{t('Lulus')}</p><p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.lulus}</p></div>
        <div class="card p-4"><p class="text-xs text-slate-500">{t('Tidak Lulus')}</p><p class="mt-1 text-2xl font-semibold text-rose-600 tabular-nums">{ringkasan.tidak}</p></div>
    </div>

    <div class="card">
        <div class="flex flex-wrap items-end gap-3 border-b border-slate-200 px-5 py-4">
            <div class="flex-1">
                <h2 class="text-sm font-semibold text-slate-900">{kelas.nama}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{kelas.level} · {kelas.pengajar} · {t('Syarat lulus: rata-rata ≥ :kkm dan kehadiran ≥ :hadir%', { kkm, hadir: minHadir })}</p>
            </div>
            <InputGroup label="Tanggal Ujian" error={errors.tanggal_ujian} required>
                <TextInput type="date" value={tanggal} oninput={(v) => (tanggal = v)} disabled={!bolehIsi} invalid={Boolean(errors.tanggal_ujian)} />
            </InputGroup>
            <InputGroup label="Pewawancara" error={errors.pewawancara}>
                <SelectInput value={penguji} options={opsiSensei} placeholder="Pilih sensei" disabled={!bolehIsi} onchange={(v) => (penguji = v)} class="w-52" />
            </InputGroup>
        </div>

        {#if isian.length === 0}
            {#if filter.status || filter.dari || filter.hingga}
                <EmptyState icon="graduation" title="Tidak ada siswa yang cocok dengan filter" description="Ganti atau kosongkan filter status dan tanggal." />
            {:else}
                <EmptyState icon="graduation" title="Belum ada siswa di kelas ini" description="Masukkan siswa ke kelas ini lewat menu Manajemen Siswa." />
            {/if}
        {:else}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">{t('Siswa')}</th>
                            {#each aspek as [kunci, label] (kunci)}<th class="px-2 py-3 text-center">{t(label)}</th>{/each}
                            <th class="px-3 py-3 text-center">{t('Rata-rata')}</th>
                            <th class="px-3 py-3 text-center">{t('% Hadir')}</th>
                            <th class="px-3 py-3">{t('Keterangan')}</th>
                            <th class="px-3 py-3">{t('Catatan')}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        {#each isian as b, i (b.id)}
                            {@const r = rata(b.nilai)}
                            {@const st = statusOf(b)}
                            <tr>
                                <td class="px-4 py-2">
                                    <p class="font-medium whitespace-nowrap text-slate-800">{i + 1}. {b.nama}</p>
                                    {#if b.tanggal}<p class="text-xs text-slate-400">{t('Diuji :tgl', { tgl: b.tanggal })}</p>{/if}
                                </td>
                                {#each aspek as [kunci] (kunci)}
                                    <td class="px-1.5 py-2 text-center">
                                        <input
                                            id={`ujian-${i}-${kunci}`}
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
                                <td class="px-3 py-2 text-center font-semibold tabular-nums {warnaRata(r)}">{r ?? '-'}</td>
                                <td class="px-3 py-2 text-center tabular-nums {warnaHadir(b.hadir)}">{b.hadir === null ? '-' : `${b.hadir}%`}</td>
                                <td class="px-3 py-2">
                                    <div class="flex flex-col items-start gap-1">
                                        <Badge variant={WARNA[st]} dot>{t(st)}</Badge>
                                        {#if bolehCetak && b.ujian_id && b.status === 'Lulus' && st === 'Lulus'}
                                            <button type="button" class="text-xs font-medium whitespace-nowrap text-brand-600 hover:underline" onclick={() => sertifikat(b.ujian_id)}>{t('Download Sertifikat')}</button>
                                        {/if}
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" class="form-input-base w-48 py-1.5 text-xs" placeholder={t('Opsional')} value={b.catatan} disabled={!bolehIsi} oninput={(e) => (isian[i].catatan = e.currentTarget.value)} />
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            {#if galat}<p class="px-5 pt-2 text-xs text-rose-600">{galat}</p>{/if}

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-5 py-3">
                <p class="text-xs text-slate-500">{t('% Hadir diambil dari menu Absensi. Kosongkan semua nilai & catatan seorang siswa untuk menghapus ujiannya. Sertifikat muncul setelah nilai siswa yang lulus disimpan.')}</p>
                {#if bolehIsi}
                    <AppButton icon="check" loading={processing} onclick={simpan}>{t('Simpan Nilai')}</AppButton>
                {/if}
            </div>
        {/if}
    </div>
{/if}
