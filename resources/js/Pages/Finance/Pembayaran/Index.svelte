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

    const MENU = 'finance';

    let detailId = $state(null);
    const detail = $derived(daftar.data.find((s) => s.id === detailId) ?? null);

    let catat = $state(null);
    let form = $state({ jumlah: '', metode: '', catatan: '' });
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const ubahFilter = (kunci, nilai) => {
        router.get('/finance/pembayaran', { ...filters, [kunci]: nilai }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const bukaCatat = (s) => {
        catat = s;
        form = { jumlah: String(Math.round(s.sisa)), metode: opsi.metode?.[0] ?? '', catatan: '' };
        errors = {};
    };

    const simpan = (e) => {
        e?.preventDefault();
        router.post(`/finance/pembayaran/${catat.id}`, form, {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (catat = null),
        });
    };

    const hapusBaris = () => {
        router.delete(`/finance/pembayaran/baris/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
    };

    const persen = (s) => (s.total_tagihan > 0 ? Math.min(100, Math.round((s.dibayar / s.total_tagihan) * 100)) : 0);
</script>

<svelte:head>
    <title>{t('Pembayaran Pelatihan')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Pembayaran Pelatihan')}
    description="Siswa diambil otomatis dari hasil Lulus Psikotes. Catat uang masuk, sistem membaginya ke tahap tagihan."
/>

{#if (opsi.setelan_belum_lengkap ?? []).length > 0}
    <p class="card mb-5 border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        {t('Setelan biaya belum lengkap, tagihan masih memakai nilai bawaan. Isi dulu di menu Setelan Biaya.')}
    </p>
{/if}

<div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">{t('Siswa lulus psikotes')}</p>
        <p class="text-2xl font-semibold text-slate-900">{ringkasan.siswa ?? 0}</p>
    </div>
    <button type="button" class="card px-4 py-3 text-left transition hover:border-brand-300" onclick={() => ubahFilter('status', 'Lunas')}>
        <p class="text-xs text-slate-500">{t('Sudah lunas')}</p>
        <p class="text-2xl font-semibold text-emerald-600">{ringkasan.lunas ?? 0}</p>
    </button>
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">{t('Total dibayar')}</p>
        <p class="text-xl font-semibold text-slate-900">{rupiah(ringkasan.dibayar)}</p>
    </div>
    <button type="button" class="card px-4 py-3 text-left transition hover:border-brand-300" onclick={() => ubahFilter('status', 'Belum Lunas')}>
        <p class="text-xs text-slate-500">{t('Sisa tagihan')}</p>
        <p class="text-xl font-semibold text-amber-600">{rupiah(ringkasan.sisa)}</p>
    </button>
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
        value={filters.status ?? ''}
        options={[{ value: 'Belum Lunas', label: 'Belum Lunas' }, { value: 'Lunas', label: 'Lunas' }]}
        placeholder="Semua status"
        onchange={(v) => ubahFilter('status', v)}
    />
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Siswa')}</th>
                    <th class="px-4 py-3 text-right">{t('Total Tagihan')}</th>
                    <th class="px-4 py-3 text-right">{t('Dibayar')}</th>
                    <th class="px-4 py-3 text-right">{t('Sisa')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each daftar.data as s (s.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{s.nama_calon}</p>
                            <p class="text-xs text-slate-500">{s.batch || t('tanpa batch')} &middot; {s.skema || t('skema belum diisi')}</p>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-slate-700">{rupiah(s.total_tagihan)}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <p class="font-semibold text-slate-900">{rupiah(s.dibayar)}</p>
                            <div class="mt-1 ml-auto h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {persen(s)}%"></div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {s.sisa > 0 ? 'text-amber-600' : 'text-slate-400'}">{rupiah(s.sisa)}</td>
                        <td class="px-4 py-3">
                            <Badge variant={s.lunas ? 'green' : s.dibayar > 0 ? 'amber' : 'slate'} dot>
                                {s.lunas ? t('Lunas') : s.dibayar > 0 ? t('Sebagian') : t('Belum bayar')}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detailId = s.id)}>
                                    <Icon name="eye" size={16} />
                                </button>
                                {#if can($page, MENU, 'create') && !s.lunas}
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
        <div class="space-y-5">
            <div>
                <p class="mb-2 text-sm font-semibold text-slate-700">{t('Tahap Tagihan')}</p>
                <div class="space-y-2">
                    {#each detail.tangga as tg (tg.jenis)}
                        <div class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <span class="flex items-center gap-2">
                                <Icon name={tg.lunas ? 'check' : 'history'} size={14} class={tg.lunas ? 'text-emerald-500' : 'text-slate-400'} />
                                {t(tg.jenis)}
                            </span>
                            <span class="text-slate-600">{rupiah(tg.terisi)} / <strong class="text-slate-900">{rupiah(tg.jumlah)}</strong></span>
                        </div>
                    {/each}
                </div>
                <div class="mt-2 flex justify-between px-3 text-sm font-semibold">
                    <span>{t('Sisa')}</span>
                    <span class={detail.sisa > 0 ? 'text-amber-600' : 'text-emerald-600'}>{rupiah(detail.sisa)}</span>
                </div>
            </div>

            <div>
                <p class="mb-2 text-sm font-semibold text-slate-700">{t('Riwayat Pembayaran')}</p>
                {#if detail.riwayat.length === 0}
                    <p class="text-sm text-slate-500">{t('Belum ada pembayaran.')}</p>
                {:else}
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">{t('Tanggal')}</th>
                                    <th class="px-3 py-2">{t('Tahap')}</th>
                                    <th class="px-3 py-2">{t('Metode')}</th>
                                    <th class="px-3 py-2">{t('Catatan')}</th>
                                    <th class="px-3 py-2 text-right">{t('Jumlah')}</th>
                                    <th class="px-3 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                {#each detail.riwayat as p (p.id)}
                                    <tr>
                                        <td class="px-3 py-2 whitespace-nowrap text-slate-600">{p.tanggal}<p class="text-xs text-slate-400">{p.pic}</p></td>
                                        <td class="px-3 py-2">{t(p.jenis)}</td>
                                        <td class="px-3 py-2 text-slate-600">{p.metode ? t(p.metode) : '-'}</td>
                                        <td class="px-3 py-2 text-slate-600">
                                            {p.catatan || '-'}
                                            {#if p.dari_tanda_jadi}<Badge variant="sky">{t('Tanda Jadi')}</Badge>{/if}
                                        </td>
                                        <td class="px-3 py-2 text-right font-semibold whitespace-nowrap">{rupiah(p.jumlah)}</td>
                                        <td class="px-3 py-2 text-right">
                                            {#if can($page, MENU, 'delete') && !p.dari_tanda_jadi}
                                                <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = p)}>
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
            </div>
        </div>
    {/if}

    {#snippet footer()}
        {#if detail && can($page, MENU, 'create') && !detail.lunas}
            <AppButton icon="plus" onclick={() => { const s = detail; detailId = null; bukaCatat(s); }}>{t('Catat Pembayaran')}</AppButton>
        {:else}
            <AppButton variant="secondary" onclick={() => (detailId = null)}>{t('Tutup')}</AppButton>
        {/if}
    {/snippet}
</Modal>

<Modal show={Boolean(catat)} title={t('Catat Pembayaran')} subtitle={catat ? `${catat.nama_calon} · ${t('Sisa')} ${rupiah(catat.sisa)}` : ''} maxWidth="lg" onclose={() => (catat = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Jumlah Bayar (Rp)" error={errors.jumlah} hint="Otomatis dibagi ke tahap tagihan yang belum lunas, berurutan." required>
            <TextInput type="number" value={form.jumlah} oninput={(v) => (form.jumlah = v)} invalid={Boolean(errors.jumlah)} />
        </InputGroup>
        <InputGroup label="Metode" error={errors.metode} required>
            <SelectInput value={form.metode} options={(opsi.metode ?? []).map((m) => ({ value: m, label: m }))} onchange={(v) => (form.metode = v)} />
        </InputGroup>
        <InputGroup label="Catatan" error={errors.catatan}>
            <TextInput value={form.catatan} oninput={(v) => (form.catatan = v)} placeholder="Contoh: TRF/BCA/0091" />
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (catat = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus baris pembayaran?"
    message={hapus ? `${t(hapus.jenis)} ${rupiah(hapus.jumlah)} (${hapus.tanggal})` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusBaris}
    onclose={() => (hapus = null)}
/>
