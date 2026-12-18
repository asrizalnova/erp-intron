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
    import PsikotesFormModal from '../../../Components/Forms/PsikotesFormModal.svelte';
    import SuratPsikotesModal from '../../../Components/Forms/SuratPsikotesModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { antrian = [], riwayat, filters: initialFilters = {}, opsi = {}, surat = {} } = $props();

    const MENU = 'hr';

    const filters = createFilters(
        '/hr/psikotes',
        { search: initialFilters.search ?? '', hasil: initialFilters.hasil ?? '' },
        ['antrian', 'riwayat'],
    );

    const asOptions = (list = []) => list.map((item) => ({ value: item, label: item }));

    let tab = $state('antrian');
    let mencatat = $state(null);
    let mengubah = $state(null);
    let deleting = $state(null);
    let processing = $state(false);
    let buatSurat = $state(false);
    let mengembalikan = $state(null);

    // Pilihan massal di antrian.
    let dipilih = $state([]);
    let massal = $state(null); // { leads, hasil }
    const semuaDipilih = $derived(antrian.length > 0 && antrian.every((l) => dipilih.includes(l.id)));
    const pilih = (id) => (dipilih = dipilih.includes(id) ? dipilih.filter((x) => x !== id) : [...dipilih, id]);
    const pilihSemua = () => (dipilih = semuaDipilih ? [] : antrian.map((l) => l.id));
    const bukaMassal = (hasil) => (massal = { leads: antrian.filter((l) => dipilih.includes(l.id)), hasil });

    // Antrian berubah (filter/simpan): buang pilihan yang sudah tidak ada.
    $effect(() => {
        const ada = new Set(antrian.map((l) => l.id));
        if (dipilih.some((id) => !ada.has(id))) dipilih = dipilih.filter((id) => ada.has(id));
    });

    const kembalikan = () => {
        processing = true;

        router.patch(`/hr/psikotes/${mengembalikan.id}/kembalikan`, {}, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                mengembalikan = null;
            },
        });
    };

    const destroy = () => {
        processing = true;

        router.delete(`/hr/psikotes/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Psikotes Calon Siswa')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Psikotes Calon Siswa"
    description="Calon siswa yang sudah ditandai siap psikotes oleh Marketing, dan riwayat hasilnya."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="filePdf" onclick={() => (buatSurat = true)}>{t('Buat Surat')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<!-- Tab: antrian vs riwayat -->
<div class="mb-4 flex gap-1 rounded-xl bg-slate-200/60 p-1">
    <button
        type="button"
        class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === 'antrian'
            ? 'bg-white text-slate-900 shadow-sm'
            : 'text-slate-600 hover:text-slate-900'}"
        onclick={() => (tab = 'antrian')}
    >
        {t('Antrian Psikotes')}
        <span class="ml-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">
            {antrian.length}
        </span>
    </button>

    <button
        type="button"
        class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === 'riwayat'
            ? 'bg-white text-slate-900 shadow-sm'
            : 'text-slate-600 hover:text-slate-900'}"
        onclick={() => (tab = 'riwayat')}
    >
        {t('Riwayat Hasil')}
        <span class="ml-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">
            {riwayat.total}
        </span>
    </button>
</div>

<div class="card overflow-hidden">
    <div class="flex flex-wrap gap-3 border-b border-slate-200 p-4">
        <div class="relative min-w-[240px] flex-1">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput
                value={filters.values.search}
                oninput={(value) => filters.set('search', value)}
                placeholder="Cari nama atau kontak..."
                class="pl-9"
            />
        </div>

        {#if tab === 'riwayat'}
            <SelectInput
                value={filters.values.hasil}
                options={asOptions(opsi.hasil)}
                placeholder="Semua hasil"
                onchange={(value) => filters.set('hasil', value)}
                class="w-44"
            />
        {/if}

        {#if filters.hasActive}
            <AppButton variant="ghost" icon="close" title="Reset filter" onclick={() => filters.reset()} />
        {/if}
    </div>

    {#if tab === 'antrian'}
        {#if dipilih.length > 0 && can($page, MENU, 'create')}
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-brand-50/60 px-4 py-2.5">
                <span class="text-sm font-medium text-slate-700">{t(':jumlah dipilih', { jumlah: dipilih.length })}</span>
                <div class="ml-auto flex flex-wrap gap-2">
                    <AppButton size="sm" variant="ghost" onclick={() => (dipilih = [])}>{t('Batal pilih')}</AppButton>
                    <AppButton size="sm" variant="danger" icon="close" onclick={() => bukaMassal(opsi.hasil?.[1] ?? 'Tidak Lulus')}>
                        {t('Tidak Lulus (:jumlah)', { jumlah: dipilih.length })}
                    </AppButton>
                    <AppButton size="sm" icon="check" onclick={() => bukaMassal(opsi.hasil?.[0] ?? 'Lulus')}>
                        {t('Luluskan (:jumlah)', { jumlah: dipilih.length })}
                    </AppButton>
                </div>
            </div>
        {/if}

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        {#if can($page, MENU, 'create')}
                            <th class="w-10 px-4 py-3">
                                <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" checked={semuaDipilih} onchange={pilihSemua} aria-label={t('Pilih semua')} />
                            </th>
                        {/if}
                        <th class="px-4 py-3">{t('Calon Siswa')}</th>
                        <th class="px-4 py-3">{t('Asal')}</th>
                        <th class="px-4 py-3">{t('Batch')}</th>
                        <th class="px-4 py-3">{t('PIC Marketing')}</th>
                        <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    {#each antrian as lead (lead.id)}
                        <tr class="transition hover:bg-slate-50/60 {dipilih.includes(lead.id) ? 'bg-brand-50/40' : ''}">
                            {#if can($page, MENU, 'create')}
                                <td class="px-4 py-3">
                                    <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" checked={dipilih.includes(lead.id)} onchange={() => pilih(lead.id)} aria-label={t('Pilih :nama', { nama: lead.nama_calon })} />
                                </td>
                            {/if}
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{lead.nama_calon}</p>
                                <p class="text-xs text-slate-500">{lead.kontak ?? t('Tanpa kontak')}</p>
                            </td>

                            <td class="px-4 py-3 text-slate-600">{lead.kota_kabupaten ?? '-'}</td>
                            <td class="px-4 py-3 text-slate-600">{lead.batch ?? '-'}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{lead.pic}</td>

                            <td class="px-4 py-3 text-right">
                                {#if can($page, MENU, 'create')}
                                    <AppButton size="sm" icon="clipboard" onclick={() => (mencatat = lead)}>
                                        {t('Catat Hasil')}
                                    </AppButton>
                                {/if}
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        {#if antrian.length === 0}
            <EmptyState
                icon="clipboard"
                title="Antrian kosong"
                description="Belum ada calon siswa yang ditandai siap psikotes oleh Marketing."
            />
        {/if}
    {:else}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Calon Siswa')}</th>
                        <th class="px-4 py-3">{t('Tanggal')}</th>
                        <th class="px-4 py-3">{t('Hasil')}</th>
                        <th class="px-4 py-3">{t('Catatan')}</th>
                        <th class="px-4 py-3">{t('Dicatat Oleh')}</th>
                        <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    {#each riwayat.data as item (item.id)}
                        <tr class="transition hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{item.nama_calon}</p>
                                <p class="text-xs text-slate-500">{item.kontak ?? '-'}</p>
                            </td>

                            <td class="px-4 py-3 text-slate-600">{item.tanggal_psikotes_tampil ?? '-'}</td>

                            <td class="px-4 py-3">
                                <Badge variant={item.lulus ? 'green' : 'red'} dot>{t(item.hasil)}</Badge>

                                {#if !item.bisa_diubah}
                                    <Badge variant="slate">{t('Sudah ditimpa')}</Badge>
                                {/if}
                            </td>

                            <td class="max-w-xs px-4 py-3">
                                <p class="truncate text-slate-600" title={item.catatan ?? ''}>
                                    {item.catatan ?? '-'}
                                </p>
                            </td>

                            <td class="px-4 py-3 text-xs text-slate-500">
                                {item.pic}
                                <span class="block text-slate-400">{item.dicatat_pada}</span>
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    {#if can($page, MENU, 'update') && item.bisa_diubah}
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-amber-50 hover:text-amber-600"
                                            title={t('Kembalikan ke antrian')}
                                            onclick={() => (mengembalikan = item)}
                                        >
                                            <Icon name="refresh" size={16} />
                                        </button>
                                    {/if}

                                    {#if can($page, MENU, 'update')}
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600 disabled:cursor-not-allowed disabled:opacity-40"
                                            disabled={!item.bisa_diubah}
                                            title={item.bisa_diubah
                                                ? t('Koreksi hasil')
                                                : t('Catatan ini sudah ditimpa psikotes yang lebih baru')}
                                            onclick={() => (mengubah = item)}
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
        </div>

        {#if riwayat.data.length === 0}
            <EmptyState
                icon="history"
                title="Belum ada riwayat"
                description={filters.hasActive
                    ? 'Coba ubah kata kunci atau reset filter.'
                    : 'Hasil psikotes yang sudah dicatat akan muncul di sini.'}
            />
        {/if}

        <Pagination paginator={riwayat} />
    {/if}
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Mencatat hasil "Lulus" otomatis mengubah status calon siswa jadi "Lulus Psikotes", dan "Tidak Lulus" mengubahnya jadi "Tidak Lanjut". Marketing tidak bisa menyetel status itu sendiri.')}
</p>

<PsikotesFormModal
    show={Boolean(massal)}
    leads={massal?.leads ?? []}
    hasilAwal={massal?.hasil ?? ''}
    {opsi}
    onclose={() => {
        massal = null;
        dipilih = [];
    }}
/>

<PsikotesFormModal
    show={Boolean(mencatat) || Boolean(mengubah)}
    lead={mencatat}
    psikotes={mengubah}
    {opsi}
    onclose={() => {
        mencatat = null;
        mengubah = null;
    }}
/>

<SuratPsikotesModal show={buatSurat} {surat} onclose={() => (buatSurat = false)} />

<ConfirmDialog
    show={Boolean(mengembalikan)}
    title="Kembalikan ke antrian"
    message={t('Hasil psikotes :nama akan dibatalkan dan calon siswa kembali ke Antrian Psikotes dengan status "Siap Psikotes".', { nama: mengembalikan?.nama_calon ?? '' })}
    confirmLabel="Ya, kembalikan"
    variant="warning"
    {processing}
    onconfirm={kembalikan}
    onclose={() => (mengembalikan = null)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus hasil psikotes"
    message={t('Catatan hasil psikotes :nama akan dihapus.', { nama: deleting?.nama_calon ?? '' }) +
        (deleting?.bisa_diubah
            ? ' ' + t('Karena ini catatan terakhirnya, calon siswa akan dikembalikan ke antrian psikotes.')
            : '')}
    confirmLabel="Ya, hapus"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>
