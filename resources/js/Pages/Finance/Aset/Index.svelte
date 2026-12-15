<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import InputGroup from '../../../Components/UI/InputGroup.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import DonutChart from '../../../Components/Charts/DonutChart.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar = [], filters = {}, ringkasan = {}, per_area = [], opsi = {} } = $props();

    const MENU = 'finance-aset';

    const ringkas = (v) => {
        const n = Number(v) || 0;
        if (Math.abs(n) >= 1e9) return `${(n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
        if (Math.abs(n) >= 1e6) return `${(n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
        return String(Math.round(n));
    };

    const umurLabel = (bln) => (bln % 12 === 0 ? t(':n tahun', { n: bln / 12 }) : t(':n bulan', { n: bln }));

    const ubahFilter = (kunci, nilai) => {
        router.get('/finance/aset', { ...filters, [kunci]: nilai }, { preserveState: true, preserveScroll: true, replace: true });
    };

    let detailId = $state(null);
    const detail = $derived(daftar.find((a) => a.id === detailId) ?? null);

    let edit = $state(null);
    let form = $state({});
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (a = null) => {
        edit = a ?? {};
        form = a
            ? { nama_aset: a.nama_aset, area_id: a.area_id ? String(a.area_id) : '', tanggal_perolehan: a.tanggal_perolehan, harga_perolehan: String(Math.round(a.harga_perolehan)), umur_ekonomis_bulan: String(a.umur_ekonomis_bulan) }
            : { nama_aset: '', area_id: '', tanggal_perolehan: opsi.hari_ini, harga_perolehan: '', umur_ekonomis_bulan: '48' };
        errors = {};
    };

    // Pratinjau penyusutan di form.
    const perBulan = $derived(Number(form.harga_perolehan) > 0 && Number(form.umur_ekonomis_bulan) > 0 ? Number(form.harga_perolehan) / Number(form.umur_ekonomis_bulan) : 0);

    const simpan = (e) => {
        e?.preventDefault();
        const o = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (edit = null),
        };
        if (edit?.id) router.put(`/finance/aset/${edit.id}`, form, o);
        else router.post('/finance/aset', form, o);
    };

    const toggle = (a) => router.patch(`/finance/aset/${a.id}/status`, {}, { preserveScroll: true });
    const hapusAset = () => router.delete(`/finance/aset/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
</script>

<svelte:head>
    <title>{t('Aset & Penyusutan')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Aset & Penyusutan" description="Nilai perolehan, penyusutan garis lurus per bulan, dan nilai buku aset.">
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Tambah Aset')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Total harga perolehan')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{rupiah(ringkasan.perolehan)}</p>
        <p class="mt-1 text-xs text-slate-500">{t(':n aset aktif', { n: ringkasan.jumlah ?? 0 })}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Akumulasi penyusutan')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-rose-600 tabular-nums">{rupiah(ringkasan.akumulasi)}</p>
        <p class="mt-1 text-xs text-slate-500">{t('sampai bulan ini')}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Nilai buku')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-emerald-600 tabular-nums">{rupiah(ringkasan.nilai_buku)}</p>
        <p class="mt-1 text-xs text-slate-500">{t('perolehan dikurangi akumulasi')}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Beban penyusutan / bulan')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{rupiah(ringkasan.per_bulan)}</p>
        <p class="mt-1 text-xs text-slate-500">{t('aset yang belum habis umurnya')}</p>
    </div>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <div class="card lg:col-span-1">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">{t('Nilai Buku per Area')}</h2></div>
        <div class="p-5"><DonutChart items={per_area} format={rupiah} centerFormat={ringkas} centerLabel="Nilai buku" emptyText="Belum ada aset." /></div>
    </div>

    <div class="card lg:col-span-2">
        <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-3">
            <div class="relative">
                <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
                <TextInput value={filters.cari ?? ''} oninput={(v) => ubahFilter('cari', v)} placeholder="Cari nama aset..." class="pl-9" />
            </div>
            <SelectInput value={filters.area ?? ''} options={opsi.area ?? []} placeholder="Semua area" onchange={(v) => ubahFilter('area', v)} />
            <SelectInput value={filters.status ?? ''} options={[{ value: 'Aktif', label: 'Aktif' }, { value: 'Nonaktif', label: 'Nonaktif' }]} placeholder="Semua status" onchange={(v) => ubahFilter('status', v)} />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Aset')}</th>
                        <th class="px-4 py-3 text-right">{t('Perolehan')}</th>
                        <th class="px-4 py-3">{t('Penyusutan')}</th>
                        <th class="px-4 py-3 text-right">{t('Nilai Buku')}</th>
                        <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each daftar as a (a.id)}
                        <tr class="transition hover:bg-slate-50/60 {a.status !== 'Aktif' ? 'opacity-60' : ''}">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{a.nama_aset}</p>
                                <p class="text-xs text-slate-500">{a.area} &middot; {a.tanggal_label}</p>
                                {#if a.status !== 'Aktif'}<Badge variant="slate">{t('Nonaktif')}</Badge>{/if}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-slate-700">{rupiah(a.harga_perolehan)}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {a.habis ? 'bg-slate-400' : 'bg-rose-500'}" style="width:{a.persen}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-600 tabular-nums">{a.persen}%</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {a.habis ? t('Habis disusutkan') : t(':b/:u bulan · :rp/bln', { b: a.bulan_berjalan, u: a.umur_ekonomis_bulan, rp: rupiah(a.per_bulan) })}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-emerald-700">{rupiah(a.nilai_buku)}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detailId = a.id)}>
                                        <Icon name="eye" size={16} />
                                    </button>
                                    {#if can($page, MENU, 'update')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title={a.status === 'Aktif' ? t('Nonaktifkan') : t('Aktifkan')} onclick={() => toggle(a)}>
                                            <Icon name="power" size={16} />
                                        </button>
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(a)}>
                                            <Icon name="pencil" size={16} />
                                        </button>
                                    {/if}
                                    {#if can($page, MENU, 'delete')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = a)}>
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

        {#if daftar.length === 0}
            <EmptyState icon="bank" title="Belum ada aset" description="Tambahkan aset beserta harga perolehan dan umur ekonomisnya." />
        {/if}
    </div>
</div>

<p class="mt-4 text-xs text-slate-500">
    {t('Metode garis lurus tanpa nilai sisa: penyusutan per bulan = harga perolehan ÷ umur ekonomis, dihitung per bulan penuh sejak tanggal perolehan. Aset nonaktif (dijual, rusak, hilang) tidak dihitung di ringkasan. Data aset ini sama dengan master aset GA.')}
</p>

<Modal show={Boolean(detail)} title={detail?.nama_aset ?? ''} subtitle={detail ? `${detail.area} · ${detail.tanggal_label}` : ''} maxWidth="2xl" onclose={() => (detailId = null)}>
    {#if detail}
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 px-3 py-2"><p class="text-xs text-slate-500">{t('Harga perolehan')}</p><p class="font-semibold">{rupiah(detail.harga_perolehan)}</p></div>
            <div class="rounded-xl border border-slate-200 px-3 py-2"><p class="text-xs text-slate-500">{t('Penyusutan / bulan')}</p><p class="font-semibold">{rupiah(detail.per_bulan)}</p></div>
            <div class="rounded-xl border border-slate-200 px-3 py-2"><p class="text-xs text-slate-500">{t('Umur ekonomis')}</p><p class="font-semibold">{umurLabel(detail.umur_ekonomis_bulan)}</p><p class="text-xs text-slate-500">{t('sisa :n bulan', { n: detail.sisa_bulan })}</p></div>
        </div>

        <p class="mb-2 text-sm font-semibold text-slate-700">{t('Jadwal Penyusutan per Tahun')}</p>
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-3 py-2">{t('Tahun')}</th>
                        <th class="px-3 py-2 text-right">{t('Penyusutan')}</th>
                        <th class="px-3 py-2 text-right">{t('Akumulasi')}</th>
                        <th class="px-3 py-2 text-right">{t('Nilai Buku Akhir Tahun')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each detail.jadwal as j (j.tahun)}
                        <tr class={j.tahun === new Date().getFullYear() ? 'bg-brand-50/50 font-medium' : ''}>
                            <td class="px-3 py-2">{j.tahun}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{rupiah(j.penyusutan)}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{rupiah(j.akumulasi)}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{rupiah(j.nilai_buku)}</td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (detailId = null)}>{t('Tutup')}</AppButton>
    {/snippet}
</Modal>

<Modal show={Boolean(edit)} title={edit?.id ? t('Ubah Aset') : t('Tambah Aset')} maxWidth="lg" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Nama Aset" error={errors.nama_aset} required>
            <TextInput value={form.nama_aset} oninput={(v) => (form.nama_aset = v)} placeholder="Contoh: Laptop Lenovo ThinkPad" invalid={Boolean(errors.nama_aset)} />
        </InputGroup>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Area" error={errors.area_id}>
                <SelectInput value={form.area_id} options={opsi.area ?? []} placeholder="Tanpa area" onchange={(v) => (form.area_id = v)} />
            </InputGroup>
            <InputGroup label="Tanggal Perolehan" error={errors.tanggal_perolehan} required>
                <TextInput type="date" value={form.tanggal_perolehan} oninput={(v) => (form.tanggal_perolehan = v)} invalid={Boolean(errors.tanggal_perolehan)} />
            </InputGroup>
            <InputGroup label="Harga Perolehan (Rp)" error={errors.harga_perolehan} hint={form.harga_perolehan ? rupiah(form.harga_perolehan) : null} required>
                <TextInput type="number" value={form.harga_perolehan} oninput={(v) => (form.harga_perolehan = v)} invalid={Boolean(errors.harga_perolehan)} />
            </InputGroup>
            <InputGroup label="Umur Ekonomis (bulan)" error={errors.umur_ekonomis_bulan} hint={form.umur_ekonomis_bulan ? umurLabel(Number(form.umur_ekonomis_bulan)) : null} required>
                <TextInput type="number" value={form.umur_ekonomis_bulan} oninput={(v) => (form.umur_ekonomis_bulan = v)} invalid={Boolean(errors.umur_ekonomis_bulan)} />
            </InputGroup>
        </div>

        <div class="flex flex-wrap gap-1.5">
            {#each opsi.umur ?? [] as u (u.bulan)}
                <button
                    type="button"
                    class="rounded-lg border px-2.5 py-1 text-xs transition {String(u.bulan) === String(form.umur_ekonomis_bulan) ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-200 text-slate-600 hover:border-brand-300'}"
                    onclick={() => (form.umur_ekonomis_bulan = String(u.bulan))}
                >
                    {t(u.label)}
                </button>
            {/each}
        </div>

        {#if perBulan > 0}
            <p class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800">
                {t('Penyusutan :rp per bulan (:th per tahun).', { rp: rupiah(perBulan), th: rupiah(perBulan * 12) })}
            </p>
        {/if}
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus aset ini?"
    message={hapus ? `${hapus.nama_aset} (${rupiah(hapus.harga_perolehan)}). ${t('Kalau aset dijual atau rusak, lebih baik dinonaktifkan supaya riwayatnya tetap ada.')}` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusAset}
    onclose={() => (hapus = null)}
/>
