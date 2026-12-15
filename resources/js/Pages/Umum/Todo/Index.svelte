<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import TodoFormModal from '../../../Components/Forms/TodoFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { aktif = [], riwayat = [], ringkasan = [], periode = {}, opsi = {} } = $props();

    const MENU = 'todolist';

    const BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    let judulBaru = $state('');
    let errorTambah = $state('');
    let menyimpan = $state(false);

    let mengubah = $state(null);
    let deleting = $state(null);
    let processing = $state(false);

    const statusOptions = $derived((opsi.status ?? []).map((s) => ({ value: s, label: s })));

    const tambah = (event) => {
        event?.preventDefault();

        router.post(
            '/todo',
            { judul_tugas: judulBaru },
            {
                preserveScroll: true,
                onStart: () => (menyimpan = true),
                onFinish: () => (menyimpan = false),
                onError: (e) => (errorTambah = e.judul_tugas ?? ''),
                onSuccess: () => {
                    judulBaru = '';
                    errorTambah = '';
                },
            },
        );
    };

    const ubahStatus = (todo, status) => {
        router.patch(`/todo/${todo.id}/status`, { status }, { preserveScroll: true });
    };

    const destroy = () => {
        processing = true;

        router.delete(`/todo/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const gantiPeriode = (kunci, nilai) => {
        router.get(
            '/todo',
            { ...periode, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, only: ['riwayat', 'ringkasan', 'periode'] },
        );
    };
</script>

<svelte:head>
    <title>{t('To Do List')} - ERP Intron</title>
</svelte:head>

<PageHeader title="To Do List" description="Catatan tugas harian kamu sendiri." />

<!-- Tambah tugas: satu kolom saja, jadi langsung di halaman, bukan modal. -->
{#if can($page, MENU, 'create')}
    <form class="card mb-5 flex flex-wrap items-start gap-3 p-4" onsubmit={tambah}>
        <div class="min-w-[240px] flex-1">
            <TextInput
                value={judulBaru}
                oninput={(value) => (judulBaru = value)}
                placeholder="Tulis tugas yang mau dikerjakan..."
                invalid={Boolean(errorTambah)}
            />
            {#if errorTambah}
                <p class="mt-1 text-xs text-rose-600">{errorTambah}</p>
            {/if}
        </div>

        <AppButton icon="plus" loading={menyimpan} onclick={tambah}>{t('Tambah Tugas')}</AppButton>
    </form>
{/if}

<!-- Tugas aktif -->
<div class="card mb-6 overflow-hidden">
    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
        <h2 class="font-semibold text-slate-800">{t('Tugas Aktif')}</h2>
        <Badge variant="sky">{t(':n tugas', { n: aktif.length })}</Badge>
    </div>

    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Tugas')}</th>
                    <th class="px-4 py-3">{t('Dibuat')}</th>
                    <th class="px-4 py-3">{t('Berjalan')}</th>
                    <th class="px-4 py-3 w-44">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each aktif as todo (todo.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{todo.judul_tugas}</p>
                        </td>

                        <td class="px-4 py-3 text-slate-600">{todo.tanggal_dibuat_tampil ?? '-'}</td>

                        <td class="px-4 py-3">
                            <span
                                class="text-sm {todo.hari_berjalan >= 7
                                    ? 'font-semibold text-rose-600'
                                    : todo.hari_berjalan >= 3
                                      ? 'text-amber-600'
                                      : 'text-slate-600'}"
                            >
                                {t(':n hari', { n: todo.hari_berjalan })}
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            {#if can($page, MENU, 'update')}
                                <SelectInput
                                    value={todo.status}
                                    options={statusOptions}
                                    onchange={(value) => ubahStatus(todo, value)}
                                />
                            {:else}
                                <Badge variant={opsi.warna?.[todo.status] ?? 'slate'} dot>{t(todo.status)}</Badge>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Ubah judul')}
                                        onclick={() => (mengubah = todo)}
                                    >
                                        <Icon name="pencil" size={16} />
                                    </button>
                                {/if}

                                {#if can($page, MENU, 'delete')}
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Hapus')}
                                        onclick={() => (deleting = todo)}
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

    {#if aktif.length === 0}
        <EmptyState
            icon="checklist"
            title="Tidak ada tugas aktif"
            description="Semua tugas sudah selesai. Tambahkan tugas baru lewat kolom di atas."
        />
    {/if}
</div>

<!-- Riwayat per bulan -->
<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
        <h2 class="font-semibold text-slate-800">{t('Riwayat')}</h2>

        <div class="flex gap-2">
            <SelectInput
                value={String(periode.bulan)}
                options={BULAN.map((nama, i) => ({ value: String(i + 1), label: nama }))}
                onchange={(value) => gantiPeriode('bulan', value)}
                class="w-40"
            />

            <SelectInput
                value={String(periode.tahun)}
                options={Array.from({ length: 5 }, (_, i) => {
                    const t = new Date().getFullYear() - i;
                    return { value: String(t), label: String(t) };
                })}
                onchange={(value) => gantiPeriode('tahun', value)}
                class="w-28"
            />
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 border-b border-slate-200 p-4 sm:grid-cols-4">
        {#each ringkasan as item (item.status)}
            <div class="rounded-xl border border-slate-200 px-3 py-2">
                <p class="truncate text-xs text-slate-500">{t(item.status)}</p>
                <p class="mt-0.5 text-lg font-semibold text-slate-900">{item.jumlah}</p>
            </div>
        {/each}
    </div>

    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Tugas')}</th>
                    <th class="px-4 py-3">{t('Dibuat')}</th>
                    <th class="px-4 py-3">{t('Selesai')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each riwayat as todo (todo.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3 text-slate-700">{todo.judul_tugas}</td>
                        <td class="px-4 py-3 text-slate-600">{todo.tanggal_dibuat_tampil ?? '-'}</td>
                        <td class="px-4 py-3 text-slate-600">{todo.tanggal_selesai_tampil ?? '-'}</td>

                        <td class="px-4 py-3">
                            <Badge variant={opsi.warna?.[todo.status] ?? 'slate'} dot>{t(todo.status)}</Badge>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </ScrollableTable>

    {#if riwayat.length === 0}
        <EmptyState
            icon="history"
            title="Belum ada riwayat"
            description="Belum ada tugas yang dibuat atau diselesaikan pada bulan ini."
        />
    {/if}
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Tugas yang sudah Finish tidak bisa diubah judulnya atau dihapus, karena sudah jadi riwayat. Kalau perlu dibuka kembali, ubah dulu statusnya ke selain Finish.')}
</p>

<TodoFormModal show={Boolean(mengubah)} todo={mengubah} onclose={() => (mengubah = null)} />

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus tugas"
    message={t('Tugas ":nama" akan dihapus.', { nama: deleting?.judul_tugas ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>