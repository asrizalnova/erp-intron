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
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { data = { data: [] }, filter = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'ga-aset';
    const URL = '/ga/pemantauan-aset';

    const query = (ubah = {}) => Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const ubahFilter = (ubah) => router.get(URL, query({ page: '', ...ubah }), { preserveState: true, preserveScroll: true, replace: true });
    const adaFilter = $derived(Object.values(filter).some((v) => v));

    const WARNA_TOMBOL = { Baik: 'bg-emerald-600', 'Perlu perbaikan': 'bg-amber-500', Rusak: 'bg-rose-600', Hilang: 'bg-slate-600' };

    // ----- Catat kondisi -----
    let form = $state(null);
    let errors = $state({});
    let processing = $state(false);

    const buka = (aset, cek = null) => {
        errors = {};
        form = cek
            ? { id: cek.id, aset, aset_id: aset.id, tanggal: cek.tanggal, kondisi: cek.kondisi, catatan: cek.catatan ?? '' }
            : { aset, aset_id: aset.id, tanggal: opsi.hari_ini, kondisi: 'Baik', catatan: '' };
    };

    const simpan = (e) => {
        e?.preventDefault();
        const { id, aset: _, ...isi } = form;
        const o = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => {
                const asetIni = form.aset;
                form = null;
                if (riwayat?.aset?.id === asetIni.id) muatRiwayat(asetIni);
            },
        };
        if (id) router.put(`${URL}/${id}`, isi, o);
        else router.post(URL, isi, o);
    };

    // ----- Riwayat per aset -----
    let riwayat = $state(null);
    const muatRiwayat = async (aset) => {
        riwayat = { aset, baris: null };
        const res = await fetch(`${URL}/aset/${aset.id}/riwayat`, { headers: { Accept: 'application/json' } });
        if (riwayat?.aset?.id === aset.id) riwayat.baris = res.ok ? await res.json() : [];
    };

    let hapus = $state(null);
    const hapusCek = () =>
        router.delete(`${URL}/${hapus.id}`, {
            preserveScroll: true,
            onFinish: () => {
                const aset = riwayat?.aset;
                hapus = null;
                if (aset) muatRiwayat(aset);
            },
        });
</script>

<svelte:head>
    <title>{t('Pemantauan Aset')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Pemantauan Aset" description="Catat kondisi aset kantor secara berkala dan pantau yang perlu dicek ulang.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => (window.location.href = `${URL}/ekspor`)}>{t('Download Excel')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-slate-200" onclick={() => router.get(URL)}>
        <p class="text-xs text-slate-500">{t('Aset aktif')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total ?? 0}</p>
    </button>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-emerald-200" onclick={() => router.get(URL, { kondisi: 'Baik' })}>
        <p class="text-xs text-slate-500">{t('Kondisi baik')}</p><p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.baik ?? 0}</p>
    </button>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-rose-200" onclick={() => router.get(URL, { perlu_cek: 1 })}>
        <p class="text-xs text-slate-500">{t('Bermasalah')}</p><p class="mt-1 text-2xl font-semibold text-rose-600 tabular-nums">{ringkasan.bermasalah ?? 0}</p>
        <p class="text-xs text-slate-400">{t('Perlu perbaikan, rusak, hilang')}</p>
    </button>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-amber-200" onclick={() => router.get(URL, { perlu_cek: 1 })}>
        <p class="text-xs text-slate-500">{t('Perlu dicek ulang')}</p><p class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{ringkasan.perlu_cek ?? 0}</p>
        <p class="text-xs text-slate-400">{t('Bermasalah / belum dicek > :n hari', { n: opsi.interval })}</p>
    </button>
</div>

