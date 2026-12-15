<script>
    import { inertia, page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { kelas = null, filter = {}, tanggal = '', tanggal_label = '', sudah_diisi = false, siswa = [], rekap = [], riwayat = [], pertemuan = 0, opsi = {} } = $props();

    const MENU = 'akademik-absensi';
    const URL = '/akademik/absensi';

    const bolehIsi = $derived(can($page, MENU, 'create'));
    const warna = (s) => opsi.warna?.[s] ?? 'slate';

    // Gaya tombol status (aktif/tidak) per warna.
    const GAYA = {
        green: 'border-emerald-500 bg-emerald-500 text-white',
        amber: 'border-amber-500 bg-amber-500 text-white',
        sky: 'border-sky-500 bg-sky-500 text-white',
        brand: 'border-brand-500 bg-brand-500 text-white',
        red: 'border-rose-500 bg-rose-500 text-white',
    };

    // Isian lokal, diisi ulang setiap kelas/tanggal berganti.
    let isian = $state([]);
    let processing = $state(false);
    let errors = $state({});
    let tab = $state('isi');
    let hapus = $state(false);

    $effect(() => {
        isian = siswa.map((s) => ({ siswa_id: s.id, nama: s.nama, status_pelatihan: s.status_pelatihan, status: s.status, keterangan: s.keterangan }));
        errors = {};
    });

    const hitung = $derived(Object.fromEntries((opsi.status ?? []).map((st) => [st, isian.filter((b) => b.status === st).length])));
    const belumDiisi = $derived(isian.filter((b) => !b.status).length);

    // Query tanpa nilai kosong; dipakai untuk pindah halaman & link PDF.
    const query = (ubah = {}) =>
        Object.fromEntries(
            Object.entries({ level: filter.level, kelas: kelas?.id, dari: filter.dari, hingga: filter.hingga, tanggal, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined),
        );
    const pindah = (ubah) => router.get(URL, query(ubah), { preserveScroll: true, preserveState: false });
    // Excel & PDF rekap memakai filter yang sama dengan halaman.
    const unduh = (jenis) => (window.location.href = `${URL}/${jenis}?${new URLSearchParams(query({ tanggal: '' }))}`);

    const geserHari = (n) => {
        const d = new Date(`${tanggal}T00:00:00`);
        d.setDate(d.getDate() + n);
        const baru = d.toLocaleDateString('sv-SE');
        if (baru <= opsi.hari_ini) pindah({ tanggal: baru });
    };

    const semuaHadir = () => (isian = isian.map((b) => ({ ...b, status: b.status || 'Hadir' })));
    const atur = (i, status) => (isian[i].status = isian[i].status === status ? '' : status);

    const simpan = () =>
        router.post(
            URL,
            { kelas_id: kelas.id, tanggal, baris: isian.map(({ siswa_id, status, keterangan }) => ({ siswa_id, status, keterangan })) },
            { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r) },
        );

    const hapusTanggal = () =>
        router.delete(URL, { data: { kelas_id: kelas.id, tanggal }, preserveScroll: true, onFinish: () => (hapus = false) });

    const persenWarna = (p) => (p === null ? 'text-slate-400' : p >= 90 ? 'text-emerald-600' : p >= 75 ? 'text-amber-600' : 'text-rose-600');
</script>

<svelte:head>
    <title>{t('Absensi')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Absensi" description="Catat kehadiran harian siswa per kelas. Terlambat tetap dihitung hadir.">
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
    <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari tanggal" oninput={(v) => pindah({ dari: v })} />
    <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga tanggal" oninput={(v) => pindah({ hingga: v })} />
</div>

{#if !kelas}
    <div class="card">
        <EmptyState icon="layers" title="Pilih kelas dulu" description="Pilih kelas di atas untuk mengisi absensi dan melihat rekapnya. Download Excel/PDF Rekap tanpa memilih kelas memuat semua kelas sesuai filter level." />
    </div>
{:else}
    <div class="mb-4 flex gap-1 rounded-xl bg-slate-200/60 p-1 sm:w-80">
        {#each [['isi', 'Isi Absensi'], ['rekap', 'Rekap Kehadiran']] as [kunci, label] (kunci)}
            <button type="button" class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === kunci ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}" onclick={() => (tab = kunci)}>{t(label)}</button>
        {/each}
    </div>

    {#if tab === 'isi'}
        <div class="grid gap-5 lg:grid-cols-[1fr_240px]">
            <div class="card">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
                    <div class="flex-1">
                        <h2 class="text-sm font-semibold text-slate-900">{tanggal_label}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{kelas.nama} · {kelas.level} · {kelas.pengajar}</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" class="rounded-lg border border-slate-200 p-2 text-slate-500 hover:bg-slate-50" title={t('Hari sebelumnya')} onclick={() => geserHari(-1)}><Icon name="chevronLeft" size={16} /></button>
                        <TextInput type="date" value={tanggal} oninput={(v) => v && v <= opsi.hari_ini && pindah({ tanggal: v })} class="w-44" />
                        <button type="button" class="rounded-lg border border-slate-200 p-2 text-slate-500 hover:bg-slate-50 disabled:opacity-40" title={t('Hari berikutnya')} disabled={tanggal >= opsi.hari_ini} onclick={() => geserHari(1)}><Icon name="chevronRight" size={16} /></button>
                        {#if tanggal !== opsi.hari_ini}<AppButton variant="ghost" onclick={() => pindah({ tanggal: opsi.hari_ini })}>{t('Hari ini')}</AppButton>{/if}
                    </div>
                    {#if sudah_diisi}<Badge variant="green" dot>{t('Sudah diisi')}</Badge>{:else}<Badge variant="amber" dot>{t('Belum diisi')}</Badge>{/if}
                </div>

                {#if isian.length === 0}
                    <EmptyState icon="graduation" title="Belum ada siswa di kelas ini" description="Masukkan siswa ke kelas ini lewat menu Manajemen Siswa." />
                {:else}
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-xs">
                        {#each opsi.status ?? [] as st (st)}
                            <Badge variant={warna(st)}>{t(st)}: {hitung[st] ?? 0}</Badge>
                        {/each}
                        {#if belumDiisi}<span class="text-slate-500">· {t(':n belum diisi', { n: belumDiisi })}</span>{/if}
                        {#if bolehIsi}
                            <AppButton variant="ghost" icon="check" class="ml-auto" onclick={semuaHadir}>{t('Tandai sisanya Hadir')}</AppButton>
                        {/if}
                    </div>

                    <ul class="divide-y divide-slate-100">
                        {#each isian as b, i (b.siswa_id)}
                            <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                                <div class="min-w-[160px] flex-1">
                                    <p class="text-sm font-medium text-slate-800">{i + 1}. {b.nama}</p>
                                    {#if b.status_pelatihan && b.status_pelatihan !== 'Pelatihan'}<p class="text-xs text-slate-400">{t(b.status_pelatihan)}</p>{/if}
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    {#each opsi.status ?? [] as st (st)}
                                        <button
                                            type="button"
                                            disabled={!bolehIsi}
                                            class="rounded-lg border px-2.5 py-1 text-xs font-medium transition disabled:cursor-not-allowed {b.status === st ? GAYA[warna(st)] : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50'}"
                                            onclick={() => atur(i, st)}
                                        >
                                            {t(st)}
                                        </button>
                                    {/each}
                                </div>
                                {#if b.status && b.status !== 'Hadir'}
                                    <input
                                        type="text"
                                        class="form-input-base w-full py-1.5 text-xs sm:w-48"
                                        placeholder={t('Keterangan (opsional)')}
                                        value={b.keterangan}
                                        disabled={!bolehIsi}
                                        oninput={(e) => (isian[i].keterangan = e.currentTarget.value)}
                                    />
                                {/if}
                            </li>
                        {/each}
                    </ul>

                    {#if errors.tanggal || errors.baris}<p class="px-5 pb-2 text-xs text-rose-600">{errors.tanggal ?? errors.baris}</p>{/if}

                    {#if bolehIsi}
                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                            {#if sudah_diisi && can($page, MENU, 'delete')}
                                <AppButton variant="ghost" icon="trash" onclick={() => (hapus = true)}>{t('Hapus absensi tanggal ini')}</AppButton>
                            {/if}
                            <AppButton icon="check" loading={processing} onclick={simpan}>{t('Simpan Absensi')}</AppButton>
                        </div>
                    {/if}
                {/if}
            </div>

            <div class="card h-fit">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">{t('Riwayat Pertemuan')}</h3>
                    <p class="text-xs text-slate-500">{t(':n pertemuan tercatat', { n: pertemuan })}</p>
                </div>
                <ul class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto">
                    {#each riwayat as r (r.tanggal)}
                        <li>
                            <a
                                href={`${URL}?${new URLSearchParams(query({ tanggal: r.tanggal }))}`}
                                use:inertia
                                class="flex items-center justify-between px-4 py-2 text-sm transition hover:bg-slate-50 {r.tanggal === tanggal ? 'bg-brand-50 font-medium text-brand-700' : 'text-slate-700'}"
                            >
                                <span>{r.label}</span>
                                <span class="text-xs text-slate-500 tabular-nums">{r.hadir}/{r.total}</span>
                            </a>
                        </li>
                    {:else}
                        <li class="px-4 py-5 text-center text-xs text-slate-500">{t('Belum ada absensi.')}</li>
                    {/each}
                </ul>
            </div>
        </div>
    {:else}
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Siswa')}</th>
                        {#each opsi.status ?? [] as st (st)}<th class="px-3 py-3 text-center">{t(st)}</th>{/each}
                        <th class="px-4 py-3 text-right">{t('% Hadir')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each rekap as r (r.id)}
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-800">{r.nama}</td>
                            {#each opsi.status ?? [] as st (st)}
                                <td class="px-3 py-2.5 text-center tabular-nums {r.jumlah[st] ? 'text-slate-800' : 'text-slate-300'}">{r.jumlah[st] ?? 0}</td>
                            {/each}
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums {persenWarna(r.persen)}">{r.persen === null ? '-' : `${r.persen}%`}</td>
                        </tr>
                    {:else}
                        <tr><td colspan="7" class="px-4 py-6 text-center text-sm text-slate-500">{t('Belum ada siswa di kelas ini.')}</td></tr>
                    {/each}
                </tbody>
            </table>
            <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">{t('Dari :n pertemuan. Terlambat dihitung hadir. Hijau ≥ 90%, kuning ≥ 75%, merah < 75%.', { n: pertemuan })}</p>
        </div>
    {/if}
{/if}

<ConfirmDialog
    show={hapus}
    title="Hapus absensi tanggal ini?"
    message={kelas ? t('Semua catatan kehadiran :kelas pada :tgl akan dihapus.', { kelas: kelas.nama, tgl: tanggal_label }) : ''}
    confirmLabel="Hapus"
    onconfirm={hapusTanggal}
    onclose={() => (hapus = false)}
/>
