<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import InputGroup from '../../../Components/UI/InputGroup.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import MasterDataTab from '../../../Components/GA/MasterDataTab.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    /** Daftar kategori barang / satuan / lokasi simpan GA (data sumber dropdown Inventaris). */
    let { jenis, judul, cari = '', data = [] } = $props();

    const MENU = 'ga-masterdata';
    const url = $derived(`/ga/master/${jenis}`);
    const CONTOH = { kategori: 'Contoh: ATK, Kebersihan', satuan: 'Contoh: pcs, rim, box', lokasi: 'Contoh: Gudang, Lemari ATK' };

    let form = $state(null);
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (p = null) => {
        errors = {};
        form = p ? { id: p.id, nama: p.nama, keterangan: p.keterangan ?? '', dipakai: p.dipakai, namaLama: p.nama } : { nama: '', keterangan: '' };
    };

    const simpan = (e) => {
        e?.preventDefault();
        const o = { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r), onSuccess: () => (form = null) };
        const isi = { nama: form.nama, keterangan: form.keterangan };
        if (form.id) router.put(`${url}/${form.id}`, isi, o);
        else router.post(url, isi, o);
    };

    const cariData = (v) => router.get(url, v ? { cari: v } : {}, { preserveState: true, preserveScroll: true, replace: true });
</script>

<svelte:head>
    <title>{t(judul)} - ERP Intron</title>
</svelte:head>

<PageHeader title="Master Data GA" description="Area kantor serta daftar kategori, satuan, dan lokasi simpan untuk pilihan di menu Inventaris.">
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Tambah :jenis', { jenis: t(judul) })}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<MasterDataTab aktif={jenis} />

<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
        <div class="relative w-full max-w-sm">
            <Icon name="search" size={16} class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-slate-400" />
            <TextInput value={cari} oninput={cariData} placeholder="Cari..." class="pl-9" />
        </div>
        <p class="text-xs text-slate-500">{t('Yang aktif muncul sebagai pilihan di form barang Inventaris & Pengadaan.')}</p>
    </div>

    {#if data.length}
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Nama')}</th>
                    <th class="px-4 py-3">{t('Keterangan')}</th>
                    <th class="px-4 py-3 text-right">{t('Dipakai')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each data as p (p.id)}
                    <tr class="hover:bg-slate-50/60 {p.aktif ? '' : 'opacity-60'}">
                        <td class="px-4 py-3 font-medium text-slate-800">{p.nama}</td>
                        <td class="px-4 py-3 text-slate-600">{p.keterangan || '-'}</td>
                        <td class="px-4 py-3 text-right text-slate-600 tabular-nums">{p.dipakai ? t(':n barang', { n: p.dipakai }) : '-'}</td>
                        <td class="px-4 py-3"><Badge variant={p.aktif ? 'green' : 'slate'} dot>{t(p.aktif ? 'Aktif' : 'Nonaktif')}</Badge></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if can($page, MENU, 'update')}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title={p.aktif ? t('Nonaktifkan') : t('Aktifkan')} onclick={() => router.patch(`${url}/${p.id}/status`, {}, { preserveScroll: true })}><Icon name="power" size={16} /></button>
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(p)}><Icon name="pencil" size={16} /></button>
                                {/if}
                                {#if can($page, MENU, 'delete')}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30" title={p.dipakai ? t('Masih dipakai; nonaktifkan saja') : t('Hapus')} disabled={p.dipakai > 0} onclick={() => (hapus = p)}><Icon name="trash" size={16} /></button>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    {:else}
        <EmptyState icon="list" title={cari ? 'Tidak ada yang cocok' : 'Daftar masih kosong'} description={cari ? 'Coba kata kunci lain.' : 'Tambahkan pilihan supaya bisa dipilih di form barang.'} />
    {/if}
</div>

<Modal show={Boolean(form)} title={form?.id ? t('Ubah :jenis', { jenis: t(judul) }) : t('Tambah :jenis', { jenis: t(judul) })} onclose={() => (form = null)}>
    {#if form}
        <form class="space-y-4" onsubmit={simpan}>
            <InputGroup label="Nama" error={errors.nama} required>
                <TextInput value={form.nama} oninput={(v) => (form.nama = v)} invalid={Boolean(errors.nama)} placeholder={CONTOH[jenis]} />
            </InputGroup>
            <InputGroup label="Keterangan" error={errors.keterangan} hint="Opsional">
                <TextInput value={form.keterangan} oninput={(v) => (form.keterangan = v)} />
            </InputGroup>
            {#if form.id && form.dipakai && form.nama.trim() !== form.namaLama}
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{t(':n barang yang memakai ":lama" ikut berganti menjadi ":baru".', { n: form.dipakai, lama: form.namaLama, baru: form.nama.trim() })}</p>
            {/if}
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (form = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog show={Boolean(hapus)} title="Hapus pilihan ini?" message={hapus?.nama ?? ''} confirmLabel="Hapus" variant="danger" onconfirm={() => router.delete(`${url}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) })} onclose={() => (hapus = null)} />