<div class="card mt-5">
    <div class="grid items-center gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative">
            <Icon name="search" size={16} class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-slate-400" />
            <TextInput value={filter.cari ?? ''} oninput={(v) => ubahFilter({ cari: v })} placeholder="Cari nama aset..." class="pl-9" />
        </div>
        <SelectInput value={filter.area ?? ''} options={opsi.area ?? []} placeholder="Semua area" onchange={(v) => ubahFilter({ area: v })} />
        <SelectInput value={filter.kondisi ?? ''} options={[...(opsi.kondisi ?? []), { value: 'belum', label: 'Belum pernah dicek' }]} placeholder="Semua kondisi" onchange={(v) => ubahFilter({ kondisi: v })} />
        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600" checked={Boolean(filter.perlu_cek)} onchange={(e) => ubahFilter({ perlu_cek: e.currentTarget.checked ? 1 : '' })} />
            {t('Hanya yang perlu dicek ulang')}
        </label>
    </div>

    {#if data.data.length}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Aset')}</th>
                        <th class="px-3 py-3">{t('Area')}</th>
                        <th class="px-3 py-3">{t('Kondisi terakhir')}</th>
                        <th class="px-3 py-3">{t('Dicek')}</th>
                        <th class="px-3 py-3">{t('Catatan')}</th>
                        <th class="px-3 py-3 text-right">{t('Aksi')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each data.data as a (a.id)}
                        <tr class="align-top hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{a.nama}</p>
                                {#if a.diperoleh}<p class="text-xs text-slate-400">{t('Diperoleh :tgl', { tgl: a.diperoleh })}</p>{/if}
                            </td>
                            <td class="px-3 py-3 text-slate-600">{a.area ?? '-'}</td>
                            <td class="px-3 py-3">
                                {#if a.kondisi}<Badge variant={opsi.warna?.[a.kondisi] ?? 'slate'} dot>{t(a.kondisi)}</Badge>{:else}<span class="text-xs text-slate-400">{t('Belum pernah dicek')}</span>{/if}
                                {#if a.sedang_diperbaiki}<p class="mt-1 flex items-center gap-1 text-xs text-sky-600"><Icon name="wrench" size={12} />{t('Sedang diperbaiki')}</p>{/if}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                {#if a.tanggal}
                                    <p class="text-slate-700">{a.tanggal}</p>
                                    <p class="text-xs {a.hari > opsi.interval ? 'text-amber-600' : 'text-slate-400'}">{a.hari === 0 ? t('hari ini') : t(':n hari lalu', { n: a.hari })}</p>
                                {:else}
                                    <span class="text-xs text-amber-600">{t('Perlu dicek')}</span>
                                {/if}
                            </td>
                            <td class="max-w-72 px-3 py-3 text-xs text-slate-600"><p class="line-clamp-2" title={a.catatan}>{a.catatan || '-'}</p></td>
                            <td class="px-3 py-3">
                                <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                    {#if can($page, MENU, 'create')}
                                        <AppButton variant={a.perlu_cek ? 'primary' : 'secondary'} icon="check" onclick={() => buka(a)}>{t('Catat Kondisi')}</AppButton>
                                    {/if}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Riwayat kondisi')} onclick={() => muatRiwayat(a)}><Icon name="history" size={16} /></button>
                                    {#if a.kondisi && a.kondisi !== 'Baik' && !a.sedang_diperbaiki && can($page, 'ga-pemeliharaan', 'create')}
                                        <a href={`/ga/pemeliharaan?lapor=${a.id}`} class="rounded-lg p-1.5 text-amber-500 transition hover:bg-amber-50" title={t('Laporkan untuk diperbaiki')}><Icon name="wrench" size={16} /></a>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {:else}
        <EmptyState icon="search" title={adaFilter ? 'Tidak ada aset yang cocok' : 'Belum ada aset'} description={adaFilter ? 'Ganti atau kosongkan filter di atas.' : 'Aset didaftarkan oleh Finance di menu Aset & Penyusutan; setelah itu muncul di sini untuk dipantau kondisinya.'} />
    {/if}
    <Pagination paginator={data} />
</div>

<!-- Riwayat kondisi -->
<Modal show={Boolean(riwayat)} title={riwayat ? t('Riwayat Kondisi: :nama', { nama: riwayat.aset.nama }) : ''} maxWidth="2xl" onclose={() => (riwayat = null)}>
    {#if riwayat}
        {#if riwayat.baris === null}
            <p class="py-6 text-center text-sm text-slate-500">{t('Memuat...')}</p>
        {:else if riwayat.baris.length === 0}
            <p class="py-6 text-center text-sm text-slate-500">{t('Aset ini belum pernah dicek.')}</p>
        {:else}
            <ol class="relative space-y-4 border-l border-slate-200 pl-5">
                {#each riwayat.baris as r (r.id)}
                    <li>
                        <span class="absolute -left-1.5 mt-1.5 h-3 w-3 rounded-full border-2 border-white {r.kondisi === 'Baik' ? 'bg-emerald-500' : r.kondisi === 'Hilang' ? 'bg-slate-500' : r.kondisi === 'Rusak' ? 'bg-rose-500' : 'bg-amber-500'}"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-medium text-slate-800">{r.tanggal_label}</span>
                            <Badge variant={opsi.warna?.[r.kondisi] ?? 'slate'}>{t(r.kondisi)}</Badge>
                            {#if r.dicatat_oleh}<span class="text-xs text-slate-400">{r.dicatat_oleh}</span>{/if}
                            <span class="ml-auto flex gap-1">
                                {#if can($page, MENU, 'update')}<button type="button" class="rounded p-1 text-slate-400 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(riwayat.aset, r)}><Icon name="pencil" size={14} /></button>{/if}
                                {#if can($page, MENU, 'delete')}<button type="button" class="rounded p-1 text-slate-400 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = r)}><Icon name="trash" size={14} /></button>{/if}
                            </span>
                        </div>
                        {#if r.catatan}<p class="mt-1 text-sm whitespace-pre-line text-slate-600">{r.catatan}</p>{/if}
                    </li>
                {/each}
            </ol>
        {/if}
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (riwayat = null)}>{t('Tutup')}</AppButton>
        {#if riwayat && can($page, MENU, 'create')}<AppButton icon="check" onclick={() => buka(riwayat.aset)}>{t('Catat Kondisi')}</AppButton>{/if}
    {/snippet}
</Modal>

<!-- Catat kondisi -->
<Modal show={Boolean(form)} title={form?.id ? t('Ubah Catatan Kondisi') : t('Catat Kondisi Aset')} onclose={() => (form = null)}>
    {#if form}
        <form class="space-y-4" onsubmit={simpan}>
            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm"><span class="font-medium text-slate-800">{form.aset.nama}</span>{#if form.aset.area}<span class="text-slate-500"> · {form.aset.area}</span>{/if}</p>
            <InputGroup label="Kondisi" error={errors.kondisi} required>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    {#each opsi.kondisi ?? [] as k (k.value)}
                        <button
                            type="button"
                            class="rounded-lg border px-2 py-2 text-sm font-medium transition {form.kondisi === k.value ? `${WARNA_TOMBOL[k.value]} border-transparent text-white` : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'}"
                            onclick={() => (form.kondisi = k.value)}>{t(k.label)}</button
                        >
                    {/each}
                </div>
            </InputGroup>
            <InputGroup label="Tanggal cek" error={errors.tanggal} required>
                <TextInput type="date" value={form.tanggal} oninput={(v) => (form.tanggal = v)} invalid={Boolean(errors.tanggal)} />
            </InputGroup>
            <InputGroup label="Catatan" error={errors.catatan} required={form.kondisi !== 'Baik'} hint={form.kondisi === 'Baik' ? 'Opsional' : 'Apa yang rusak / hilang, dan sejak kapan'}>
                <textarea rows="3" class="form-input-base {errors.catatan ? 'border-rose-400' : ''}" value={form.catatan} oninput={(e) => (form.catatan = e.currentTarget.value)}></textarea>
            </InputGroup>
            {#if form.kondisi === 'Perlu perbaikan' || form.kondisi === 'Rusak'}
                <p class="text-xs text-slate-500">{t('Setelah disimpan, laporkan untuk diperbaiki lewat tombol kunci pas di baris aset ini.')}</p>
            {/if}
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (form = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog show={Boolean(hapus)} title="Hapus catatan kondisi ini?" message={hapus ? `${hapus.tanggal_label} · ${hapus.kondisi}` : ''} confirmLabel="Hapus" variant="danger" onconfirm={hapusCek} onclose={() => (hapus = null)} />
