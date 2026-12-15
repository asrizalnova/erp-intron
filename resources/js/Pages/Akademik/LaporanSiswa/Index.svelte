<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { kelas = null, filter = {}, bulan_label = '', siswa = [], opsi = {} } = $props();

    const MENU = 'akademik-laporan';
    const URL = '/akademik/laporan-siswa';

    const bolehCatat = $derived(can($page, MENU, 'update'));
    const bolehCetak = $derived(can($page, MENU, 'export'));
    const kkm = $derived(opsi.kkm ?? 75);
    const target = $derived(opsi.target_kotoba ?? 300);

    let isian = $state([]);
    let processing = $state(false);
    let errors = $state({});

    $effect(() => {
        isian = siswa.map((s) => ({ ...s }));
        errors = {};
    });

    // Ada catatan yang diubah tapi belum disimpan.
    const berubah = $derived(isian.some((b, i) => b.catatan_sensei !== siswa[i]?.catatan_sensei || b.catatan_orang_tua !== siswa[i]?.catatan_orang_tua));

    const query = (ubah = {}) => Object.fromEntries(Object.entries({ level: filter.level, kelas: kelas?.id, bulan: filter.bulan, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const pindah = (ubah) => router.get(URL, query(ubah), { preserveScroll: true, preserveState: false });
    // Geser bulan dengan tombol ‹ ›; daftar bulan urut terbaru dulu.
    const posisiBulan = $derived((opsi.bulan ?? []).findIndex((o) => o.value === filter.bulan));
    const geserBulan = (n) => {
        const tujuan = (opsi.bulan ?? [])[posisiBulan - n];
        if (tujuan) pindah({ bulan: tujuan.value });
    };
    const unduh = (siswaId = null) => (window.location.href = `${URL}/pdf?${new URLSearchParams(query(siswaId ? { siswa: siswaId } : {}))}`);

    const simpan = () =>
        router.post(
            URL,
            { kelas_id: kelas.id, bulan: filter.bulan, baris: isian.map(({ id, catatan_sensei, catatan_orang_tua }) => ({ siswa_id: id, catatan_sensei, catatan_orang_tua })) },
            { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r) },
        );

    const persen = (v) => (v === null || v === undefined ? '-' : `${v}%`);
    const warnaHadir = (v) => (v === null ? 'text-slate-400' : v >= 90 ? 'text-emerald-600' : v >= 75 ? 'text-amber-600' : 'text-rose-600');
    const warnaNilai = (v) => (v === null ? 'text-slate-400' : v >= kkm ? 'text-emerald-600' : 'text-rose-600');
    const galat = $derived(Object.entries(errors).filter(([k]) => k.startsWith('baris')).map(([, v]) => v)[0]);
</script>

<svelte:head>
    <title>{t('Laporan Siswa')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Laporan Siswa" description="Laporan perkembangan bulanan per siswa (PDF): kehadiran, nilai checkpoint, tes kotoba, pelanggaran, dan catatan sensei & orang tua.">
    {#snippet actions()}
        {#if kelas && bolehCetak && siswa.length}
            <AppButton icon="filePdf" onclick={() => unduh()}>{t('Download PDF Semua Siswa')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card mb-5 grid items-start gap-3 p-4 sm:grid-cols-3">
    <SelectInput value={filter.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => pindah({ level: v, kelas: '' })} />
    <SelectInput value={kelas ? String(kelas.id) : ''} options={opsi.kelas ?? []} placeholder="Pilih kelas" onchange={(v) => pindah({ kelas: v })} />
    <!-- Bulan: ‹ pilihan › setinggi kotak lain (items-stretch). -->
    <div class="flex items-stretch gap-1.5">
        <button type="button" class="flex w-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-500 shadow-sm transition hover:bg-slate-50 hover:text-slate-700 disabled:cursor-not-allowed disabled:opacity-40" title={t('Bulan sebelumnya')} disabled={posisiBulan < 0 || posisiBulan >= (opsi.bulan ?? []).length - 1} onclick={() => geserBulan(-1)}><Icon name="chevronLeft" size={16} /></button>
        <SelectInput value={filter.bulan ?? ''} options={opsi.bulan ?? []} onchange={(v) => pindah({ bulan: v })} class="min-w-0 flex-1" />
        <button type="button" class="flex w-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-500 shadow-sm transition hover:bg-slate-50 hover:text-slate-700 disabled:cursor-not-allowed disabled:opacity-40" title={t('Bulan berikutnya')} disabled={posisiBulan <= 0} onclick={() => geserBulan(1)}><Icon name="chevronRight" size={16} /></button>
    </div>
</div>

{#if !kelas}
    <div class="card">
        <EmptyState icon="filePdf" title="Pilih kelas dulu" description="Pilih kelas dan bulan di atas untuk melihat ringkasan, mengisi catatan, dan mengunduh laporan PDF siswa." />
    </div>
{:else if isian.length === 0}
    <div class="card">
        <EmptyState icon="graduation" title="Belum ada siswa di kelas ini" description="Masukkan siswa ke kelas ini lewat menu Manajemen Siswa." />
    </div>
{:else}
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{t('Laporan :bulan', { bulan: bulan_label })}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{kelas.nama} · {kelas.level} · {kelas.pengajar}</p>
        </div>

        <ul class="divide-y divide-slate-100">
            {#each isian as b, i (b.id)}
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                        <div class="min-w-[180px] flex-1">
                            <p class="font-medium text-slate-800">{i + 1}. {b.nama}</p>
                            {#if b.status_pelatihan && b.status_pelatihan !== 'Pelatihan'}<p class="text-xs text-slate-400">{t(b.status_pelatihan)}</p>{/if}
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-slate-500">{t('Hadir bulan ini')}</p>
                            <p class="font-semibold tabular-nums {warnaHadir(b.hadir_bulan)}">{persen(b.hadir_bulan)}</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-slate-500">{t('Hadir total')}</p>
                            <p class="font-semibold tabular-nums {warnaHadir(b.hadir_total)}">{persen(b.hadir_total)}</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-slate-500">{t('Rata checkpoint')}</p>
                            <p class="font-semibold tabular-nums {warnaNilai(b.rata_checkpoint)}">{b.rata_checkpoint ?? '-'}</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-slate-500">{t('Kotoba')}</p>
                            <p class="font-semibold tabular-nums {b.kotoba >= target ? 'text-emerald-600' : 'text-slate-700'}">{b.kotoba}<span class="text-xs font-normal text-slate-400">/{target}</span></p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-slate-500">{t('Pelanggaran')}</p>
                            {#if b.poin_pelanggaran}<Badge variant="red">{t(':n poin', { n: b.poin_pelanggaran })}</Badge>{:else}<p class="font-semibold text-slate-300">0</p>{/if}
                        </div>
                        {#if bolehCetak}
                            <AppButton variant="secondary" icon="filePdf" onclick={() => unduh(b.id)}>{t('Download PDF')}</AppButton>
                        {/if}
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-xs font-medium text-slate-600">{t('Catatan Sensei')}</span>
                            <textarea rows="2" class="form-input-base mt-1 text-sm" disabled={!bolehCatat} placeholder={t('Perkembangan, sikap, saran belajar...')} value={b.catatan_sensei} oninput={(e) => (isian[i].catatan_sensei = e.currentTarget.value)}></textarea>
                        </label>
                        <label class="block">
                            <span class="text-xs font-medium text-slate-600">{t('Catatan Orang Tua / Wali')}</span>
                            <textarea rows="2" class="form-input-base mt-1 text-sm" disabled={!bolehCatat} placeholder={t('Opsional — boleh dikosongkan dan ditulis tangan di PDF')} value={b.catatan_orang_tua} oninput={(e) => (isian[i].catatan_orang_tua = e.currentTarget.value)}></textarea>
                        </label>
                    </div>
                </li>
            {/each}
        </ul>

        {#if galat}<p class="px-5 pt-2 text-xs text-rose-600">{galat}</p>{/if}

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-5 py-3">
            <p class="text-xs text-slate-500">
                {berubah ? t('Ada catatan yang belum disimpan. Simpan dulu sebelum mengunduh PDF supaya catatannya ikut tercetak.') : t('Catatan tersimpan per bulan. Nilai & kotoba dihitung sampai akhir bulan yang dipilih.')}
            </p>
            {#if bolehCatat}
                <AppButton icon="check" loading={processing} disabled={!berubah} onclick={simpan}>{t('Simpan Catatan')}</AppButton>
            {/if}
        </div>
    </div>
{/if}
