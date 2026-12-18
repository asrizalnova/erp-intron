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
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar, filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'finance-dana-talang';

    let detailId = $state(null);
    const detail = $derived(daftar.data.find((s) => s.id === detailId) ?? null);

    let catat = $state(null);
    let form = $state({ tipe: '', jumlah: '', metode: '', keterangan: '' });
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const ubahFilter = (kunci, nilai) => {
        router.get('/finance/dana-talang', { ...filters, [kunci]: nilai }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const bukaCatat = (s, tipe = 'Talangan') => {
        catat = s;
        form = { tipe, jumlah: tipe === 'Pelunasan' && s.saldo > 0 ? String(Math.round(s.saldo)) : '', metode: opsi.metode?.[0] ?? '', keterangan: '' };
        errors = {};
    };

    const simpan = (e) => {
        e?.preventDefault();
        router.post(`/finance/dana-talang/${catat.id}`, form, {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (catat = null),
        });
    };

    const hapusBaris = () => {
        router.delete(`/finance/dana-talang/baris/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
    };
</script>

<svelte:head>
    <title>{t('Dana Talang')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Dana Talang')}
    description="Siswa diambil otomatis dari hasil Lulus Psikotes. Catat dana yang ditalangi LPK dan pelunasannya per siswa."
/>

<div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">{t('Siswa lulus psikotes')}</p>
        <p class="text-2xl font-semibold text-slate-900">{ringkasan.siswa ?? 0}</p>
    </div>
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">{t('Total ditalangi')}</p>
        <p class="text-xl font-semibold text-slate-900">{rupiah(ringkasan.talangan)}</p>
    </div>
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">{t('Total dilunasi')}</p>
        <p class="text-xl font-semibold text-emerald-600">{rupiah(ringkasan.pelunasan)}</p>
    </div>
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">{t('Sisa talangan')}</p>
        <p class="text-xl font-semibold text-amber-600">{rupiah(ringkasan.saldo)}</p>
    </div>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput value={filters.cari ?? ''} oninput={(v) => ubahFilter('cari', v)} placeholder="Cari nama siswa atau batch..." class="pl-9" />
    </div>
    <SelectInput
        value={filters.batch ?? ''}
        options={(opsi.batch ?? []).map((b) => ({ value: b, label: b }))}
        placeholder="Semua batch"
        onchange={(v) => ubahFilter('batch', v)}
    />
    <SelectInput
        value={filters.skema ?? ''}
        options={(opsi.skema ?? []).map((s) => ({ value: s, label: s }))}
        placeholder="Semua skema"
        onchange={(v) => ubahFilter('skema', v)}
    />
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Siswa')}</th>
                    <th class="px-4 py-3">{t('Skema')}</th>
                    <th class="px-4 py-3 text-right">{t('Ditalangi')}</th>
                    <th class="px-4 py-3 text-right">{t('Dilunasi')}</th>
                    <th class="px-4 py-3 text-right">{t('Sisa')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each daftar.data as s (s.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{s.nama_calon}</p>
                            <p class="text-xs text-slate-500">{s.batch || t('tanpa batch')}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{s.skema || '-'}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-slate-700">{rupiah(s.talangan)}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-emerald-600">{rupiah(s.pelunasan)}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            {#if s.talangan === 0}
                                <span class="text-xs text-slate-400">{t('Belum ada talangan')}</span>
                            {:else if s.saldo <= 0}
                                <Badge variant="green" dot>{t('Lunas')}</Badge>
                            {:else}
                                <span class="font-semibold text-amber-600">{rupiah(s.saldo)}</span>
                            {/if}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detailId = s.id)}>
                                    <Icon name="eye" size={16} />
                                </button>
                                {#if can($page, MENU, 'create')}
                                    <AppButton icon="plus" onclick={() => bukaCatat(s)}>{t('Catat')}</AppButton>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if daftar.data.length === 0}
        <EmptyState icon="wallet" title="Belum ada siswa" description="Siswa muncul di sini otomatis setelah HR mencatat hasil Lulus Psikotes." />
    {/if}

    <Pagination paginator={daftar} />
</div>

<Modal show={Boolean(detail)} title={detail?.nama_calon ?? ''} subtitle={detail ? `${detail.batch || t('tanpa batch')} · ${detail.skema || '-'}` : ''} maxWidth="3xl" onclose={() => (detailId = null)}>
    {#if detail}
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 px-3 py-2"><p class="text-xs text-slate-500">{t('Ditalangi')}</p><p class="font-semibold">{rupiah(detail.talangan)}</p></div>
            <div class="rounded-xl border border-slate-200 px-3 py-2"><p class="text-xs text-slate-500">{t('Dilunasi')}</p><p class="font-semibold text-emerald-600">{rupiah(detail.pelunasan)}</p></div>
            <div class="rounded-xl border border-slate-200 px-3 py-2"><p class="text-xs text-slate-500">{t('Sisa')}</p><p class="font-semibold text-amber-600">{rupiah(detail.saldo)}</p></div>
        </div>

        {#if detail.riwayat.length === 0}
            <p class="text-sm text-slate-500">{t('Belum ada catatan dana talang.')}</p>
        {:else}
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500">
                        <tr>
                            <th class="px-3 py-2">{t('Tanggal')}</th>
                            <th class="px-3 py-2">{t('Tipe')}</th>
                            <th class="px-3 py-2">{t('Metode')}</th>
                            <th class="px-3 py-2">{t('Keterangan')}</th>
                            <th class="px-3 py-2 text-right">{t('Jumlah')}</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        {#each detail.riwayat as d (d.id)}
                            <tr>
                                <td class="px-3 py-2 whitespace-nowrap text-slate-600">{d.tanggal}<p class="text-xs text-slate-400">{d.pic}</p></td>
                                <td class="px-3 py-2"><Badge variant={d.tipe === 'Talangan' ? 'sky' : 'green'}>{t(d.tipe)}</Badge></td>
                                <td class="px-3 py-2 text-slate-600">{d.metode ? t(d.metode) : '-'}</td>
                                <td class="px-3 py-2 text-slate-600">{d.keterangan || '-'}</td>
                                <td class="px-3 py-2 text-right font-semibold whitespace-nowrap">{rupiah(d.jumlah)}</td>
                                <td class="px-3 py-2 text-right">
                                    {#if can($page, MENU, 'delete')}
                                        <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = d)}>
                                            <Icon name="trash" size={14} />
                                        </button>
                                    {/if}
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {/if}
    {/if}

    {#snippet footer()}
        {#if detail && can($page, MENU, 'create')}
            {#if detail.saldo > 0}
                <AppButton variant="secondary" icon="check" onclick={() => { const s = detail; detailId = null; bukaCatat(s, 'Pelunasan'); }}>{t('Catat Pelunasan')}</AppButton>
            {/if}
            <AppButton icon="plus" onclick={() => { const s = detail; detailId = null; bukaCatat(s); }}>{t('Catat Talangan')}</AppButton>
        {:else}
            <AppButton variant="secondary" onclick={() => (detailId = null)}>{t('Tutup')}</AppButton>
        {/if}
    {/snippet}
</Modal>

<Modal show={Boolean(catat)} title={t('Catat Dana Talang')} subtitle={catat ? `${catat.nama_calon} · ${t('Sisa')} ${rupiah(catat.saldo)}` : ''} maxWidth="lg" onclose={() => (catat = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Tipe" error={errors.tipe} required>
            <div class="grid grid-cols-2 gap-2">
                {#each opsi.tipe ?? [] as tp (tp)}
                    <button
                        type="button"
                        class="rounded-xl border px-3 py-2 text-left text-sm transition {form.tipe === tp ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-200 hover:border-brand-300'}"
                        onclick={() => (form.tipe = tp)}
                    >
                        <span class="block font-medium">{t(tp)}</span>
                        <span class="block text-xs text-slate-500">{tp === 'Talangan' ? t('LPK mengeluarkan dana untuk siswa') : t('Siswa mengembalikan dana talangan')}</span>
                    </button>
                {/each}
            </div>
        </InputGroup>
        <InputGroup label="Jumlah (Rp)" error={errors.jumlah} required>
            <TextInput type="rupiah" value={form.jumlah} oninput={(v) => (form.jumlah = v)} invalid={Boolean(errors.jumlah)} />
        </InputGroup>
        <InputGroup label="Metode" error={errors.metode} required>
            <SelectInput value={form.metode} options={(opsi.metode ?? []).map((m) => ({ value: m, label: m }))} onchange={(v) => (form.metode = v)} />
        </InputGroup>
        <InputGroup label="Keterangan" error={errors.keterangan}>
            <TextInput value={form.keterangan} oninput={(v) => (form.keterangan = v)} placeholder="Contoh: biaya keberangkatan batch 12" />
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (catat = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus baris dana talang?"
    message={hapus ? `${t(hapus.tipe)} ${rupiah(hapus.jumlah)} (${hapus.tanggal})` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusBaris}
    onclose={() => (hapus = null)}
/>
