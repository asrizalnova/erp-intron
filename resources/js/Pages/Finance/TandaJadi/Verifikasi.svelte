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
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import VerifikasiTandaJadiModal from '../../../Components/Forms/VerifikasiTandaJadiModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';

    let { daftar, filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'finance-tanda-jadi';

    let target = $state(null);

    const ubahFilter = (kunci, nilai) => {
        router.get(
            '/finance/tanda-jadi',
            { ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };
</script>

<svelte:head>
    <title>Verifikasi Tanda Jadi - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Verifikasi Tanda Jadi"
    description="Periksa nominal dan bukti transfer yang diinput Marketing, lalu setujui, koreksi, atau tolak."
/>

{#if (opsi.setelan_belum_lengkap ?? []).length > 0}
    <p class="card mb-5 border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        Setelan biaya belum lengkap ({(opsi.setelan_belum_lengkap ?? []).join(', ')}), jadi alokasi
        pembayaran masih memakai nilai bawaan. Isi dulu di tabel setelan biaya supaya tangga tagihan
        siswa benar.
    </p>
{/if}

<div class="mb-5 grid gap-3 sm:grid-cols-2">
    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Menunggu Verifikasi')}
    >
        <div>
            <p class="text-xs text-slate-500">Menunggu diverifikasi</p>
            <p class="text-2xl font-semibold {(ringkasan.menunggu ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900'}">
                {ringkasan.menunggu ?? 0}
            </p>
        </div>
        <Icon name="history" size={20} class="text-amber-500" />
    </button>

    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">Nominal Tanda Jadi berlaku</p>
        <p class="text-2xl font-semibold text-slate-900">{rupiah(ringkasan.nominal_tanda_jadi ?? 0)}</p>
    </div>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-3">
    <div class="relative sm:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari nama siswa atau batch..."
            class="pl-9"
        />
    </div>

    <SelectInput
        value={filters.status ?? ''}
        options={(opsi.status ?? []).map((s) => ({ value: s, label: s }))}
        placeholder="Semua status"
        onchange={(value) => ubahFilter('status', value)}
    />
</div>

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Siswa</th>
                    <th class="px-4 py-3">Nominal</th>
                    <th class="px-4 py-3">Transfer</th>
                    <th class="px-4 py-3">Bukti</th>
                    <th class="px-4 py-3">Diinput</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each daftar.data as t (t.id)}
                    <tr class="align-top transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{t.nama_calon}</p>
                            <p class="text-xs text-slate-500">
                                {t.batch || 'tanpa batch'}
                                {#if t.skema}<span class="text-slate-300">&middot;</span> {t.skema}{/if}
                            </p>
                        </td>

                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{rupiah(t.jumlah)}</p>

                            {#if t.dikoreksi}
                                <p class="text-xs text-amber-700">
                                    diajukan {rupiah(t.jumlah_diajukan)}
                                </p>
                            {/if}

                            {#if t.jumlah_baris_ledger > 1}
                                <p class="text-xs text-slate-400">
                                    terpecah {t.jumlah_baris_ledger} tahap
                                </p>
                            {/if}
                        </td>

                        <td class="px-4 py-3 text-xs text-slate-600">{t.tanggal_transfer ?? '-'}</td>

                        <td class="px-4 py-3">
                            {#if t.ada_bukti}
                                <a
                                    href={`/marketing/tanda-jadi/bukti/${t.id}`}
                                    target="_blank"
                                    rel="noopener"
                                    class="text-xs text-brand-600 underline-offset-2 hover:underline"
                                >
                                    Buka bukti
                                </a>
                            {:else}
                                <span class="text-xs text-slate-400">Tidak ada</span>
                            {/if}
                        </td>

                        <td class="px-4 py-3 text-xs text-slate-600">
                            <p>{t.diinput_nama ?? '-'}</p>
                            <p class="text-slate-400">{t.diinput ?? ''}</p>
                        </td>

                        <td class="px-4 py-3">
                            <Badge variant={t.warna} dot>{t.status}</Badge>

                            {#if t.verif_nama}
                                <p class="mt-1 text-xs text-slate-400">
                                    oleh {t.verif_nama}
                                    {#if t.tanggal_verif}<br />{t.tanggal_verif}{/if}
                                </p>
                            {/if}

                            {#if t.catatan_finance}
                                <p class="mt-1 max-w-xs text-xs text-slate-500">{t.catatan_finance}</p>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end">
                                {#if t.menunggu && can($page, MENU, 'approve')}
                                    <AppButton icon="check" onclick={() => (target = t)}>Verifikasi</AppButton>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </ScrollableTable>

    {#if daftar.data.length === 0}
        <EmptyState
            icon="wallet"
            title="Tidak ada input"
            description="Belum ada input Tanda Jadi yang cocok dengan filter ini."
        />
    {/if}

    <Pagination paginator={daftar} />
</div>

<p class="mt-4 text-xs text-slate-500">
    Menyetujui tidak mengubah pencatatan, cuma catatannya. Mengoreksi membatalkan pencatatan lama lalu
    mengalokasikan ulang dengan nominal yang benar, karena nominal berbeda bisa jatuh ke tahap tagihan
    yang berbeda. Menolak membatalkan pencatatan seluruhnya dan wajib disertai alasan, supaya Marketing
    tahu apa yang perlu diperbaiki sebelum input ulang.
</p>

<VerifikasiTandaJadiModal
    show={Boolean(target)}
    item={target}
    onclose={() => (target = null)}
/>