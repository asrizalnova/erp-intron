<script>
    import { inertia, page, router } from '@inertiajs/svelte';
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
    import DonutChart from '../../../Components/Charts/DonutChart.svelte';
    import BarList from '../../../Components/Charts/BarList.svelte';
    import TrendChart from '../../../Components/Charts/TrendChart.svelte';
    import { SERIES } from '../../../Components/Charts/palette.js';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar, filters = {}, ringkasan = {}, tren = [], per_kategori = [], per_sumber = [], opsi = {} } = $props();

    const MENU = 'finance-arus-kas';

    const ringkas = (v) => {
        const n = Number(v) || 0;
        if (Math.abs(n) >= 1e9) return `${(n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
        if (Math.abs(n) >= 1e6) return `${(n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
        if (Math.abs(n) >= 1e3) return `${Math.round(n / 1e3)} rb`;
        return String(Math.round(n));
    };

    const ubahFilter = (kunci, nilai) => {
        const ubah = { [kunci]: nilai };
        // Periode cepat menggantikan tanggal manual.
        if (kunci === 'periode' && nilai !== 'kustom') Object.assign(ubah, { dari: '', sampai: '' });
        router.get('/finance/arus-kas', { ...filters, ...ubah }, { preserveState: true, preserveScroll: true, replace: true });
    };

    // Ekspor langsung terunduh, mengikuti filter yang aktif.
    const ekspor = (jalur) => {
        const params = new URLSearchParams(Object.entries(filters).filter(([, v]) => String(v ?? '').trim() !== ''));
        const a = document.createElement('a');
        a.href = `/finance/arus-kas/${jalur}?${params}`;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };
    const adaFilter = $derived(Object.values(filters).some((v) => String(v ?? '') !== ''));

    // Form kas manual
    let edit = $state(null); // null = tertutup, {} = baru, baris = ubah
    let form = $state({});
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const kosong = (tipe = 'Keluar') => ({
        tanggal: opsi.hari_ini, tipe, kategori: '', keterangan: '', jumlah: '', metode: opsi.metode?.[0] ?? '', pihak_terkait: '', nomor_invoice: '',
    });

    const buka = (baris = null, tipe = 'Keluar') => {
        edit = baris ?? {};
        form = baris
            ? { tanggal: baris.tanggal_input, tipe: baris.tipe, kategori: baris.kategori, keterangan: baris.keterangan, jumlah: String(Math.round(baris.jumlah)), metode: baris.metode ?? '', pihak_terkait: baris.pihak ?? '', nomor_invoice: baris.nomor_invoice ?? '' }
            : kosong(tipe);
        errors = {};
    };

    // Kategori "Keduanya" muncul di Masuk maupun Keluar.
    const kategoriForm = $derived((opsi.kategori_manual ?? []).filter((k) => k.berlaku === form.tipe || k.berlaku === 'Keduanya'));

    const pilihTipe = (tipe) => {
        form.tipe = tipe;
        if (!kategoriForm.some((k) => k.nama === form.kategori)) form.kategori = '';
    };

    const simpan = (e) => {
        e?.preventDefault();
        const o = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (edit = null),
        };
        if (edit?.manual_id) router.put(`/finance/arus-kas/${edit.manual_id}`, form, o);
        else router.post('/finance/arus-kas', form, o);
    };

    const hapusBaris = () => router.delete(`/finance/arus-kas/${hapus.manual_id}`, { preserveScroll: true, onFinish: () => (hapus = null) });

    const warnaSumber = { pembayaran: 'green', 'dana-talang': 'amber', rfa: 'red', lpj: 'sky', manual: 'slate' };
</script>

<svelte:head>
    <title>{t('Arus Kas')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Arus Kas" description="Semua uang masuk & keluar dalam satu halaman: otomatis dari modul lain ditambah transaksi kas manual.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton icon="fileCheck" variant="secondary" onclick={() => ekspor('ekspor-excel')}>{t('Ekspor Excel')}</AppButton>
            <AppButton icon="filePdf" variant="secondary" onclick={() => ekspor('ekspor-pdf')}>{t('Ekspor PDF')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Catat Transaksi Kas')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<!-- KPI -->
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Saldo saat ini')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums {ringkasan.saldo < 0 ? 'text-rose-600' : 'text-slate-900'}">{rupiah(ringkasan.saldo)}</p>
        <p class="mt-1 text-xs text-slate-500">{t('dari seluruh transaksi')}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Uang masuk')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-emerald-600 tabular-nums">{rupiah(ringkasan.masuk)}</p>
        <p class="mt-1 text-xs text-slate-500">{adaFilter ? t('sesuai filter') : t('semua waktu')}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Uang keluar')}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-rose-600 tabular-nums">{rupiah(ringkasan.keluar)}</p>
        <p class="mt-1 text-xs text-slate-500">{adaFilter ? t('sesuai filter') : t('semua waktu')}</p>
    </div>
    <div class="card p-4">
        {#if ringkasan.ada_periode}
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Saldo periode')}</p>
            <p class="text-xs text-slate-400">{ringkasan.label_periode}</p>
            <p class="mt-1 text-sm text-slate-600">{t('Awal')} <span class="font-semibold text-slate-900">{rupiah(ringkasan.saldo_awal)}</span></p>
            <p class="text-sm text-slate-600">{t('Akhir')} <span class="font-semibold text-slate-900">{rupiah(ringkasan.saldo_akhir)}</span></p>
        {:else}
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{t('Selisih')}</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums {ringkasan.selisih < 0 ? 'text-rose-600' : 'text-emerald-600'}">{rupiah(ringkasan.selisih)}</p>
            <p class="mt-1 text-xs text-slate-500">{t('masuk dikurangi keluar')}</p>
        {/if}
    </div>
</div>

<!-- Tren -->
<div class="card mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <h2 class="text-sm font-semibold text-slate-900">{t('Masuk vs Keluar (12 bulan terakhir)')}</h2>
        <div class="flex items-center gap-4 text-xs text-slate-600">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{SERIES[2]}"></span>{t('Uang masuk')}</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:{SERIES[7]}"></span>{t('Uang keluar')}</span>
        </div>
    </div>
    <div class="px-3 py-3 sm:px-5">
        <TrendChart items={tren} barKey="masuk" lineKey="keluar" barLabel="Uang masuk" lineLabel="Uang keluar" barColor={SERIES[2]} lineColor={SERIES[7]} format={rupiah} axisFormat={ringkas} ariaLabel="Tren arus kas" />
    </div>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">{t('Uang Masuk per Sumber')}</h2></div>
        <div class="p-5"><DonutChart items={per_sumber} format={rupiah} centerFormat={ringkas} centerLabel="Masuk" emptyText="Belum ada uang masuk." /></div>
    </div>
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">{t('Uang Keluar per Kategori')}</h2></div>
        <div class="p-5"><BarList items={per_kategori} color={SERIES[7]} format={rupiah} emptyText="Belum ada uang keluar." /></div>
    </div>
</div>

<!-- Filter -->
<div class="card mt-5 mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput value={filters.cari ?? ''} oninput={(v) => ubahFilter('cari', v)} placeholder="Cari keterangan, pihak, kategori..." class="pl-9" />
    </div>
    <SelectInput value={filters.periode ?? ''} options={opsi.periode ?? []} placeholder="Semua periode" onchange={(v) => ubahFilter('periode', v)} />
    {#if filters.periode === 'kustom'}
        <TextInput type="date" value={filters.dari ?? ''} oninput={(v) => ubahFilter('dari', v)} />
        <TextInput type="date" value={filters.sampai ?? ''} oninput={(v) => ubahFilter('sampai', v)} />
    {/if}
    <SelectInput value={filters.tipe ?? ''} options={[{ value: 'Masuk', label: 'Masuk' }, { value: 'Keluar', label: 'Keluar' }]} placeholder="Masuk & keluar" onchange={(v) => ubahFilter('tipe', v)} />
    <SelectInput value={filters.sumber ?? ''} options={opsi.sumber ?? []} placeholder="Semua sumber" onchange={(v) => ubahFilter('sumber', v)} />
    <SelectInput value={filters.kategori ?? ''} options={(opsi.kategori ?? []).map((k) => ({ value: k, label: k }))} placeholder="Semua kategori" onchange={(v) => ubahFilter('kategori', v)} />
    {#if adaFilter}
        <AppButton variant="ghost" icon="close" onclick={() => router.get('/finance/arus-kas', {}, { preserveScroll: true, replace: true })}>{t('Reset filter')}</AppButton>
    {/if}
</div>

<!-- Tabel transaksi -->
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Tanggal')}</th>
                    <th class="px-4 py-3">{t('Keterangan')}</th>
                    <th class="px-4 py-3 text-right">{t('Masuk')}</th>
                    <th class="px-4 py-3 text-right">{t('Keluar')}</th>
                    <th class="px-4 py-3 text-right">{t('Saldo')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each daftar.data as r (r.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{r.tanggal}<p class="text-xs text-slate-400">{r.jam}</p></td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{r.keterangan}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                <Badge variant={warnaSumber[r.sumber] ?? 'slate'}>{t(r.sumber_label)}</Badge>
                                <span>{r.kategori}</span>
                                {#if r.pihak}<span>&middot; {r.pihak}</span>{/if}
                                {#if r.metode}<span>&middot; {t(r.metode)}</span>{/if}
                                {#if r.nomor_invoice}<span>&middot; {r.nomor_invoice}</span>{/if}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-emerald-600">{r.tipe === 'Masuk' ? rupiah(r.jumlah) : ''}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-rose-600">{r.tipe === 'Keluar' ? rupiah(r.jumlah) : ''}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums {r.saldo < 0 ? 'text-rose-600' : 'text-slate-700'}">{rupiah(r.saldo)}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                {#if r.manual_id}
                                    {#if can($page, MENU, 'update')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(r)}>
                                            <Icon name="pencil" size={16} />
                                        </button>
                                    {/if}
                                    {#if can($page, MENU, 'delete')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = r)}>
                                            <Icon name="trash" size={16} />
                                        </button>
                                    {/if}
                                {:else if r.url}
                                    <a href={r.url} use:inertia class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat sumber transaksi')}>
                                        <Icon name="eye" size={16} />
                                    </a>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if daftar.data.length === 0}
        <EmptyState icon="transfer" title="Belum ada transaksi" description="Transaksi muncul otomatis dari pembayaran siswa, dana talang, RFA, dan LPJ, atau catat kas manual." />
    {/if}

    <Pagination paginator={daftar} />
</div>

<p class="mt-4 text-xs text-slate-500">
    {t('Transaksi otomatis tidak bisa diubah di sini; ubah lewat modul asalnya (ikon mata). Catat saldo kas yang sudah ada sebelum sistem dipakai sebagai Kas Masuk dengan kategori "Saldo Awal". Kategori "Keduanya" bisa dipakai untuk Masuk maupun Keluar; arah saldonya mengikuti Tipe yang dipilih.')}
</p>

<Modal show={Boolean(edit)} title={edit?.manual_id ? t('Ubah Transaksi Kas') : t('Catat Transaksi Kas')} maxWidth="lg" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Tipe" error={errors.tipe} required>
            <div class="grid grid-cols-2 gap-2">
                {#each ['Masuk', 'Keluar'] as tp (tp)}
                    <button
                        type="button"
                        class="rounded-xl border px-3 py-2 text-left text-sm transition {form.tipe === tp ? (tp === 'Masuk' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-rose-500 bg-rose-50 text-rose-700') : 'border-slate-200 hover:border-brand-300'}"
                        onclick={() => pilihTipe(tp)}
                    >
                        <span class="block font-medium">{t(tp)}</span>
                        <span class="block text-xs text-slate-500">{tp === 'Masuk' ? t('Saldo bertambah') : t('Saldo berkurang')}</span>
                    </button>
                {/each}
            </div>
        </InputGroup>

        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Tanggal" error={errors.tanggal} required>
                <TextInput type="date" value={form.tanggal} oninput={(v) => (form.tanggal = v)} invalid={Boolean(errors.tanggal)} />
            </InputGroup>
            <InputGroup label="Kategori" error={errors.kategori} required>
                <SelectInput
                    value={form.kategori}
                    options={kategoriForm.map((k) => ({ value: k.nama, label: k.berlaku === 'Keduanya' ? `${k.nama} (${t('Keduanya')})` : k.nama }))}
                    placeholder="Pilih kategori"
                    onchange={(v) => (form.kategori = v)}
                    invalid={Boolean(errors.kategori)}
                />
            </InputGroup>
        </div>

        <InputGroup label="Keterangan" error={errors.keterangan} required>
            <TextInput value={form.keterangan} oninput={(v) => (form.keterangan = v)} placeholder="Contoh: Gaji karyawan November" invalid={Boolean(errors.keterangan)} />
        </InputGroup>

        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Jumlah (Rp)" error={errors.jumlah} hint={form.jumlah ? rupiah(form.jumlah) : null} required>
                <TextInput type="number" value={form.jumlah} oninput={(v) => (form.jumlah = v)} invalid={Boolean(errors.jumlah)} />
            </InputGroup>
            <InputGroup label="Metode" error={errors.metode} required>
                <SelectInput value={form.metode} options={(opsi.metode ?? []).map((m) => ({ value: m, label: m }))} onchange={(v) => (form.metode = v)} />
            </InputGroup>
            <InputGroup label="Pihak Terkait" error={errors.pihak_terkait}>
                <TextInput value={form.pihak_terkait} oninput={(v) => (form.pihak_terkait = v)} placeholder="Contoh: PLN" />
            </InputGroup>
            <InputGroup label="Nomor Invoice" error={errors.nomor_invoice}>
                <TextInput value={form.nomor_invoice} oninput={(v) => (form.nomor_invoice = v)} />
            </InputGroup>
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus transaksi kas?"
    message={hapus ? `${hapus.keterangan} (${rupiah(hapus.jumlah)})` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusBaris}
    onclose={() => (hapus = null)}
/>
