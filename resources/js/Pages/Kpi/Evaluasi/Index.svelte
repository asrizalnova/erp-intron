<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import EvaluasiFormModal from '../../../Components/Forms/EvaluasiFormModal.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import InputGroup from '../../../Components/UI/InputGroup.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    // tersemat: tampil sebagai tab "Daftar Evaluasi" di Resume KPI (Direktur & Manajer).
    let { evaluasi, filters = {}, opsi = {}, tersemat = false, urlDasar = '/kpi/evaluasi', kueriTambahan = {} } = $props();

    const MENU = 'kpi-evaluasi';

    let showForm = $state(false);
    let deleting = $state(null);
    let processing = $state(false);

    const ubah = (kunci, nilai) => {
        router.get(
            urlDasar,
            { ...kueriTambahan, ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // Ubah / perpanjang batas Evaluasi Mandiri.
    let batasEv = $state(null);
    let batasBaru = $state('');
    let batasError = $state('');
    let batasProcessing = $state(false);

    const bukaBatas = (ev) => {
        batasEv = ev;
        batasBaru = ev.batas_mandiri_iso ?? '';
        batasError = '';
    };

    const simpanBatas = () => {
        router.patch(`/kpi/evaluasi/${batasEv.id}/batas-mandiri`, { batas_mandiri: batasBaru }, {
            preserveScroll: true,
            onStart: () => (batasProcessing = true),
            onFinish: () => (batasProcessing = false),
            onError: (e) => (batasError = e.batas_mandiri ?? ''),
            onSuccess: () => (batasEv = null),
        });
    };

    const destroy = () => {
        processing = true;

        router.delete(`/kpi/evaluasi/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    {#if !tersemat}<title>{t('Evaluasi KPI')} - ERP Intron</title>{/if}
</svelte:head>

{#if !tersemat}
    <PageHeader
        title="Evaluasi KPI"
        description="Buat dan pantau periode evaluasi KPI seluruh karyawan."
    >
        {#snippet actions()}
            {#if can($page, MENU, 'create')}
                <AppButton icon="plus" onclick={() => (showForm = true)}>{t('Buat Evaluasi')}</AppButton>
            {/if}
        {/snippet}
    </PageHeader>
{/if}

<div class="card mb-5 flex flex-wrap gap-3 p-4">
    <SelectInput
        value={filters.periode ?? ''}
        options={(opsi.periode_terpakai ?? []).map((p) => ({ value: p, label: p }))}
        placeholder="Semua periode"
        onchange={(value) => ubah('periode', value)}
        class="w-56"
    />

    <SelectInput
        value={filters.status ?? ''}
        options={(opsi.status ?? []).map((s) => ({ value: s, label: s }))}
        placeholder="Semua status"
        onchange={(value) => ubah('status', value)}
        class="w-56"
    />
</div>

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Karyawan')}</th>
                    <th class="px-4 py-3">{t('Periode')}</th>
                    <th class="px-4 py-3">{t('Atasan Penilai')}</th>
                    <th class="px-4 py-3">{t('Indikator')}</th>
                    <th class="px-4 py-3">{t('Nilai')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each evaluasi.data as ev (ev.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{ev.nama_karyawan}</p>
                            <p class="text-xs text-slate-500">{ev.jabatan}</p>
                        </td>

                        <td class="px-4 py-3">
                            <p class="text-slate-700">{ev.periode}</p>
                            <p class="text-xs text-slate-400">{ev.nomor_dokumen}</p>
                            {#if ev.batas_mandiri && ev.status === 'Menunggu Mandiri'}
                                <p class="mt-1 text-xs {ev.lewat_batas_mandiri ? 'font-medium text-rose-600' : 'text-slate-500'}">
                                    {ev.lewat_batas_mandiri
                                        ? t('Terlambat, batas :batas', { batas: ev.batas_mandiri })
                                        : t('Batas mandiri: :batas', { batas: ev.batas_mandiri })}
                                </p>
                            {/if}
                        </td>

                        <td class="px-4 py-3 text-slate-600">{ev.atasan_username}</td>
                        <td class="px-4 py-3 text-slate-600">{ev.indikator.length}</td>

                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{ev.total_persen}%</p>
                            <p class="text-xs text-slate-500">{t(ev.kategori)}</p>
                        </td>

                        <td class="px-4 py-3">
                            <Badge variant={opsi.warna?.[ev.status] ?? 'slate'} dot>{t(ev.status)}</Badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update') && ev.status === 'Menunggu Mandiri'}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-600"
                                        title={t('Ubah batas Evaluasi Mandiri')}
                                        onclick={() => bukaBatas(ev)}
                                    >
                                        <Icon name="history" size={16} />
                                    </button>
                                {/if}
                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-40"
                                        disabled={ev.status !== 'Menunggu Mandiri'}
                                        title={ev.status === 'Menunggu Mandiri'
                                            ? t('Hapus')
                                            : t('Sudah mulai dinilai, tidak bisa dihapus')}
                                        onclick={() => (deleting = ev)}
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
    </ScrollableTable>

    {#if evaluasi.data.length === 0}
        <EmptyState
            icon="chartColumn"
            title="Belum ada evaluasi"
            description="Buat periode evaluasi pertama supaya karyawan bisa mulai mengisi KPI Saya."
        />
    {/if}

    <Pagination paginator={evaluasi} />
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Membuat evaluasi menyalin indikator aktif milik jabatan karyawan itu jadi baris penilaian. Jadi pastikan indikator jabatannya sudah lengkap dulu di halaman Kelola Indikator KPI.')}
</p>

<EvaluasiFormModal show={showForm} {opsi} onclose={() => (showForm = false)} />

<Modal
    show={Boolean(batasEv)}
    title="Ubah Batas Evaluasi Mandiri"
    subtitle={batasEv ? `${batasEv.nama_karyawan} · ${batasEv.periode}` : ''}
    onclose={() => (batasEv = null)}
>
    <InputGroup
        label="Batas baru"
        error={batasError}
        hint="Kalau evaluasi sudah terkunci karena terlambat, batas baru ini membukanya kembali."
        required
    >
        <TextInput type="datetime-local" value={batasBaru} oninput={(v) => (batasBaru = v)} invalid={Boolean(batasError)} />
    </InputGroup>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={batasProcessing} onclick={() => (batasEv = null)}>{t('Batal')}</AppButton>
        <AppButton loading={batasProcessing} onclick={simpanBatas}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus evaluasi"
    message={t('Evaluasi :nama periode :periode beserta seluruh baris indikatornya akan dihapus.', { nama: deleting?.nama_karyawan ?? '', periode: deleting?.periode ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>