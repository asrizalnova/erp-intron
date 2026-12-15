<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import LeadFormModal from '../../../Components/Forms/LeadFormModal.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import InputGroup from '../../../Components/UI/InputGroup.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { leads, filters: initialFilters = {}, statistik = [], total = 0, opsi = {} } = $props();

    const MENU = 'marketing';

    const filters = createFilters(
        '/marketing/calon-siswa',
        {
            search: initialFilters.search ?? '',
            status: initialFilters.status ?? '',
            sumber: initialFilters.sumber ?? '',
            batch: initialFilters.batch ?? '',
            program: initialFilters.program ?? '',
        },
        ['leads', 'statistik', 'total'],
    );

    const asOptions = (list = []) => list.map((item) => ({ value: item, label: item }));

    // Warna badge per status, mengikuti urutan perjalanan calon siswa:
    // abu untuk awal, biru saat diproses, hijau kalau lulus, merah kalau berhenti.
    const statusVariant = {
        Dihubungi: 'sky',
        'Siap Psikotes': 'amber',
        'Lulus Psikotes': 'green',
        'Tidak Lanjut': 'red',
        Tolak: 'red',
    };

    // Kelola batch: hanya Superadmin (opsi.kelola_batch null untuk role lain).
    let kelolaBatch = $state(false);
    let batchBaru = $state({ nomor: '', bulan: '', tahun: String(new Date().getFullYear()) });
    let errorsBatch = $state({});
    let prosesBatch = $state(false);
    let hapusBatch = $state(null);
    const nomorOpsi = Array.from({ length: 100 }, (_, i) => ({ value: String(i + 1), label: `Batch ${i + 1}` }));
    const tahunOpsi = Array.from({ length: 6 }, (_, i) => String(new Date().getFullYear() - 1 + i)).map((y) => ({ value: y, label: y }));
    const tambahBatch = (e) => {
        e?.preventDefault();
        router.post('/marketing/batch', batchBaru, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (prosesBatch = true),
            onFinish: () => (prosesBatch = false),
            onError: (r) => (errorsBatch = r),
            onSuccess: () => {
                errorsBatch = {};
                batchBaru = { ...batchBaru, nomor: '' };
            },
        });
    };

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const openCreate = () => {
        editing = null;
        showForm = true;
    };

    const openEdit = (lead) => {
        editing = lead;
        showForm = true;
    };

    const destroy = () => {
        processing = true;

        router.delete(`/marketing/calon-siswa/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Calon Siswa')} - ERP Intron</title>
</svelte:head>

<PageHeader title={t('Calon Siswa')} description="Data calon siswa dari pendaftaran sampai hasil psikotes.">
    {#snippet actions()}
        {#if opsi.kelola_batch}
            <AppButton variant="secondary" icon="layers" onclick={() => (kelolaBatch = true)}>{t('Kelola Batch')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={openCreate}>{t('Tambah Calon Siswa')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<!-- Ringkasan per status. Diklik untuk memfilter tabel di bawahnya. -->
<div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
    <!-- Total semua calon siswa di sistem; klik untuk menampilkan semua status. -->
    <button
        type="button"
        class="card px-4 py-3 text-left transition hover:border-brand-300 hover:shadow-sm {!filters.values.status ? 'border-brand-400 ring-1 ring-brand-200' : ''}"
        onclick={() => filters.set('status', '')}
    >
        <p class="truncate text-xs font-medium text-slate-500">{t('Total calon siswa')}</p>
        <p class="mt-1 text-xl font-semibold text-slate-900">{total}</p>
    </button>
    {#each statistik as item (item.status)}
        <button
            type="button"
            class="card px-4 py-3 text-left transition hover:border-brand-300 hover:shadow-sm {filters.values
                .status === item.status
                ? 'border-brand-400 ring-1 ring-brand-200'
                : ''}"
            onclick={() => filters.set('status', filters.values.status === item.status ? '' : item.status)}
        >
            <p class="truncate text-xs font-medium text-slate-500">{item.status}</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{item.jumlah}</p>
        </button>
    {/each}
</div>

<div class="card overflow-hidden">
    <!-- Filter -->
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="relative lg:col-span-2">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput
                value={filters.values.search}
                oninput={(value) => filters.set('search', value)}
                placeholder="Cari nama, kontak, kota, batch..."
                class="pl-9"
            />
        </div>

        <SelectInput
            value={filters.values.status}
            options={asOptions(opsi.status)}
            placeholder="Semua status"
            onchange={(value) => filters.set('status', value)}
        />

        <SelectInput
            value={filters.values.sumber}
            options={asOptions(opsi.sumber)}
            placeholder="Semua sumber"
            onchange={(value) => filters.set('sumber', value)}
        />

        <SelectInput
            value={filters.values.batch}
            options={asOptions(opsi.batch_terpakai)}
            placeholder="Semua batch"
            onchange={(value) => filters.set('batch', value)}
        />

        <div class="flex gap-2">
            <SelectInput
                value={filters.values.program}
                options={asOptions(opsi.program)}
                placeholder="Semua program"
                onchange={(value) => filters.set('program', value)}
            />

            {#if filters.hasActive}
                <AppButton variant="ghost" icon="close" title="Reset filter" onclick={() => filters.reset()} />
            {/if}
        </div>
    </div>

    <!-- Tabel -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Calon Siswa')}</th>
                    <th class="px-4 py-3">{t('Asal')}</th>
                    <th class="px-4 py-3">{t('Sumber')}</th>
                    <th class="px-4 py-3">{t('Batch')}</th>
                    <th class="px-4 py-3">{t('Skema')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3">{t('PIC')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each leads.data as lead (lead.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{lead.nama_calon}</p>
                            <p class="text-xs text-slate-500">
                                {lead.kontak ?? t('Tanpa kontak')}
                                <span class="text-slate-300">&middot;</span>
                                {lead.tanggal_masuk_tampil ?? '-'}
                            </p>
                        </td>

                        <td class="px-4 py-3 text-slate-600">
                            <p>{lead.kota_kabupaten ?? '-'}</p>
                            <p class="text-xs text-slate-400">{lead.provinsi ?? ''}</p>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{lead.sumber}</td>
                        <td class="px-4 py-3 text-slate-600">{lead.batch ?? '-'}</td>

                        <td class="px-4 py-3">
                            <span class="text-slate-600">{lead.skema_pembayaran}</span>
                            {#if lead.program}
                                <Badge variant="slate">{lead.program}</Badge>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <Badge variant={statusVariant[lead.status] ?? 'slate'} dot>{t(lead.status)}</Badge>
                        </td>

                        <td class="px-4 py-3 text-xs text-slate-500">{lead.pic}</td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah data')}
                                        onclick={() => openEdit(lead)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus')}
                                        onclick={() => (deleting = lead)}
                                    >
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

    {#if leads.data.length === 0}
        <EmptyState
            icon="megaphone"
            title="Calon siswa tidak ditemukan"
            description={filters.hasActive
                ? 'Coba ubah kata kunci atau reset filter pencarian.'
                : 'Belum ada calon siswa yang terdaftar.'}
        >
            {#if filters.hasActive}
                <AppButton variant="secondary" icon="refresh" onclick={() => filters.reset()}>{t('Reset Filter')}</AppButton>
            {/if}
        </EmptyState>
    {/if}

    <Pagination paginator={leads} />
</div>

<LeadFormModal show={showForm} lead={editing} {opsi} onclose={() => (showForm = false)} />

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus calon siswa"
    message={t('Data :nama akan dihapus permanen. Kalau calon siswa ini sudah pernah dipsikotes atau membayar, penghapusan akan ditolak dan sebaiknya statusnya diubah jadi "Tidak Lanjut" saja.', { nama: deleting?.nama_calon ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>

<!-- Kelola batch (Superadmin) -->
<Modal show={kelolaBatch} title={t('Kelola Batch')} subtitle="Batch berjalan otomatis terisi di form calon siswa baru. Marketing masih bisa mengubahnya kalau calon siswa ingin ikut batch lain." maxWidth="2xl" onclose={() => (kelolaBatch = false)}>
    <form class="grid items-end gap-3 sm:grid-cols-4" onsubmit={tambahBatch}>
        <InputGroup label="Nomor" error={errorsBatch.nomor}>
            <SelectInput value={batchBaru.nomor} options={nomorOpsi} placeholder="Pilih" onchange={(v) => (batchBaru.nomor = v)} invalid={Boolean(errorsBatch.nomor)} />
        </InputGroup>
        <InputGroup label="Bulan" error={errorsBatch.bulan}>
            <SelectInput value={batchBaru.bulan} options={asOptions(opsi.bulan)} placeholder="Pilih" onchange={(v) => (batchBaru.bulan = v)} invalid={Boolean(errorsBatch.bulan)} />
        </InputGroup>
        <InputGroup label="Tahun" error={errorsBatch.tahun}>
            <SelectInput value={batchBaru.tahun} options={tahunOpsi} onchange={(v) => (batchBaru.tahun = v)} invalid={Boolean(errorsBatch.tahun)} />
        </InputGroup>
        <AppButton icon="plus" disabled={prosesBatch || !batchBaru.nomor || !batchBaru.bulan} onclick={tambahBatch}>{t('Tambah')}</AppButton>
    </form>

    <ul class="mt-5 divide-y divide-slate-100 rounded-lg border border-slate-200">
        {#each opsi.kelola_batch ?? [] as b (b.id)}
            <li class="flex items-center gap-3 px-4 py-2.5 {b.aktif ? '' : 'opacity-60'}">
                <span class="flex flex-1 items-center gap-2 text-sm font-medium text-slate-800">
                    {b.nama}
                    {#if b.berjalan}<Badge variant="brand" dot>{t('Batch berjalan')}</Badge>{/if}
                </span>
                {#if !b.berjalan}
                    <button type="button" class="rounded-lg px-2 py-1 text-xs font-medium text-brand-600 transition hover:bg-brand-50" onclick={() => router.patch(`/marketing/batch/${b.id}/berjalan`, {}, { preserveScroll: true, preserveState: true })}>{t('Jadikan batch berjalan')}</button>
                {/if}
                <span class="text-xs text-slate-500">{b.dipakai ? t(':n calon siswa', { n: b.dipakai }) : '-'}</span>
                <Badge variant={b.aktif ? 'green' : 'slate'} dot>{t(b.aktif ? 'Aktif' : 'Nonaktif')}</Badge>
                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title={b.aktif ? t('Nonaktifkan') : t('Aktifkan')} onclick={() => router.patch(`/marketing/batch/${b.id}/status`, {}, { preserveScroll: true, preserveState: true })}><Icon name="power" size={16} /></button>
                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30" title={b.dipakai ? t('Masih dipakai; nonaktifkan saja') : t('Hapus')} disabled={b.dipakai > 0} onclick={() => (hapusBatch = b)}><Icon name="trash" size={16} /></button>
            </li>
        {:else}
            <li class="px-4 py-6 text-center text-sm text-slate-500">{t('Belum ada batch.')}</li>
        {/each}
    </ul>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (kelolaBatch = false)}>{t('Tutup')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog show={Boolean(hapusBatch)} title="Hapus batch ini?" message={hapusBatch?.nama ?? ''} confirmLabel="Hapus" variant="danger" onconfirm={() => router.delete(`/marketing/batch/${hapusBatch.id}`, { preserveScroll: true, preserveState: true, onFinish: () => (hapusBatch = null) })} onclose={() => (hapusBatch = null)} />
