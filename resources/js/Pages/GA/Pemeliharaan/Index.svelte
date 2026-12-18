<script>
    import { page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import InputGroup from '../../../Components/UI/InputGroup.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { data = { data: [] }, filter = {}, ringkasan = {}, opsi = {}, lapor_aset = null } = $props();

    const MENU = 'ga-pemeliharaan';
    const URL = '/ga/pemeliharaan';

    const query = (ubah = {}) => Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const ubahFilter = (ubah) => router.get(URL, query({ page: '', ...ubah }), { preserveState: true, preserveScroll: true, replace: true });
    const adaFilter = $derived(Object.values(filter).some((v) => v));

    let form = $state(null);
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);
    let proses = $state(null);

    const kirim = (selesai) => ({ preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r), onSuccess: selesai });

    const buka = (p = null, asetId = null) => {
        errors = {};
        const aset = (opsi.aset ?? []).find((a) => a.value === String(asetId));
        form = p
            ? { id: p.id, area_id: String(p.area_id), aset_id: p.aset_id ? String(p.aset_id) : '', tanggal_lapor: p.tanggal_lapor, deskripsi: p.deskripsi, prioritas: p.prioritas, pelapor: p.pelapor ?? '' }
            : { area_id: aset?.area_id ?? '', aset_id: aset?.value ?? '', tanggal_lapor: opsi.hari_ini, deskripsi: '', prioritas: 'Sedang', pelapor: opsi.pelapor ?? '' };
    };

    // Datang dari Pemantauan Aset (?lapor=id): langsung buka form dengan aset terisi.
    onMount(() => {
        if (lapor_aset && can($page, MENU, 'create')) buka(null, lapor_aset);
        if (lapor_aset) window.history.replaceState(window.history.state, '', URL); // supaya refresh tidak membuka form lagi
    });

    // Aset yang dipilih ikut mengisi area-nya.
    const pilihAset = (v) => {
        form.aset_id = v;
        const a = (opsi.aset ?? []).find((x) => x.value === v);
        if (a?.area_id) form.area_id = a.area_id;
    };
    const opsiArea = $derived(form?.id ? opsi.semua_area ?? [] : opsi.area ?? []);

    const simpan = (e) => {
        e?.preventDefault();
        const { id, pelapor: _, ...isi } = form; // pelapor diisi server dari akun yang login
        if (id) router.put(`${URL}/${id}`, isi, kirim(() => (form = null)));
        else router.post(URL, isi, kirim(() => (form = null)));
    };

    const bukaProses = (p, status) => {
        errors = {};
        proses = { p, status, tanggal: opsi.hari_ini, catatan: status === 'Selesai' ? p.catatan ?? '' : '', biaya: '' };
    };
    const simpanProses = (e) => {
        e?.preventDefault();
        router.patch(`${URL}/${proses.p.id}/proses`, { status: proses.status, tanggal: proses.tanggal, catatan: proses.catatan, biaya: proses.biaya }, kirim(() => (proses = null)));
    };
</script>

