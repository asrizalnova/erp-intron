<script>
    import { page, router } from '@inertiajs/svelte';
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
    import { t } from '../../../lib/i18n.js';

    let { data = { data: [] }, filter = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'akademik-jurnal';
    const URL = '/akademik/jurnal';

    // Query tanpa nilai kosong; dipakai untuk filter, Excel & PDF.
    const query = (ubah = {}) => Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const ubahFilter = (ubah) => router.get(URL, query(ubah), { preserveState: true, preserveScroll: true, replace: true });
    const unduh = (jenis) => (window.location.href = `${URL}/${jenis}?${new URLSearchParams(query())}`);
    const adaFilter = $derived(Object.values(filter).some((v) => v));

    let edit = $state(null);
    let form = $state({});
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (j = null) => {
        edit = j ?? {};
        form = j
            ? { tanggal: j.tanggal, kelas_id: String(j.kelas_id), materi: j.materi ?? '', kendala: j.kendala ?? '', catatan: j.catatan ?? '' }
            : { tanggal: opsi.hari_ini, kelas_id: filter.kelas ?? '', materi: '', kendala: '', catatan: '' };
        errors = {};
    };

    // Saat mengubah jurnal kelas yang sudah selesai, kelas lamanya tetap bisa dipilih.
    const opsiKelas = $derived(
        edit?.id && !(opsi.kelas_aktif ?? []).some((o) => o.value === String(edit.kelas_id)) ? [...(opsi.kelas_aktif ?? []), { value: String(edit.kelas_id), label: edit.kelas }] : (opsi.kelas_aktif ?? []),
    );

    const simpan = (e) => {
        e?.preventDefault();
        const o = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (edit = null),
        };
        if (edit?.id) router.put(`${URL}/${edit.id}`, form, o);
        else router.post(URL, form, o);
    };

    const hapusJurnal = () => router.delete(`${URL}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
</script>

<svelte:head>
    <title>{t('Jurnal Harian')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Jurnal Harian" description="Catatan materi, kendala, dan catatan mengajar harian per kelas.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => unduh('ekspor')}>{t('Download Excel Rekap')}</AppButton>
            <AppButton variant="secondary" icon="filePdf" onclick={() => unduh('pdf')}>{t('Download PDF Rekap')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Tulis Jurnal')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-3 gap-3">
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Jurnal (sesuai filter)')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total ?? 0}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Bulan ini')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.bulan_ini ?? 0}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Ada kendala')}</p><p class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{ringkasan.kendala ?? 0}</p></div>
</div>

<div class="card mt-5">
    <!-- Satu baris sejajar: cari (2 kolom), level, kelas, sensei, dari, hingga. items-start supaya tinggi kotak tidak ikut melar. -->
    <div class="grid items-start gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-7">
        <div class="relative sm:col-span-2">
            <Icon name="search" size={16} class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-slate-400" />
            <TextInput value={filter.cari ?? ''} oninput={(v) => ubahFilter({ cari: v })} placeholder="Cari materi, kendala, catatan..." class="pl-9" />
        </div>
        <SelectInput value={filter.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => ubahFilter({ level: v, kelas: '' })} />
        <SelectInput value={filter.kelas ?? ''} options={opsi.kelas ?? []} placeholder="Semua kelas" onchange={(v) => ubahFilter({ kelas: v })} />
        <SelectInput value={filter.sensei ?? ''} options={opsi.sensei ?? []} placeholder="Semua sensei" onchange={(v) => ubahFilter({ sensei: v })} />
        <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari tanggal" oninput={(v) => ubahFilter({ dari: v })} />
        <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga tanggal" oninput={(v) => ubahFilter({ hingga: v })} />
    </div>

    <ul class="divide-y divide-slate-100">
        {#each data.data as j (j.id)}
            <li class="px-5 py-4">
                <div class="flex flex-wrap items-start gap-3">
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-slate-900">{j.tanggal_label}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-500">
                            <span>{j.kelas} · {j.level}</span>
                            <span class="flex items-center gap-1"><Icon name="chalkboard" size={13} class="text-slate-400" />{j.nama_sensei}</span>
                        </p>
                    </div>
                    {#if j.kehadiran}<Badge variant="sky">{t('Hadir :n', { n: j.kehadiran })}</Badge>{/if}
                    {#if j.kendala}<Badge variant="amber" dot>{t('Ada kendala')}</Badge>{/if}
                    <div class="flex items-center gap-1">
                        {#if can($page, MENU, 'update')}
                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(j)}><Icon name="pencil" size={16} /></button>
                        {/if}
                        {#if can($page, MENU, 'delete')}
                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = j)}><Icon name="trash" size={16} /></button>
                        {/if}
                    </div>
                </div>

                <div class="mt-3 grid gap-3 text-sm lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{t('Materi')}</p>
                        <p class="mt-1 whitespace-pre-line text-slate-700">{j.materi}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{t('Kendala')}</p>
                        {#if j.kendala}
                            <p class="mt-1 rounded-lg bg-amber-50 px-3 py-2 whitespace-pre-line text-amber-900">{j.kendala}</p>
                        {:else}
                            <p class="mt-1 text-slate-400">-</p>
                        {/if}
                    </div>
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{t('Catatan')}</p>
                        <p class="mt-1 whitespace-pre-line text-slate-700">{j.catatan || '-'}</p>
                    </div>
                </div>
                {#if j.dicatat_oleh}<p class="mt-2 text-xs text-slate-400">{t('Dicatat oleh :nama', { nama: j.dicatat_oleh })}</p>{/if}
            </li>
        {/each}
    </ul>

    {#if data.data.length === 0}
        {#if adaFilter}
            <EmptyState icon="book" title="Tidak ada jurnal yang cocok" description="Ganti atau kosongkan filter di atas." />
        {:else}
            <EmptyState icon="book" title="Belum ada jurnal" description="Tulis jurnal setelah mengajar: materi yang diberikan, kendala, dan catatan untuk kelas itu." />
        {/if}
    {/if}

    <Pagination paginator={data} />
</div>

<Modal show={Boolean(edit)} title={edit?.id ? t('Ubah Jurnal') : t('Tulis Jurnal')} maxWidth="2xl" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Tanggal" error={errors.tanggal} required>
                <TextInput type="date" value={form.tanggal} oninput={(v) => (form.tanggal = v)} invalid={Boolean(errors.tanggal)} />
            </InputGroup>
            <InputGroup label="Kelas" error={errors.kelas_id} required>
                <SelectInput value={form.kelas_id} options={opsiKelas} placeholder="Pilih kelas" onchange={(v) => (form.kelas_id = v)} invalid={Boolean(errors.kelas_id)} />
            </InputGroup>
        </div>
        <InputGroup label="Materi yang diajarkan" error={errors.materi} required>
            <textarea rows="4" class="form-input-base {errors.materi ? 'border-rose-400' : ''}" placeholder={t('Contoh: いろどり入門 第3課 — kosakata keluarga, latihan percakapan perkenalan')} value={form.materi} oninput={(e) => (form.materi = e.currentTarget.value)}></textarea>
        </InputGroup>
        <InputGroup label="Kendala" error={errors.kendala} hint="Kosongkan kalau tidak ada kendala">
            <textarea rows="3" class="form-input-base" value={form.kendala} oninput={(e) => (form.kendala = e.currentTarget.value)}></textarea>
        </InputGroup>
        <InputGroup label="Catatan" error={errors.catatan}>
            <textarea rows="2" class="form-input-base" value={form.catatan} oninput={(e) => (form.catatan = e.currentTarget.value)}></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus jurnal ini?"
    message={hapus ? `${hapus.kelas} · ${hapus.tanggal_label}` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusJurnal}
    onclose={() => (hapus = null)}
/>
