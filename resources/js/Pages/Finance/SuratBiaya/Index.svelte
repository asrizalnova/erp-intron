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
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import SuratBiayaFormModal from '../../../Components/Forms/SuratBiayaFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar, filters = {}, ringkasan = {}, calon = [], opsi = {} } = $props();

    const MENU = 'finance-surat-biaya';

    let showForm = $state(false);
    let target = $state(null);
    let konfirmasiTerbit = $state(null);
    let konfirmasiHapus = $state(null);

    const ubahFilter = (kunci, nilai) => {
        router.get(
            '/finance/surat-biaya',
            { ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const ubah = (item) => {
        target = item;
        showForm = true;
    };

    const terbitkan = () => {
        router.patch(
            `/finance/surat-biaya/${konfirmasiTerbit.id}/terbitkan`,
            {},
            { preserveScroll: true, onFinish: () => (konfirmasiTerbit = null) },
        );
    };

    const hapus = () => {
        router.delete(`/finance/surat-biaya/${konfirmasiHapus.id}`, {
            preserveScroll: true,
            onFinish: () => (konfirmasiHapus = null),
        });
    };
</script>

<svelte:head>
    <title>Surat Biaya - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Surat Biaya"
    description="Terbitkan surat pemberitahuan biaya pelatihan per pengumuman hasil psikotes, lalu Marketing menyampaikannya."
/>

{#if (opsi.setelan_belum_lengkap ?? []).length > 0}
    <p class="card mb-5 border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        Setelan biaya belum lengkap ({(opsi.setelan_belum_lengkap ?? []).join(', ')}), jadi rincian di surat
        masih memakai nilai bawaan. Isi dulu setelan biayanya sebelum menerbitkan surat, karena angka di
        surat yang sudah terbit tidak bisa diperbaiki.
    </p>
{/if}

{#if !opsi.pdf_tersedia}
    <p class="card mb-5 border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
        Surat saat ini terbuka sebagai halaman siap cetak; simpan jadi PDF lewat Ctrl+P. Untuk unduhan PDF
        langsung, jalankan <code class="rounded bg-sky-100 px-1">composer require barryvdh/laravel-dompdf</code>
        sekali saja, tanpa perlu mengubah kode.
    </p>
{/if}

<p class="card mb-5 border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
    {t('Draft surat dibuat otomatis untuk setiap Surat Pengumuman Hasil Psikotes yang dicetak HR (satu surat untuk semua siswa yang lulus di pengumuman itu), memakai Setelan Biaya dan rekening bawaan. Finance tinggal memeriksa, mengubah bila perlu, lalu menerbitkan.')}
</p>

<div class="mb-5 grid gap-3 sm:grid-cols-2">
    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Draft')}
    >
        <div>
            <p class="text-xs text-slate-500">Draft belum terbit</p>
            <p class="text-2xl font-semibold text-slate-900">{ringkasan.draft ?? 0}</p>
        </div>
        <Icon name="clipboard" size={20} class="text-slate-400" />
    </button>

    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Terbit')}
    >
        <div>
            <p class="text-xs text-slate-500">Terbit, menunggu dikirim</p>
            <p class="text-2xl font-semibold text-slate-900">{ringkasan.terbit ?? 0}</p>
        </div>
        <Icon name="filePdf" size={20} class="text-sky-500" />
    </button>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari batch atau nomor surat..."
            class="pl-9"
        />
    </div>

    <SelectInput
        value={filters.status ?? ''}
        options={(opsi.status ?? []).map((s) => ({ value: s, label: s }))}
        placeholder="Semua status"
        onchange={(value) => ubahFilter('status', value)}
    />

    <SelectInput
        value={filters.batch ?? ''}
        options={(opsi.batch ?? []).map((b) => ({ value: b, label: b }))}
        placeholder="Semua batch"
        onchange={(value) => ubahFilter('batch', value)}
    />
</div>

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Psikotes & Siswa')}</th>
                    <th class="px-4 py-3">Nomor Surat</th>
                    <th class="px-4 py-3">Total Biaya</th>
                    <th class="px-4 py-3">Batas Bayar</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each daftar.data as s (s.id)}
                    <tr class="align-top transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{s.penerima}</p>
                            {#if s.nomor_pengumuman}
                                <p class="font-mono text-[11px] text-slate-400">{t('Pengumuman')} {s.nomor_pengumuman}</p>
                            {/if}
                            {#if s.peserta?.length}
                                <p class="mt-0.5 max-w-sm text-xs text-slate-500" title={s.peserta.join(', ')}>
                                    <span class="font-medium text-slate-600">{t(':jumlah siswa lulus', { jumlah: s.peserta.length })}:</span>
                                    {s.peserta.slice(0, 4).join(', ')}{s.peserta.length > 4 ? ', …' : ''}
                                </p>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            {#if s.nomor_surat}
                                <p class="font-mono text-xs text-slate-700">{s.nomor_surat}</p>
                                <p class="text-xs text-slate-400">{s.tanggal_surat ?? ''}</p>
                            {:else}
                                <span class="text-xs text-slate-400">Belum bernomor</span>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{rupiah(s.total_biaya)}</p>
                            <p class="text-xs text-slate-400">{s.rincian.length} komponen</p>
                        </td>

                        <td class="px-4 py-3 text-xs text-slate-600">{s.batas_bayar ?? '-'}</td>

                        <td class="px-4 py-3">
                            <Badge variant={s.warna} dot>{s.status}</Badge>

                            {#if s.terkirim_nama}
                                <p class="mt-1 text-xs text-slate-400">
                                    dikirim {s.terkirim_nama}
                                </p>
                            {:else if s.terbit_nama}
                                <p class="mt-1 text-xs text-slate-400">
                                    terbit oleh {s.terbit_nama}
                                </p>
                            {:else if s.dibuat_nama}
                                <p class="mt-1 text-xs text-slate-400">draft oleh {s.dibuat_nama}</p>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                {#if s.boleh_dicetak}
                                    <a
                                        href={`/finance/surat-biaya/${s.id}/cetak?unduh=1`}
                                        class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-brand-600 transition hover:bg-brand-50"
                                    >
                                        <Icon name="filePdf" size={14} />
                                        {t('Download PDF Surat Biaya')}
                                    </a>
                                {/if}

                                {#if s.boleh_diubah && can($page, MENU, 'update')}
                                    <AppButton variant="ghost" icon="pencil" onclick={() => ubah(s)}>
                                        Ubah
                                    </AppButton>

                                    {#if can($page, MENU, 'approve')}
                                        <AppButton icon="signature" onclick={() => (konfirmasiTerbit = s)}>
                                            Terbitkan
                                        </AppButton>
                                    {/if}
                                {/if}

                                {#if s.draft && can($page, MENU, 'delete')}
                                    <AppButton
                                        variant="ghost"
                                        icon="trash"
                                        onclick={() => (konfirmasiHapus = s)}
                                    />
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
            icon="invoice"
            title="Belum ada surat biaya"
            description="Draft muncul otomatis setelah HR mencetak Surat Pengumuman Hasil Psikotes."
        />
    {/if}

    <Pagination paginator={daftar} />
</div>

<p class="mt-4 text-xs text-slate-500">
    Draft belum punya nomor surat dan masih bisa diubah atau dihapus. Begitu diterbitkan, nomor resmi
    keluar dan isinya dibekukan, termasuk rincian biayanya, jadi mengubah setelan biaya setelah itu tidak
    mengubah surat yang sudah terbit. Surat yang sudah bernomor tidak bisa dihapus, karena dokumennya
    mungkin sudah dipegang siswa.
</p>

<SuratBiayaFormModal
    show={showForm}
    item={target}
    {calon}
    {opsi}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(konfirmasiTerbit)}
    title="Terbitkan surat ini?"
    message={konfirmasiTerbit
        ? `Nomor surat resmi akan terbit untuk ${konfirmasiTerbit.penerima} dan isinya tidak bisa diubah lagi setelah ini. Pastikan rincian biaya sebesar ${rupiah(konfirmasiTerbit.total_biaya)} sudah benar.`
        : ''}
    confirmLabel="Terbitkan"
    onconfirm={terbitkan}
    onclose={() => (konfirmasiTerbit = null)}
/>

<ConfirmDialog
    show={Boolean(konfirmasiHapus)}
    title="Hapus draft ini?"
    message={konfirmasiHapus
        ? `Draft surat biaya ${konfirmasiHapus.penerima} akan dihapus. Belum ada nomor surat yang terbit, jadi tidak ada dokumen yang hilang. Draft akan dibuat lagi otomatis selama pengumuman psikotesnya masih ada.`
        : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapus}
    onclose={() => (konfirmasiHapus = null)}
/>