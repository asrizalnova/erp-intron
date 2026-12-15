<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import IndikatorFormModal from '../../../Components/Forms/IndikatorFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { indikator = [], filters = {}, rekap = null, opsi = {} } = $props();

    const MENU = 'kpi-indikator';

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const pilihJabatan = (nilai) => {
        router.get('/kpi/indikator', { jabatan: nilai }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const toggleStatus = (item) => {
        router.patch(`/kpi/indikator/${item.id}/status`, {}, { preserveScroll: true });
    };

    const destroy = () => {
        processing = true;

        router.delete(`/kpi/indikator/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Kelola Indikator KPI')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Kelola Indikator KPI"
    description="Indikator disusun per jabatan. Isinya disalin jadi form KPI tiap karyawan saat evaluasi dibuat."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" disabled={!filters.jabatan} onclick={() => { editing = null; showForm = true; }}>
                {t('Tambah Indikator')}
            </AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card mb-5 p-4">
    <label for="pilih-jabatan" class="mb-1 block text-xs font-medium text-slate-600">{t('Jabatan')}</label>
    <SelectInput
        id="pilih-jabatan"
        value={filters.jabatan ?? ''}
        options={(opsi.jabatan ?? []).map((j) => ({ value: j, label: j }))}
        placeholder="Pilih jabatan dulu"
        onchange={pilihJabatan}
        class="max-w-sm"
    />
</div>

{#if rekap}
    <!-- Rekap bobot. Ini yang paling sering salah waktu menyusun KPI,
         jadi ditaruh di atas tabel, bukan disembunyikan di bawah. -->
    <div class="mb-5 grid gap-3 sm:grid-cols-2">
        {#each Object.entries(rekap) as [jenis, r] (jenis)}
            <div class="card px-4 py-3">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-700">{t('Bobot :jenis', { jenis: t(jenis) })}</p>
                    <Badge variant={r.pas ? 'green' : 'amber'} dot>
                        {t(':a% dari :b%', { a: r.terpakai, b: r.target })}
                    </Badge>
                </div>

                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                    <div
                        class="h-full rounded-full {r.pas ? 'bg-emerald-500' : 'bg-amber-500'}"
                        style="width: {Math.min(100, (r.terpakai / r.target) * 100)}%"
                    ></div>
                </div>

                {#if !r.pas}
                    <p class="mt-2 text-xs text-amber-700">
                        {r.terpakai > r.target
                            ? t('Kelebihan :n%.', { n: (r.terpakai - r.target).toFixed(2) })
                            : t('Kurang :n%.', { n: (r.target - r.terpakai).toFixed(2) })}
                        {t('Nilai akhir KPI tetap bisa dihitung, tapi totalnya tidak akan pas 100%.')}
                    </p>
                {/if}
            </div>
        {/each}
    </div>
{/if}

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Jenis')}</th>
                    <th class="px-4 py-3">{t('Area Fokus')}</th>
                    <th class="px-4 py-3">{t('Target KPI')}</th>
                    <th class="px-4 py-3">{t('Bobot')}</th>
                    <th class="px-4 py-3">{t('Urutan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each indikator as item (item.id)}
                    <tr class="align-top transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <Badge variant={item.jenis === 'Teknis' ? 'sky' : 'slate'}>{t(item.jenis)}</Badge>
                        </td>

                        <td class="px-4 py-3 font-medium text-slate-800">{item.area_fokus}</td>

                        <td class="px-4 py-3">
                            <p class="max-w-md text-xs text-slate-600">{item.kpi_target}</p>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{item.bobot}%</td>
                        <td class="px-4 py-3 text-slate-600">{item.urutan}</td>

                        <td class="px-4 py-3">
                            <Badge variant={item.is_aktif ? 'green' : 'slate'} dot>{t(item.status)}</Badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title={item.is_aktif ? t('Nonaktifkan') : t('Aktifkan')}
                                        onclick={() => toggleStatus(item)}
                                    >
                                        <Icon name="power" size={16} />
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah')}
                                        onclick={() => { editing = item; showForm = true; }}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus')}
                                        onclick={() => (deleting = item)}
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

    {#if indikator.length === 0}
        <EmptyState
            icon="chartColumn"
            title={filters.jabatan ? 'Belum ada indikator' : 'Pilih jabatan dulu'}
            description={filters.jabatan
                ? t('Jabatan :jabatan belum punya indikator KPI. Tambahkan dulu sebelum HR bisa membuat evaluasi untuk jabatan ini.', { jabatan: filters.jabatan })
                : 'Indikator KPI disusun per jabatan. Pilih jabatan di atas untuk mulai.'}
        />
    {/if}
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Target bobot: Teknis :teknis% dan Personaliti :personaliti%, total 100%. Hanya indikator berstatus Aktif yang ikut disalin ke evaluasi baru. Menghapus indikator tidak merusak evaluasi yang sudah berjalan, karena isinya sudah disalin saat evaluasi dibuat.', { teknis: opsi.bobot_teknis, personaliti: opsi.bobot_personaliti })}
</p>

<IndikatorFormModal
    show={showForm}
    item={editing}
    jabatan={filters.jabatan}
    {opsi}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus indikator"
    message={t('Indikator ":nama" akan dihapus dari daftar. Evaluasi yang sudah berjalan tidak terpengaruh.', { nama: deleting?.area_fokus ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>