<svelte:head>
    <title>{t('Pemeliharaan Fasilitas')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Pemeliharaan Fasilitas" description="Laporan kerusakan fasilitas kantor dan status perbaikannya.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => (window.location.href = `${URL}/ekspor?${new URLSearchParams(query())}`)}>{t('Download Excel')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Lapor Kerusakan')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-amber-200" onclick={() => router.get(URL, { status: 'Dilaporkan' })}>
        <p class="text-xs text-slate-500">{t('Belum ditangani')}</p><p class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{ringkasan.dilaporkan ?? 0}</p>
    </button>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-sky-200" onclick={() => router.get(URL, { status: 'Dikerjakan' })}>
        <p class="text-xs text-slate-500">{t('Sedang dikerjakan')}</p><p class="mt-1 text-2xl font-semibold text-sky-600 tabular-nums">{ringkasan.dikerjakan ?? 0}</p>
    </button>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-rose-200" onclick={() => router.get(URL, { status: 'terbuka', prioritas: 'Tinggi' })}>
        <p class="text-xs text-slate-500">{t('Mendesak')}</p><p class="mt-1 text-2xl font-semibold text-rose-600 tabular-nums">{ringkasan.mendesak ?? 0}</p>
        <p class="text-xs text-slate-400">{t('Prioritas tinggi, belum selesai')}</p>
    </button>
    <div class="card p-4">
        <p class="text-xs text-slate-500">{t('Selesai bulan ini')}</p><p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.selesai_bulan_ini ?? 0}</p>
        {#if ringkasan.biaya_bulan_ini}<p class="text-xs text-slate-400">{t('Biaya :n', { n: rupiah(ringkasan.biaya_bulan_ini) })}</p>{/if}
    </div>
</div>

<div class="card mt-5">
    <div class="grid items-start gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative sm:col-span-2">
            <Icon name="search" size={16} class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-slate-400" />
            <TextInput value={filter.cari ?? ''} oninput={(v) => ubahFilter({ cari: v })} placeholder="Cari kerusakan, aset, pelapor..." class="pl-9" />
        </div>
        <SelectInput value={filter.status ?? ''} options={[{ value: 'terbuka', label: 'Belum selesai' }, ...(opsi.status ?? [])]} placeholder="Semua status" onchange={(v) => ubahFilter({ status: v })} />
        <SelectInput value={filter.prioritas ?? ''} options={opsi.prioritas ?? []} placeholder="Semua prioritas" onchange={(v) => ubahFilter({ prioritas: v })} />
        <SelectInput value={filter.area ?? ''} options={opsi.semua_area ?? []} placeholder="Semua area" onchange={(v) => ubahFilter({ area: v })} />
        <div class="grid grid-cols-2 gap-2 sm:col-span-1 lg:col-span-2">
            <TextInput type="date" value={filter.dari ?? ''} placeholder="Dilapor dari" oninput={(v) => ubahFilter({ dari: v })} />
            <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga" oninput={(v) => ubahFilter({ hingga: v })} />
        </div>
    </div>

    {#if data.data.length}
        <ul class="divide-y divide-slate-100">
            {#each data.data as p (p.id)}
                <li class="flex flex-wrap items-start gap-4 px-5 py-4 {p.status === 'Selesai' ? 'bg-slate-50/40' : ''}">
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-slate-800">{p.area ?? '-'}</span>
                            {#if p.aset}<span class="flex items-center gap-1 text-sm text-slate-500"><Icon name="box" size={13} />{p.aset}</span>{/if}
                            <Badge variant={opsi.warna?.[p.status] ?? 'slate'} dot>{t(p.status)}</Badge>
                            {#if p.status !== 'Selesai'}<Badge variant={opsi.warna_prioritas?.[p.prioritas] ?? 'slate'}>{t('Prioritas :p', { p: t(p.prioritas) })}</Badge>{/if}
                        </p>
                        <p class="mt-1 text-sm whitespace-pre-line text-slate-700">{p.deskripsi}</p>
                        <p class="mt-1.5 flex flex-wrap gap-x-3 text-xs text-slate-400">
                            <span>{t('Dilapor :tgl', { tgl: p.tanggal_lapor_label })}{p.pelapor ? ` ${t('oleh :nama', { nama: p.pelapor })}` : ''}</span>
                            {#if p.tanggal_mulai}<span>{t('Mulai :tgl', { tgl: p.tanggal_mulai })}</span>{/if}
                            {#if p.tanggal_selesai}<span class="text-emerald-600">{t('Selesai :tgl (:n hari)', { tgl: p.tanggal_selesai, n: p.lama })}</span>
                            {:else if p.lama > 0}<span class={p.lama > 7 ? 'text-amber-600' : ''}>{t('Sudah :n hari', { n: p.lama })}</span>{/if}
                        </p>
                        {#if p.catatan}
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                <span class="font-medium text-slate-700">{t('Penanganan')}:</span> {p.catatan}{#if p.biaya !== null} · <span class="font-medium">{rupiah(p.biaya)}</span>{/if}
                            </p>
                        {/if}
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        {#if can($page, MENU, 'update')}
                            {#if p.status === 'Dilaporkan'}
                                <AppButton variant="secondary" icon="wrench" onclick={() => bukaProses(p, 'Dikerjakan')}>{t('Mulai Kerjakan')}</AppButton>
                            {/if}
                            {#if p.status !== 'Selesai'}
                                <AppButton icon="check" onclick={() => bukaProses(p, 'Selesai')}>{t('Selesai')}</AppButton>
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(p)}><Icon name="pencil" size={16} /></button>
                            {/if}
                        {/if}
                        {#if p.status !== 'Selesai' && can($page, MENU, 'delete')}
                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = p)}><Icon name="trash" size={16} /></button>
                        {/if}
                    </div>
                </li>
            {/each}
        </ul>
    {:else}
        <EmptyState icon="wrench" title={adaFilter ? 'Tidak ada laporan yang cocok' : 'Belum ada laporan kerusakan'} description={adaFilter ? 'Ganti atau kosongkan filter di atas.' : 'Catat kerusakan fasilitas (AC, lampu, kran, kursi, ...) lalu pantau sampai selesai diperbaiki.'} />
    {/if}
    <Pagination paginator={data} />
</div>

<!-- Form laporan -->
<Modal show={Boolean(form)} title={form?.id ? t('Ubah Laporan') : t('Lapor Kerusakan')} maxWidth="2xl" onclose={() => (form = null)}>
    {#if form}
        <form class="space-y-4" onsubmit={simpan}>
            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup label="Aset terkait" error={errors.aset_id} hint="Opsional, kalau yang rusak adalah aset terdaftar">
                    <SelectInput value={form.aset_id} options={opsi.aset ?? []} placeholder="Bukan aset / tidak terdaftar" onchange={pilihAset} />
                </InputGroup>
                <InputGroup label="Area" error={errors.area_id} required>
                    <SelectInput value={form.area_id} options={opsiArea} placeholder="Pilih area" onchange={(v) => (form.area_id = v)} invalid={Boolean(errors.area_id)} />
                </InputGroup>
            </div>
            <InputGroup label="Kerusakan" error={errors.deskripsi} required>
                <textarea rows="3" class="form-input-base {errors.deskripsi ? 'border-rose-400' : ''}" placeholder={t('Contoh: AC ruang kelas 2 tidak dingin dan menetes')} value={form.deskripsi} oninput={(e) => (form.deskripsi = e.currentTarget.value)}></textarea>
            </InputGroup>
            <div class="grid gap-4 sm:grid-cols-3">
                <InputGroup label="Prioritas" error={errors.prioritas} required>
                    <SelectInput value={form.prioritas} options={opsi.prioritas ?? []} onchange={(v) => (form.prioritas = v)} />
                </InputGroup>
                <InputGroup label="Tanggal lapor" error={errors.tanggal_lapor} required>
                    <TextInput type="date" value={form.tanggal_lapor} oninput={(v) => (form.tanggal_lapor = v)} invalid={Boolean(errors.tanggal_lapor)} />
                </InputGroup>
                <InputGroup label="Pelapor" hint={form.id ? null : 'Otomatis dari akun yang login'}>
                    <TextInput value={form.pelapor || '-'} disabled />
                </InputGroup>
            </div>
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (form = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<!-- Dikerjakan / selesai -->
<Modal show={Boolean(proses)} title={proses ? t(proses.status === 'Selesai' ? 'Tandai Selesai' : 'Mulai Dikerjakan') : ''} onclose={() => (proses = null)}>
    {#if proses}
        <form class="space-y-4" onsubmit={simpanProses}>
            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700"><span class="font-medium">{proses.p.area}</span>{proses.p.aset ? ` · ${proses.p.aset}` : ''} — {proses.p.deskripsi}</p>
            <InputGroup label={proses.status === 'Selesai' ? 'Tanggal selesai' : 'Tanggal mulai'} error={errors.tanggal} required>
                <TextInput type="date" value={proses.tanggal} oninput={(v) => (proses.tanggal = v)} invalid={Boolean(errors.tanggal)} />
            </InputGroup>
            <InputGroup label={proses.status === 'Selesai' ? 'Penanganan' : 'Catatan'} error={errors.catatan} required={proses.status === 'Selesai'} hint={proses.status === 'Selesai' ? 'Apa yang dikerjakan, oleh siapa (teknisi / vendor)' : 'Opsional, misalnya teknisi yang dipanggil'}>
                <textarea rows="3" class="form-input-base {errors.catatan ? 'border-rose-400' : ''}" value={proses.catatan} oninput={(e) => (proses.catatan = e.currentTarget.value)}></textarea>
            </InputGroup>
            {#if proses.status === 'Selesai'}
                <InputGroup label="Biaya" error={errors.biaya} hint="Opsional, dalam Rupiah">
                    <TextInput type="rupiah" value={proses.biaya} oninput={(v) => (proses.biaya = v)} invalid={Boolean(errors.biaya)} />
                </InputGroup>
                {#if proses.p.aset}<p class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">{t('Kondisi aset :aset otomatis dicatat kembali Baik di Pemantauan Aset.', { aset: proses.p.aset })}</p>{/if}
            {/if}
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (proses = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpanProses}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog show={Boolean(hapus)} title="Hapus laporan ini?" message={hapus ? `${hapus.area} · ${hapus.deskripsi}` : ''} confirmLabel="Hapus" variant="danger" onconfirm={() => router.delete(`${URL}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) })} onclose={() => (hapus = null)} />
