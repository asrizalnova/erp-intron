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
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import BuktiKaizen from '../../../Components/Kpi/BuktiKaizen.svelte';
    import SuggestionFormModal from '../../../Components/Forms/SuggestionFormModal.svelte';
    import SuggestionReviewModal from '../../../Components/Forms/SuggestionReviewModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let {
        usulanSaya = [],
        semuaUsulan = null,
        filters = {},
        bolehTinjau = false,
        opsi = {},
    } = $props();

    const MENU = 'suggestion-system';

    let tab = $state('saya');
    let showForm = $state(false);
    let showTinjau = $state(false);
    let editing = $state(null);
    let meninjau = $state(null);
    let deleting = $state(null);
    let processing = $state(false);
    // Detail usulan dibuka lewat ikon mata di popup; data terbaru dari props.
    let dibuka = $state(null);
    const detail = $derived(usulanSaya.find((u) => u.id === dibuka) ?? null);

    const ubahFilter = (kunci, nilai) => {
        router.get(
            '/kaizen',
            { ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const destroy = () => {
        processing = true;

        router.delete(`/kaizen/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
    const warnaKriteria = (kriteria) => opsi.warna_kriteria?.[kriteria] ?? 'slate';
</script>

<svelte:head>
    <title>{t('Suggestion System')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Suggestion System"
    description="Usulan perbaikan (Kaizen) dari seluruh staf. Ide kecil yang membuat kerja lebih cepat, aman, atau rapi."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => { editing = null; showForm = true; }}>
                {t('Ajukan Usulan')}
            </AppButton>
        {/if}
    {/snippet}
</PageHeader>

{#if bolehTinjau}
    <div class="mb-5 flex gap-1 rounded-xl bg-slate-200/60 p-1">
        <button
            type="button"
            class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === 'saya'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'}"
            onclick={() => (tab = 'saya')}
        >
            {t('Usulan Saya')}
            <span class="ml-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">
                {usulanSaya.length}
            </span>
        </button>

        <button
            type="button"
            class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === 'semua'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'}"
            onclick={() => (tab = 'semua')}
        >
            {t('Semua Usulan')}
            <span class="ml-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">
                {semuaUsulan?.total ?? 0}
            </span>
        </button>
    </div>
{/if}

{#if tab === 'saya'}
    <div class="space-y-3">
        {#each usulanSaya as u (u.id)}
            <div class="card flex items-start gap-4 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2">
                        <span class="font-medium text-slate-800">{u.judul_ss}</span>
                        <Badge variant={warnaKriteria(u.kriteria_ss)}>{u.kriteria_ss}</Badge>
                        <Badge variant={warnaStatus(u.status_reward)} dot>{t(u.status_reward)}</Badge>
                    </p>
                    <p class="mt-0.5 truncate text-xs text-slate-500">
                        {u.no_registrasi_ss || t('tanpa nomor')}
                        <span class="text-slate-300">&middot;</span> {t('diajukan :tanggal', { tanggal: u.diajukan })}
                        {#if u.tgl_efektif_tampil}
                            <span class="text-slate-300">&middot;</span> {t('efektif :tanggal', { tanggal: u.tgl_efektif_tampil })}
                        {/if}
                    </p>
                </div>

                <button
                    type="button"
                    class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                    title={t('Lihat detail')}
                    aria-label={t('Lihat detail')}
                    onclick={() => (dibuka = u.id)}
                >
                    <Icon name="eye" size={18} />
                </button>
            </div>
        {/each}
    </div>

    {#if usulanSaya.length === 0}
        <EmptyState
            icon="bulb"
            title="Belum ada usulan"
            description="Punya ide yang membuat kerja lebih cepat, hemat, aman, atau rapi? Ajukan lewat tombol di atas."
        />
    {/if}

    <p class="mt-4 text-xs text-slate-500">
        {t('Kaizen berarti perbaikan kecil yang terus menerus, jadi usulan tidak harus besar. Enam kriteria yang dipakai: Quality, Cost, Delivery, Safety, Morale, Environment. Nomor registrasi dibuat otomatis saat usulan diajukan. Usulan masih bisa diubah atau dihapus selama HR belum menilai.')}
    </p>
{:else if semuaUsulan}
    <div class="card overflow-hidden">
        <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
                <TextInput
                    value={filters.cari ?? ''}
                    oninput={(value) => ubahFilter('cari', value)}
                    placeholder="Cari judul, pengaju, nomor registrasi..."
                    class="pl-9"
                />
            </div>

            <SelectInput
                value={filters.kriteria ?? ''}
                options={(opsi.kriteria ?? []).map((k) => ({ value: k, label: k }))}
                placeholder="Semua kriteria"
                onchange={(value) => ubahFilter('kriteria', value)}
            />

            <SelectInput
                value={filters.status ?? ''}
                options={(opsi.status ?? []).map((s) => ({ value: s, label: s }))}
                placeholder="Semua status"
                onchange={(value) => ubahFilter('status', value)}
            />
        </div>

        <ScrollableTable>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Usulan')}</th>
                        <th class="px-4 py-3">{t('Pengaju')}</th>
                        <th class="px-4 py-3">{t('Kriteria')}</th>
                        <th class="px-4 py-3">{t('Bukti')}</th>
                        <th class="px-4 py-3">{t('Status')}</th>
                        <th class="px-4 py-3">{t('Diajukan')}</th>
                        <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    {#each semuaUsulan.data as u (u.id)}
                        <tr class="align-top transition hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{u.judul_ss}</p>
                                <p class="text-xs text-slate-400">{u.no_registrasi_ss || t('tanpa nomor')}</p>
                                <p class="mt-1 max-w-md text-xs text-slate-600">{u.keterangan_hasil}</p>
                            </td>

                            <td class="px-4 py-3">
                                <p class="text-slate-700">{u.nama_pengaju}</p>
                                <p class="text-xs text-slate-500">{u.jabatan_pengaju || '-'}</p>
                            </td>

                            <td class="px-4 py-3">
                                <Badge variant={warnaKriteria(u.kriteria_ss)}>{u.kriteria_ss}</Badge>
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex flex-col gap-1 text-xs">
                                    {#each ['sebelum', 'setelah'] as sisi (sisi)}
                                        {#if u.bukti?.[sisi]?.ada}
                                            <a
                                                href={`/kaizen/${u.id}/bukti/${sisi}`}
                                                target="_blank"
                                                rel="noopener"
                                                class="text-brand-600 underline-offset-2 hover:underline"
                                            >
                                                {sisi === 'sebelum' ? t('Sebelum') : t('Setelah')}
                                            </a>
                                        {:else}
                                            <span class="text-slate-400">
                                                {sisi === 'sebelum' ? t('Sebelum') : t('Setelah')}: {t('belum ada')}
                                            </span>
                                        {/if}
                                    {/each}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <Badge variant={warnaStatus(u.status_reward)} dot>{t(u.status_reward)}</Badge>
                                {#if u.catatan_hr}
                                    <p class="mt-1 max-w-xs text-xs text-slate-500">{u.catatan_hr}</p>
                                {/if}
                            </td>

                            <td class="px-4 py-3 text-xs text-slate-500">
                                {u.diajukan}
                                {#if u.tgl_efektif_tampil}
                                    <span class="block">{t('efektif :tanggal', { tanggal: u.tgl_efektif_tampil })}</span>
                                {/if}
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end">
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                                        title={t('Tinjau usulan')}
                                        onclick={() => { meninjau = u; showTinjau = true; }}
                                    >
                                        <Icon name="checklist" size={16} />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </ScrollableTable>

        {#if semuaUsulan.data.length === 0}
            <EmptyState
                icon="bulb"
                title="Tidak ada usulan"
                description="Belum ada usulan yang cocok dengan filter ini."
            />
        {/if}

        <Pagination paginator={semuaUsulan} />
    </div>

    <p class="mt-4 text-xs text-slate-500">
        {t('Menandai usulan Tidak Terpilih wajib disertai catatan, supaya pengaju tahu apa yang kurang. Begitu dinilai, usulan terkunci dan pengaju tidak bisa mengubahnya lagi.')}
    </p>
{/if}

<SuggestionFormModal
    show={showForm}
    item={editing}
    {opsi}
    onclose={() => (showForm = false)}
/>

<SuggestionReviewModal
    show={showTinjau}
    item={meninjau}
    {opsi}
    onclose={() => (showTinjau = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus usulan"
    message={t('Usulan ":nama" beserta berkas buktinya akan dihapus.', { nama: deleting?.judul_ss ?? '' })}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>

<!-- Detail usulan saya -->
<Modal show={Boolean(detail)} title={detail?.judul_ss ?? ''} maxWidth="2xl" onclose={() => (dibuka = null)}>
    {#if detail}
        {@const u = detail}
        <p class="-mt-2 mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <Badge variant={warnaKriteria(u.kriteria_ss)}>{u.kriteria_ss}</Badge>
            <Badge variant={warnaStatus(u.status_reward)} dot>{t(u.status_reward)}</Badge>
            {u.no_registrasi_ss || t('tanpa nomor')} &middot; {t('diajukan :tanggal', { tanggal: u.diajukan })}
        </p>
        <div class="space-y-4">
            <div>
                <p class="text-xs text-slate-500">{t('Keterangan')}</p>
                <p class="mt-0.5 whitespace-pre-line text-sm text-slate-700">{u.keterangan_hasil}</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <BuktiKaizen usulan={u} sisi="sebelum" boleh={u.boleh_bukti} />
                <BuktiKaizen usulan={u} sisi="setelah" boleh={u.boleh_bukti} />
            </div>

            {#if u.catatan_hr}
                <div class="rounded-xl border p-3 {u.terpilih ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50'}">
                    <p class="text-xs font-medium {u.terpilih ? 'text-emerald-800' : 'text-amber-800'}">
                        Catatan HR
                    </p>
                    <p class="mt-0.5 whitespace-pre-line text-sm {u.terpilih ? 'text-emerald-900' : 'text-amber-900'}">
                        {u.catatan_hr}
                    </p>
                </div>
            {/if}

            {#if u.boleh_ubah}
                <div class="flex gap-2">
                    <AppButton
                        variant="secondary"
                        icon="pencil"
                        onclick={() => { editing = u; dibuka = null; showForm = true; }}
                    >
                        {t('Ubah')}
                    </AppButton>

                    <AppButton variant="ghost" icon="trash" onclick={() => { deleting = u; dibuka = null; }}>
                        {t('Hapus')}
                    </AppButton>
                </div>
            {:else}
                <p class="text-xs text-slate-500">
                    {t('Usulan ini sudah dinilai HR, jadi sudah jadi riwayat resmi dan tidak bisa diubah atau dihapus lagi.')}
                </p>
            {/if}
        </div>
    {/if}

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (dibuka = null)}>{t('Tutup')}</AppButton>
    {/snippet}
</Modal>
