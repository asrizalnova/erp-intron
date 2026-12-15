
<script>
    import { router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import { t } from '../../../lib/i18n.js';

    let { items = [], rekap = [], filters = {}, opsi = {} } = $props();

    // State dialog hapus
    let showDeleteDialog = $state(false);
    let selectedTodo = $state(null);
    let deleting = $state(false);

    const BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * Mengubah filter.
     */
    const ubah = (kunci, nilai) => {
        router.get(
            '/todo/monitor',
            { ...filters, [kunci]: nilai },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    /**
     * Reset semua filter.
     */
    const reset = () => {
        router.get(
            '/todo/monitor',
            {},
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    /**
     * Membuka modal konfirmasi hapus.
     */
    const bukaKonfirmasiHapus = (todo) => {
        if (deleting) return;

        selectedTodo = todo;
        showDeleteDialog = true;
    };

    /**
     * Menutup modal konfirmasi hapus.
     */
    const tutupKonfirmasiHapus = () => {
        if (deleting) return;

        showDeleteDialog = false;
        selectedTodo = null;
    };

    /**
     * Menghapus tugas setelah konfirmasi.
     */
    const konfirmasiHapus = () => {
        if (!selectedTodo || deleting) return;

        deleting = true;

        router.delete(
            `/todo/monitor/${encodeURIComponent(selectedTodo.id)}`,
            {
                preserveScroll: true,

                onSuccess: () => {
                    showDeleteDialog = false;
                    selectedTodo = null;
                },

                onFinish: () => {
                    deleting = false;
                },
            },
        );
    };

    const adaFilter = $derived(
        Boolean(filters.divisi) ||
        Boolean(filters.role) ||
        Boolean(filters.tanggal)
    );

    const totalSemua = $derived(
        rekap.reduce((n, r) => n + Number(r.total), 0)
    );

    const totalSelesai = $derived(
        rekap.reduce((n, r) => n + Number(r.selesai), 0)
    );

    const totalBelumSelesai = $derived(
        totalSemua - totalSelesai
    );
</script>

<svelte:head>
    <title>{t('Monitor To Do')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Monitor To Do"
    description="Tugas harian seluruh staf, lintas divisi. Halaman ini digunakan untuk memantau dan mengelola tugas."
/>

<!-- FILTER -->
<div class="card mb-5 flex flex-wrap items-end gap-3 p-4">

    <!-- Filter Divisi -->
    <div class="min-w-[180px]">
        <label for="f-divisi" class="mb-1 block text-xs font-medium text-slate-600">
            {t('Divisi')}
        </label>

        <SelectInput
            id="f-divisi"
            value={filters.divisi ?? ''}
            options={(opsi.divisi ?? []).map((d) => ({
                value: d,
                label: d,
            }))}
            placeholder="Semua divisi"
            onchange={(value) => ubah('divisi', value)}
        />
    </div>

    <!-- Filter Role -->
    <div class="min-w-[180px]">
        <label for="f-role" class="mb-1 block text-xs font-medium text-slate-600">
            {t('Role / Posisi')}
        </label>

        <SelectInput
            id="f-role"
            value={filters.role ?? ''}
            options={(opsi.role ?? []).map((r) => ({
                value: r,
                label: r,
            }))}
            placeholder="Semua role"
            onchange={(value) => ubah('role', value)}
        />
    </div>

    <!-- Filter Bulan -->
    <div class="min-w-[150px]">
        <label for="f-bulan" class="mb-1 block text-xs font-medium text-slate-600">
            {t('Bulan')}
        </label>

        <SelectInput
            id="f-bulan"
            value={String(filters.bulan)}
            options={BULAN.map((nama, i) => ({
                value: String(i + 1),
                label: nama,
            }))}
            disabled={Boolean(filters.tanggal)}
            onchange={(value) => ubah('bulan', value)}
        />
    </div>

    <!-- Filter Tahun -->
    <div class="min-w-[110px]">
        <label for="f-tahun" class="mb-1 block text-xs font-medium text-slate-600">
            {t('Tahun')}
        </label>

        <SelectInput
            id="f-tahun"
            value={String(filters.tahun)}
            options={Array.from({ length: 5 }, (_, i) => {
                const t = new Date().getFullYear() - i;

                return {
                    value: String(t),
                    label: String(t),
                };
            })}
            disabled={Boolean(filters.tanggal)}
            onchange={(value) => ubah('tahun', value)}
        />
    </div>

    <!-- Filter Tanggal -->
    <div class="min-w-[170px]">
        <label for="f-tanggal" class="mb-1 block text-xs font-medium text-slate-600">
            {t('Tanggal tertentu')}
        </label>

        <TextInput
            id="f-tanggal"
            type="date"
            value={filters.tanggal ?? ''}
            oninput={(value) => ubah('tanggal', value)}
        />
    </div>

    {#if adaFilter}
        <AppButton
            variant="secondary"
            icon="refresh"
            onclick={reset}
        >
            {t('Reset')}
        </AppButton>
    {/if}
</div>

{#if filters.tanggal}
    <p class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2 text-xs text-sky-800">
        {t('Sedang menyaring satu tanggal, jadi pilihan bulan dan tahun diabaikan. Kosongkan kolom tanggal untuk kembali ke tampilan per bulan.')}
    </p>
{/if}

<!-- REKAP -->
<div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">

    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Total Tugas')}</p>
        <p class="mt-1 text-xl font-semibold text-slate-900">
            {totalSemua}
        </p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Selesai')}</p>
        <p class="mt-1 text-xl font-semibold text-emerald-600">
            {totalSelesai}
        </p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Belum Selesai')}</p>
        <p class="mt-1 text-xl font-semibold text-amber-600">
            {totalBelumSelesai}
        </p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Divisi Terlibat')}</p>
        <p class="mt-1 text-xl font-semibold text-slate-900">
            {rekap.length}
        </p>
    </div>

</div>

<!-- REKAP PER DIVISI -->
{#if rekap.length > 0}
    <div class="card mb-6 overflow-hidden">

        <div class="border-b border-slate-200 px-4 py-3">
            <h2 class="font-semibold text-slate-800">
                {t('Rekap per Divisi')}
            </h2>
        </div>

        <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">

            {#each rekap as r (r.divisi)}
                <div class="rounded-xl border border-slate-200 px-4 py-3">

                    <div class="flex items-center justify-between">
                        <p class="truncate font-medium text-slate-800">
                            {r.divisi}
                        </p>

                        <span class="text-xs text-slate-500">
                            {r.selesai}/{r.total}
                        </span>
                    </div>

                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                        <div
                            class="h-full rounded-full bg-emerald-500"
                            style="width: {r.total > 0
                                ? Math.round((r.selesai / r.total) * 100)
                                : 0}%"
                        ></div>
                    </div>

                </div>
            {/each}

        </div>
    </div>
{/if}

<!-- TABEL TODO -->
<div class="card overflow-hidden">

    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">

            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Staf')}</th>
                    <th class="px-4 py-3">{t('Role / Posisi')}</th>
                    <th class="px-4 py-3">{t('Divisi')}</th>
                    <th class="px-4 py-3">{t('Tugas')}</th>
                    <th class="px-4 py-3">{t('Dibuat')}</th>
                    <th class="px-4 py-3">{t('Selesai')}</th>
                    <th class="px-4 py-3">{t('Berjalan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-center">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each items as todo (todo.id)}
                    <tr class="transition hover:bg-slate-50/60">

                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">
                                {todo.nama_staf ?? todo.username}
                            </p>
                            <p class="text-xs text-slate-500">
                                {todo.username}
                            </p>
                        </td>

                        <td class="px-4 py-3 text-slate-600">
                            {todo.role ?? '-'}
                        </td>

                        <td class="px-4 py-3 text-slate-600">
                            {todo.divisi ?? '-'}
                        </td>

                        <td class="px-4 py-3 text-slate-700">
                            {todo.judul_tugas}
                        </td>

                        <td class="px-4 py-3 text-slate-600">
                            {todo.tanggal_dibuat_tampil ?? '-'}
                        </td>

                        <td class="px-4 py-3 text-slate-600">
                            {todo.tanggal_selesai_tampil ?? '-'}
                        </td>

                        <td class="px-4 py-3">
                            {#if todo.hari_berjalan === null}
                                <span class="text-slate-300">&ndash;</span>
                            {:else}
                                <span
                                    class="text-sm {todo.hari_berjalan >= 7
                                        ? 'font-semibold text-rose-600'
                                        : todo.hari_berjalan >= 3
                                        ? 'text-amber-600'
                                        : 'text-slate-600'}"
                                >
                                    {t(':n hari', { n: todo.hari_berjalan })}
                                </span>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <Badge
                                variant={opsi.warna?.[todo.status] ?? 'slate'}
                                dot
                            >
                                {t(todo.status)}
                            </Badge>
                        </td>

                        <td class="px-4 py-3 text-center">
                            <button
                                type="button"
                                title={t('Hapus tugas')}
                                aria-label={t('Hapus tugas')}
                                class="inline-flex items-center justify-center rounded-lg p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                onclick={() => bukaKonfirmasiHapus(todo)}
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="17"
                                    height="17"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M3 6h18" />
                                    <path d="M8 6V4h8v2" />
                                    <path d="m19 6-1 14H6L5 6" />
                                    <path d="M10 11v5" />
                                    <path d="M14 11v5" />
                                </svg>
                            </button>
                        </td>

                    </tr>
                {/each}
            </tbody>
        </table>
    </ScrollableTable>

    {#if items.length === 0}
        <EmptyState
            icon="checklist"
            title="Tidak ada tugas"
            description="Belum ada tugas yang dibuat atau diselesaikan pada periode ini."
        />
    {/if}

</div>

<!-- MODAL KONFIRMASI HAPUS -->
<ConfirmDialog
    show={showDeleteDialog}
    title="Hapus Tugas?"
    message={selectedTodo
        ? t('Apakah Anda yakin ingin menghapus tugas ":judul" milik :nama? Tindakan ini tidak dapat dibatalkan.', { judul: selectedTodo.judul_tugas, nama: selectedTodo.nama_staf ?? selectedTodo.username })
        : 'Apakah Anda yakin ingin menghapus tugas ini?'}
    confirmLabel="Ya, Hapus"
    cancelLabel="Batal"
    variant="danger"
    processing={deleting}
    onconfirm={konfirmasiHapus}
    onclose={tutupKonfirmasiHapus}
/>
