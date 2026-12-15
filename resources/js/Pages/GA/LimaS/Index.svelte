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

    let { kartu = [], riwayat = { data: [] }, filter = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'ga-5s';
    const URL = '/ga/5s';

    const limaS = $derived(opsi.lima_s ?? []);
    const query = (ubah = {}) => Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const ubahFilter = (ubah) => router.get(URL, query(ubah), { preserveState: true, preserveScroll: true, replace: true });
    const adaFilter = $derived(Object.values(filter).some((v) => v));

    // Warna skor 1-5 (merah -> hijau) dan status dari rata-rata (sama dengan server: >=4 Baik, >=3 Cukup).
    const warnaSkor = (n) => (n >= 4 ? 'bg-emerald-500' : n >= 3 ? 'bg-amber-400' : 'bg-rose-500');
    const teksSkor = (n) => (n >= 4 ? 'text-emerald-600' : n >= 3 ? 'text-amber-600' : 'text-rose-600');
    const statusDari = (r) => (r >= 4 ? 'Baik' : r >= 3 ? 'Cukup' : 'Perlu perbaikan');

    let form = $state(null);
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (c = null, areaId = '') => {
        errors = {};
        form = c
            ? { id: c.id, area_id: String(c.area_id), tanggal: c.tanggal, catatan: c.catatan ?? '', ...Object.fromEntries(limaS.map((s) => [`skor_${s.kunci}`, c.skor[s.kunci]])) }
            : { area_id: areaId ? String(areaId) : '', tanggal: opsi.hari_ini, catatan: '', ...Object.fromEntries(limaS.map((s) => [`skor_${s.kunci}`, null])) };
    };

    const rataForm = $derived.by(() => {
        if (!form) return null;
        const n = limaS.map((s) => form[`skor_${s.kunci}`]).filter(Boolean);
        return n.length === limaS.length ? Math.round((n.reduce((a, b) => a + b, 0) / n.length) * 10) / 10 : null;
    });

    const simpan = (e) => {
        e?.preventDefault();
        const { id, ...isi } = form;
        const o = { preserveScroll: true, onStart: () => (processing = true), onFinish: () => (processing = false), onError: (r) => (errors = r), onSuccess: () => (form = null) };
        if (id) router.put(`${URL}/${id}`, isi, o);
        else router.post(URL, isi, o);
    };

    // Saat mengubah catatan lama untuk area yang sudah nonaktif, areanya tetap bisa dipilih.
    const opsiArea = $derived(form?.id ? opsi.semua_area ?? [] : opsi.area ?? []);
</script>

<svelte:head>
    <title>{t('Checklist 5S')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Checklist 5S" description="Nilai kerapian & kebersihan tiap area (skor 1–5) dan pantau area yang perlu perbaikan.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => (window.location.href = `${URL}/ekspor?${new URLSearchParams(query())}`)}>{t('Download Excel')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" disabled={!(opsi.area ?? []).length} onclick={() => buka()}>{t('Isi Checklist')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Area aktif')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.area ?? 0}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Kondisi baik')}</p><p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.baik ?? 0}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Perlu perbaikan')}</p><p class="mt-1 text-2xl font-semibold text-rose-600 tabular-nums">{ringkasan.perbaikan ?? 0}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Perlu dicek')}</p><p class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{ringkasan.perlu_cek ?? 0}</p><p class="text-xs text-slate-400">{t('Belum dicek > :n hari', { n: opsi.interval })}</p></div>
</div>

<!-- Kondisi terakhir tiap area -->
<h2 class="mt-6 mb-3 text-sm font-semibold text-slate-900">{t('Kondisi terakhir per area')}</h2>
{#if kartu.length}
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        {#each kartu as a (a.id)}
            <div class="card p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-medium text-slate-800">{a.nama}</p>
                        <p class="text-xs {a.perlu_cek ? 'text-amber-600' : 'text-slate-500'}">
                            {#if a.tanggal}{t('Dicek :tgl', { tgl: a.tanggal })} · {a.hari === 0 ? t('hari ini') : t(':n hari lalu', { n: a.hari })}{:else}{t('Belum pernah dicek')}{/if}
                        </p>
                    </div>
                    {#if a.status}
                        <div class="text-right">
                            <p class="text-xl font-semibold tabular-nums {teksSkor(a.rata)}">{a.rata}</p>
                            <Badge variant={opsi.warna?.[a.status] ?? 'slate'} dot>{t(a.status)}</Badge>
                        </div>
                    {/if}
                </div>
                {#if a.skor}
                    <div class="mt-3 space-y-1.5">
                        {#each limaS as s (s.kunci)}
                            <div class="flex items-center gap-2 text-xs">
                                <span class="w-16 shrink-0 text-slate-500">{s.nama}</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {warnaSkor(a.skor[s.kunci])}" style="width: {a.skor[s.kunci] * 20}%"></div>
                                </div>
                                <span class="w-3 text-right font-medium text-slate-700 tabular-nums">{a.skor[s.kunci]}</span>
                            </div>
                        {/each}
                    </div>
                {/if}
                {#if can($page, MENU, 'create')}
                    <button type="button" class="mt-3 text-xs font-medium text-brand-600 hover:underline" onclick={() => buka(null, a.id)}>{t(a.perlu_cek ? 'Cek sekarang' : 'Isi checklist baru')} →</button>
                {/if}
            </div>
        {/each}
    </div>
{:else}
    <div class="card"><EmptyState icon="broom" title="Belum ada area" description="Tambahkan area kantor dulu di GA › Master Data." /></div>
{/if}

<!-- Riwayat -->
<div class="card mt-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
        <h2 class="text-sm font-semibold text-slate-900">{t('Riwayat checklist')}</h2>
        <div class="grid w-full gap-2 sm:grid-cols-2 lg:w-auto lg:grid-cols-4">
            <SelectInput value={filter.area ?? ''} options={opsi.semua_area ?? []} placeholder="Semua area" onchange={(v) => ubahFilter({ area: v, page: '' })} />
            <SelectInput value={filter.status ?? ''} options={opsi.status ?? []} placeholder="Semua status" onchange={(v) => ubahFilter({ status: v, page: '' })} />
            <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari tanggal" oninput={(v) => ubahFilter({ dari: v, page: '' })} />
            <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga tanggal" oninput={(v) => ubahFilter({ hingga: v, page: '' })} />
        </div>
    </div>

    {#if riwayat.data.length}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Tanggal')}</th>
                        <th class="px-3 py-3">{t('Area')}</th>
                        {#each limaS as s (s.kunci)}<th class="px-2 py-3 text-center" title={t(s.arti)}>{s.nama}</th>{/each}
                        <th class="px-3 py-3 text-center">{t('Rata-rata')}</th>
                        <th class="px-3 py-3">{t('Status')}</th>
                        <th class="px-3 py-3">{t('Catatan')}</th>
                        <th class="px-3 py-3 text-right">{t('Aksi')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each riwayat.data as c (c.id)}
                        <tr class="align-top hover:bg-slate-50/60">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{c.tanggal_label}</td>
                            <td class="px-3 py-3 font-medium whitespace-nowrap text-slate-800">{c.area ?? '-'}</td>
                            {#each limaS as s (s.kunci)}<td class="px-2 py-3 text-center font-medium tabular-nums {teksSkor(c.skor[s.kunci])}">{c.skor[s.kunci]}</td>{/each}
                            <td class="px-3 py-3 text-center font-semibold tabular-nums {teksSkor(c.rata)}">{c.rata}</td>
                            <td class="px-3 py-3 whitespace-nowrap"><Badge variant={opsi.warna?.[c.status] ?? 'slate'} dot>{t(c.status)}</Badge></td>
                            <td class="max-w-64 px-3 py-3 text-xs text-slate-600">
                                <p class="line-clamp-2" title={c.catatan}>{c.catatan || '-'}</p>
                                {#if c.dicatat_oleh}<p class="mt-0.5 text-slate-400">{c.dicatat_oleh}</p>{/if}
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    {#if can($page, MENU, 'update')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(c)}><Icon name="pencil" size={16} /></button>
                                    {/if}
                                    {#if can($page, MENU, 'delete')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = c)}><Icon name="trash" size={16} /></button>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {:else}
        <EmptyState icon="broom" title={adaFilter ? 'Tidak ada checklist yang cocok' : 'Belum ada checklist'} description={adaFilter ? 'Ganti atau kosongkan filter di atas.' : 'Isi checklist 5S untuk tiap area secara rutin, misalnya sebulan sekali.'} />
    {/if}
    <Pagination paginator={riwayat} />
</div>

<!-- Form checklist -->
<Modal show={Boolean(form)} title={form?.id ? t('Ubah Checklist 5S') : t('Isi Checklist 5S')} maxWidth="2xl" onclose={() => (form = null)}>
    {#if form}
        <form class="space-y-4" onsubmit={simpan}>
            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup label="Area" error={errors.area_id} required>
                    <SelectInput value={form.area_id} options={opsiArea} placeholder="Pilih area" onchange={(v) => (form.area_id = v)} invalid={Boolean(errors.area_id)} />
                </InputGroup>
                <InputGroup label="Tanggal" error={errors.tanggal} required>
                    <TextInput type="date" value={form.tanggal} oninput={(v) => (form.tanggal = v)} invalid={Boolean(errors.tanggal)} />
                </InputGroup>
            </div>

            <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                {#each limaS as s (s.kunci)}
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800">{s.nama}</p>
                            <p class="text-xs text-slate-500">{t(s.arti)}</p>
                        </div>
                        <div class="flex gap-1">
                            {#each [1, 2, 3, 4, 5] as n (n)}
                                <button
                                    type="button"
                                    title={t(opsi.skor?.[n] ?? '')}
                                    class="h-9 w-9 rounded-lg border text-sm font-semibold transition {form[`skor_${s.kunci}`] === n ? `${warnaSkor(n)} border-transparent text-white` : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'}"
                                    onclick={() => (form[`skor_${s.kunci}`] = n)}>{n}</button
                                >
                            {/each}
                        </div>
                    </div>
                {/each}
            </div>
            {#if Object.keys(errors).some((k) => k.startsWith('skor_'))}<p class="text-xs text-rose-600">{t('Semua skor 5S wajib diisi.')}</p>{/if}

            <p class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-2.5 text-sm">
                <span class="text-slate-500">{t('1 = sangat kurang · 3 = cukup · 5 = sangat baik')}</span>
                {#if rataForm !== null}
                    <span class="flex items-center gap-2"><span class="font-semibold tabular-nums {teksSkor(rataForm)}">{rataForm}</span><Badge variant={opsi.warna?.[statusDari(rataForm)] ?? 'slate'} dot>{t(statusDari(rataForm))}</Badge></span>
                {/if}
            </p>

            <InputGroup label="Catatan / temuan" error={errors.catatan} hint="Contoh: kabel berantakan di bawah meja, tempat sampah penuh">
                <textarea rows="3" class="form-input-base" value={form.catatan} oninput={(e) => (form.catatan = e.currentTarget.value)}></textarea>
            </InputGroup>
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (form = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog show={Boolean(hapus)} title="Hapus checklist ini?" message={hapus ? `${hapus.area} · ${hapus.tanggal_label}` : ''} confirmLabel="Hapus" variant="danger" onconfirm={() => router.delete(`${URL}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) })} onclose={() => (hapus = null)} />
