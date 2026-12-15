<script>
    import { inertia, page, router } from '@inertiajs/svelte';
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
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar = [], filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'akademik-kelas';
    const URL = '/akademik/kelas';

    const warna = (s) => opsi.warna?.[s] ?? 'slate';
    const labelLevel = (v) => opsi.level?.find((l) => l.value === v)?.label ?? v;

    const ubahFilter = (kunci, nilai) => router.get(URL, { ...filters, [kunci]: nilai }, { preserveState: true, preserveScroll: true, replace: true });

    let edit = $state(null);
    let form = $state({});
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (k = null) => {
        edit = k ?? {};
        form = k
            ? { nama_kelas: k.nama_kelas, level: k.level, tanggal_mulai: k.tanggal_mulai, tanggal_selesai_rencana: k.tanggal_selesai_rencana, pengajar: k.pengajar, status: k.status, urutan: String(k.urutan ?? ''), catatan: k.catatan ?? '' }
            : { nama_kelas: '', level: opsi.level?.[0]?.value ?? '', tanggal_mulai: '', tanggal_selesai_rencana: '', pengajar: '', status: 'Persiapan', urutan: String(opsi.urutan_berikut ?? 1), catatan: '' };
        errors = {};
    };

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

    const hapusKelas = () => router.delete(`${URL}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
</script>

<svelte:head>
    <title>{t('Manajemen Kelas')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Manajemen Kelas" description="Kelas pelatihan bahasa Jepang: level, jadwal, sensei pengajar, dan jumlah siswanya.">
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Tambah Kelas')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    {#each Object.entries(ringkasan) as [status, n] (status)}
        <button
            type="button"
            class="card p-4 text-left transition hover:border-brand-300 {filters.status === status ? 'border-brand-400 ring-2 ring-brand-500/15' : ''}"
            onclick={() => ubahFilter('status', filters.status === status ? '' : status)}
        >
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t(status)}</p>
                <Badge variant={warna(status)} dot>{n}</Badge>
            </div>
            <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{n}</p>
            <p class="text-xs text-slate-500">{t('kelas')}</p>
        </button>
    {/each}
</div>

<div class="card mt-5">
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-3">
        <div class="relative">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput value={filters.cari ?? ''} oninput={(v) => ubahFilter('cari', v)} placeholder="Cari kelas atau sensei..." class="pl-9" />
        </div>
        <SelectInput value={filters.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => ubahFilter('level', v)} />
        <SelectInput value={filters.status ?? ''} options={opsi.status ?? []} placeholder="Semua status" onchange={(v) => ubahFilter('status', v)} />
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Kelas')}</th>
                    <th class="px-4 py-3">{t('Sensei')}</th>
                    <th class="px-4 py-3">{t('Jadwal')}</th>
                    <th class="px-4 py-3 text-center">{t('Siswa')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each daftar as k (k.id)}
                    <tr class="transition hover:bg-slate-50/60 {k.status === 'Batal' ? 'opacity-60' : ''}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{k.nama_kelas}</p>
                            <p class="text-xs text-slate-500">{labelLevel(k.level)}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <span class="flex items-center gap-1.5"><Icon name="chalkboard" size={14} class="text-slate-400" />{k.pengajar}</span>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-xs whitespace-nowrap text-slate-600">{k.periode}</p>
                            <div class="mt-1 flex items-center gap-2">
                                <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-brand-500" style="width:{k.persen}%"></div>
                                </div>
                                <span class="text-xs text-slate-500 tabular-nums">{k.persen}%</span>
                                {#if k.minggu}<span class="text-xs text-slate-400">· {t(':n minggu', { n: k.minggu })}</span>{/if}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href={`/akademik/siswa?kelas=${k.id}`} use:inertia class="font-semibold text-brand-600 tabular-nums hover:underline" title={t('Lihat siswa di kelas ini')}>{k.siswa}</a>
                            {#if k.siswa !== k.siswa_aktif}<p class="text-xs text-slate-400">{t(':n aktif', { n: k.siswa_aktif })}</p>{/if}
                        </td>
                        <td class="px-4 py-3"><Badge variant={warna(k.status)} dot>{t(k.status)}</Badge></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(k)}>
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}
                                {#if can($page, MENU, 'delete') && k.boleh_dihapus}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = k)}>
                                        <Icon name="trash" size={16} />
                                    </button>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if daftar.length === 0}
        <EmptyState icon="layers" title="Belum ada kelas" description="Tambahkan kelas, lalu masukkan siswa lewat menu Manajemen Siswa." />
    {/if}
</div>

<Modal show={Boolean(edit)} title={edit?.id ? t('Ubah Kelas') : t('Tambah Kelas')} maxWidth="lg" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Nama Kelas" error={errors.nama_kelas} required>
            <TextInput value={form.nama_kelas} oninput={(v) => (form.nama_kelas = v)} placeholder="Contoh: Batch 2 - Maret 2027" invalid={Boolean(errors.nama_kelas)} />
        </InputGroup>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Level" error={errors.level} required>
                <SelectInput value={form.level} options={opsi.level ?? []} onchange={(v) => (form.level = v)} invalid={Boolean(errors.level)} />
            </InputGroup>
            <InputGroup label="Sensei Pengajar" error={errors.pengajar} required>
                <SelectInput value={form.pengajar} options={opsi.sensei ?? []} placeholder="Pilih sensei" onchange={(v) => (form.pengajar = v)} invalid={Boolean(errors.pengajar)} />
            </InputGroup>
            <InputGroup label="Tanggal Mulai" error={errors.tanggal_mulai} required>
                <TextInput type="date" value={form.tanggal_mulai} oninput={(v) => (form.tanggal_mulai = v)} invalid={Boolean(errors.tanggal_mulai)} />
            </InputGroup>
            <InputGroup label="Rencana Selesai" error={errors.tanggal_selesai_rencana} required>
                <TextInput type="date" value={form.tanggal_selesai_rencana} oninput={(v) => (form.tanggal_selesai_rencana = v)} invalid={Boolean(errors.tanggal_selesai_rencana)} />
            </InputGroup>
            <InputGroup label="Status" error={errors.status} required>
                <SelectInput value={form.status} options={opsi.status ?? []} onchange={(v) => (form.status = v)} />
            </InputGroup>
            <InputGroup label="Urutan" error={errors.urutan} hint="Untuk mengurutkan kelas di daftar">
                <TextInput type="number" value={form.urutan} oninput={(v) => (form.urutan = v)} />
            </InputGroup>
        </div>
        {#if (opsi.sensei ?? []).length === 0}
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">{t('Belum ada sensei aktif. Tambahkan dulu di menu Manajemen Sensei.')}</p>
        {/if}
        <InputGroup label="Catatan" error={errors.catatan}>
            <textarea rows="3" class="form-input-base" value={form.catatan} oninput={(e) => (form.catatan = e.currentTarget.value)}></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus kelas ini?"
    message={hapus ? `${hapus.nama_kelas} (${hapus.periode})` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusKelas}
    onclose={() => (hapus = null)}
/>
