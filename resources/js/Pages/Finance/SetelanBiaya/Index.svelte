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
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { setelan = [], opsi = {} } = $props();

    const MENU = 'finance-setelan-biaya';
    const bolehAksi = $derived(can($page, MENU, 'update') || can($page, MENU, 'delete'));

    // null = tertutup, { baru: true } = tambah, item = ubah
    let edit = $state(null);
    let form = $state({ nama: '', harga: ['', '', ''] });
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (item = null) => {
        edit = item ?? { baru: true };
        form = {
            nama: item?.nama ?? '',
            harga: (opsi.skema ?? []).map((_, i) => (item?.harga?.[i] != null ? String(Math.round(item.harga[i])) : '')),
        };
        errors = {};
    };

    const simpan = (e) => {
        e?.preventDefault();
        const opsiKirim = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (edit = null),
        };

        if (edit.baru) router.post('/finance/setelan-biaya', form, opsiKirim);
        else router.put(`/finance/setelan-biaya/${edit.kunci}`, edit.inti ? { harga: form.harga } : form, opsiKirim);
    };

    const hapusBiaya = () => {
        router.delete(`/finance/setelan-biaya/${hapus.kunci}`, { preserveScroll: true, onFinish: () => (hapus = null) });
    };
</script>

<svelte:head>
    <title>{t('Setelan Biaya')} - ERP Intron</title>
</svelte:head>

<PageHeader title={t('Setelan Biaya')} description="Nominal yang berlaku untuk semua siswa. Dipakai tagihan Pembayaran Pelatihan dan draft Surat Biaya.">
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Tambah Biaya')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Nama Biaya')}</th>
                    {#each opsi.skema ?? [] as sk (sk)}
                        <th class="px-4 py-3 text-right">{sk}</th>
                    {/each}
                    <th class="px-4 py-3">{t('Terakhir Diubah')}</th>
                    {#if bolehAksi}<th class="px-4 py-3 text-right">{t('Aksi')}</th>{/if}
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each setelan as s (s.kunci)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{t(s.nama)}</p>
                            {#if s.inti}<p class="text-xs text-slate-400">{t(s.keterangan ?? 'Biaya inti')}</p>{/if}
                        </td>
                        {#each s.harga as h, i (i)}
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                {#if h == null}
                                    <span class="text-xs text-slate-400">{t('Tidak berlaku')}</span>
                                {:else}
                                    <span class="font-semibold text-slate-900">{rupiah(h)}</span>
                                {/if}
                            </td>
                        {/each}
                        <td class="px-4 py-3 text-xs text-slate-500">
                            {#if s.tersimpan}
                                {s.diupdate}<br />{s.diupdate_oleh}
                            {:else}
                                <Badge variant="amber">{t('Belum diisi, memakai nilai bawaan')}</Badge>
                            {/if}
                        </td>
                        {#if bolehAksi}
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    {#if can($page, MENU, 'update')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(s)}>
                                            <Icon name="pencil" size={16} />
                                        </button>
                                    {/if}
                                    {#if can($page, MENU, 'delete') && !s.inti}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = s)}>
                                            <Icon name="trash" size={16} />
                                        </button>
                                    {/if}
                                </div>
                            </td>
                        {/if}
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

<p class="mt-4 text-xs text-slate-500">
    {t('Harga bisa berbeda per skema; skema yang dikosongkan tidak ditagih biaya itu. Urutan tagihan: Tanda Jadi, Uang Seragam, Pembayaran Hari Orientasi, Sisa Biaya Pelatihan (Total Biaya Pelatihan dikurangi Tanda Jadi, Uang Seragam, dan Hari Orientasi), biaya tambahan, lalu Biaya Keberangkatan. Di surat biaya, Tanda Jadi dan Uang Seragam ditampilkan sebagai DP Pendaftaran. Surat biaya yang sudah terbit tidak ikut berubah.')}
</p>

<Modal show={Boolean(edit)} title={edit?.baru ? t('Tambah Biaya') : t('Ubah Biaya')} subtitle={edit?.inti ? t(edit.nama) : ''} maxWidth="lg" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        {#if !edit?.inti}
            <InputGroup label="Nama Biaya" error={errors.nama} required>
                <TextInput value={form.nama} oninput={(v) => (form.nama = v)} placeholder="Contoh: Biaya MCU" invalid={Boolean(errors.nama)} />
            </InputGroup>
        {/if}

        <div>
            <p class="mb-1.5 text-sm font-medium text-slate-700">{t('Harga per Skema (Rp)')}</p>
            <div class="grid gap-3 sm:grid-cols-3">
                {#each opsi.skema ?? [] as sk, i (sk)}
                    <InputGroup label={sk} error={errors[`harga.${i}`]} hint={form.harga[i] ? rupiah(form.harga[i]) : null} required={edit?.wajib && sk !== 'Skema 3'}>
                        <TextInput type="rupiah" value={form.harga[i]} oninput={(v) => (form.harga[i] = v)} placeholder={edit?.wajib && sk !== 'Skema 3' ? null : 'Tidak berlaku'} invalid={Boolean(errors[`harga.${i}`])} />
                    </InputGroup>
                {/each}
            </div>
            {#if errors.harga}
                <p class="mt-1.5 text-xs font-medium text-rose-600">{errors.harga}</p>
            {:else}
                <p class="mt-1.5 text-xs text-slate-500">{edit?.wajib ? t('Wajib diisi untuk Skema 1 dan Skema 2. Skema 3 boleh dikosongkan (tidak ditagih).') : t('Kosongkan skema yang tidak dikenai biaya ini.')}</p>
            {/if}
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus biaya ini?"
    message={hapus ? `${hapus.nama} ${t('akan dihapus dari tagihan semua siswa. Surat yang sudah terbit tidak berubah.')}` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusBiaya}
    onclose={() => (hapus = null)}
/>
