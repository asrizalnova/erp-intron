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
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { tab = 'stok', filter = {}, barang = null, pengajuan = null, riwayat = null, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'ga-inventaris';
    const URL = '/ga/inventaris';
    const TAB = [
        { kunci: 'stok', label: 'Stok Barang', icon: 'box' },
        { kunci: 'pengajuan', label: 'Pengajuan Pembelian', icon: 'clipboard' },
        { kunci: 'riwayat', label: 'Riwayat Stok', icon: 'history' },
    ];

    // Query tanpa nilai kosong.
    const query = (ubah = {}) => Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const ubahFilter = (ubah) => router.get(URL, query(ubah), { preserveState: true, preserveScroll: true, replace: true });
    // Ganti tab: filter khusus tab lain dikosongkan.
    const gantiTab = (k) => router.get(URL, query({ tab: k, kategori: '', stok: '', status: '', jenis: '', dari: '', hingga: '', page: '' }), { preserveScroll: true });

    const kirim = (selesai) => ({
        preserveScroll: true,
        onStart: () => (processing = true),
        onFinish: () => (processing = false),
        onError: (r) => (errors = r),
        onSuccess: () => selesai?.(),
    });

    let processing = $state(false);
    let errors = $state({});

    // ----- Barang -----
    let formBarang = $state(null);
    const bukaBarang = (b = null) => {
        errors = {};
        formBarang = b
            ? { id: b.id, nama_barang: b.nama_barang, kode_barang: b.kode_barang ?? '', kategori: b.kategori ?? '', satuan: b.satuan, stok_minimum: b.stok_minimum, lokasi: b.lokasi ?? '' }
            : { nama_barang: '', kode_barang: '', kategori: '', satuan: (opsi.satuan ?? []).some((o) => o.value === 'pcs') ? 'pcs' : '', stok_minimum: 0, lokasi: '', stok_awal: 0 };
    };
    const simpanBarang = (e) => {
        e?.preventDefault();
        const { id, ...isi } = formBarang;
        if (id) router.put(`${URL}/barang/${id}`, isi, kirim(() => (formBarang = null)));
        else router.post(`${URL}/barang`, isi, kirim(() => (formBarang = null)));
    };
    // Pilihan dropdown dari GA › Master Data; nilai lama tetap ada walau pilihannya sudah nonaktif.
    const pilihan = (jenis, nilai) => {
        const daftar = opsi[jenis] ?? [];
        return nilai && !daftar.some((o) => o.value === nilai) ? [...daftar, { value: nilai, label: nilai }] : daftar;
    };
    const bolehMaster = $derived(can($page, 'ga-masterdata', 'create'));

    const statusBarang = (b) => router.patch(`${URL}/barang/${b.id}/status`, {}, { preserveScroll: true });

    // ----- Barang masuk / keluar -----
    let formMutasi = $state(null);
    const bukaMutasi = (b, jenis) => {
        errors = {};
        formMutasi = { barang: b, barang_id: b.id, jenis, jumlah: '', tanggal: opsi.hari_ini, keterangan: '' };
    };
    const simpanMutasi = (e) => {
        e?.preventDefault();
        const { barang: _, ...isi } = formMutasi;
        router.post(`${URL}/mutasi`, isi, kirim(() => (formMutasi = null)));
    };

    // ----- Pengajuan -----
    let formPengajuan = $state(null);
    const bukaPengajuan = (p = null, barangAwal = null) => {
        errors = {};
        formPengajuan = p
            ? { id: p.id, barang_id: p.barang_id ? String(p.barang_id) : '', nama_barang: p.baru ? p.nama_barang : '', satuan: p.baru ? p.satuan ?? '' : '', jumlah: p.jumlah, estimasi_harga: p.estimasi_harga ?? '', peminta: p.peminta ?? '', keterangan: p.keterangan ?? '' }
            : { barang_id: barangAwal ? String(barangAwal.id) : '', nama_barang: '', satuan: '', jumlah: '', estimasi_harga: '', peminta: '', keterangan: '' };
    };
    const barangDipilih = $derived((opsi.barang ?? []).find((b) => b.value === formPengajuan?.barang_id));
    const simpanPengajuan = (e) => {
        e?.preventDefault();
        const { id, ...isi } = formPengajuan;
        if (id) router.put(`${URL}/pengajuan/${id}`, isi, kirim(() => (formPengajuan = null)));
        else router.post(`${URL}/pengajuan`, isi, kirim(() => (formPengajuan = null)));
    };

    // Setujui / tolak.
    let putusan = $state(null);
    const putuskan = (e) => {
        e?.preventDefault();
        router.patch(`${URL}/pengajuan/${putusan.p.id}/putuskan`, { keputusan: putusan.keputusan, catatan: putusan.catatan }, kirim(() => (putusan = null)));
    };

    // Tandai dibeli / diterima.
    let lanjut = $state(null);
    const lanjutkan = (e) => {
        e?.preventDefault();
        router.patch(`${URL}/pengajuan/${lanjut.p.id}/lanjutkan`, { tanggal: lanjut.tanggal }, kirim(() => (lanjut = null)));
    };

    // Hapus (barang / pengajuan).
    let hapus = $state(null);
    const hapusData = () => router.delete(hapus.url, { preserveScroll: true, onFinish: () => (hapus = null) });

    const bolehUbah = $derived(can($page, MENU, 'update'));
    const adaFilter = $derived(['cari', 'kategori', 'stok', 'status', 'jenis', 'dari', 'hingga'].some((k) => filter[k]));
</script>

<svelte:head>
    <title>{t('Inventaris & Pengadaan')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Inventaris & Pengadaan" description="Stok barang kantor, pengajuan pembelian, dan riwayat keluar-masuk barang.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => (window.location.href = `${URL}/ekspor`)}>{t('Download Excel')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            {#if tab === 'pengajuan'}
                <AppButton icon="plus" onclick={() => bukaPengajuan()}>{t('Ajukan Pembelian')}</AppButton>
            {:else}
                <AppButton icon="plus" onclick={() => bukaBarang()}>{t('Tambah Barang')}</AppButton>
            {/if}
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Barang aktif')}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.barang ?? 0}</p></div>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-amber-200" onclick={() => router.get(URL, { tab: 'stok', stok: 'menipis' })}>
        <p class="text-xs text-slate-500">{t('Stok menipis')}</p><p class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{ringkasan.menipis ?? 0}</p>
    </button>
    <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-amber-200" onclick={() => router.get(URL, { tab: 'pengajuan', status: 'Diajukan' })}>
        <p class="text-xs text-slate-500">{t('Menunggu persetujuan')}</p><p class="mt-1 text-2xl font-semibold text-amber-600 tabular-nums">{ringkasan.menunggu ?? 0}</p>
    </button>
    <div class="card p-4"><p class="text-xs text-slate-500">{t('Sedang diproses')}</p><p class="mt-1 text-2xl font-semibold text-sky-600 tabular-nums">{ringkasan.proses ?? 0}</p><p class="text-xs text-slate-400">{t('Disetujui / dibeli')}</p></div>
</div>

<!-- Tab -->
<div class="mt-5 flex gap-1 overflow-x-auto border-b border-slate-200">
    {#each TAB as tb (tb.kunci)}
        <button
            type="button"
            class="-mb-px flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap transition {tab === tb.kunci ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-700'}"
            onclick={() => gantiTab(tb.kunci)}
        >
            <Icon name={tb.icon} size={16} />{t(tb.label)}
        </button>
    {/each}
</div>

<div class="card mt-4">
    <!-- Filter per tab -->
    <div class="grid items-start gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative sm:col-span-2">
            <Icon name="search" size={16} class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-slate-400" />
            <TextInput value={filter.cari ?? ''} oninput={(v) => ubahFilter({ cari: v, page: '' })} placeholder={tab === 'stok' ? 'Cari nama, kode, lokasi...' : tab === 'pengajuan' ? 'Cari barang, peminta...' : 'Cari barang, keterangan...'} class="pl-9" />
        </div>
        {#if tab === 'stok'}
            <SelectInput value={filter.kategori ?? ''} options={opsi.kategori ?? []} placeholder="Semua kategori" onchange={(v) => ubahFilter({ kategori: v, page: '' })} />
            <SelectInput value={filter.stok ?? ''} options={[{ value: 'menipis', label: 'Stok menipis' }]} placeholder="Semua stok" onchange={(v) => ubahFilter({ stok: v, page: '' })} />
        {:else}
            {#if tab === 'pengajuan'}
                <SelectInput value={filter.status ?? ''} options={opsi.status_pengajuan ?? []} placeholder="Semua status" onchange={(v) => ubahFilter({ status: v, page: '' })} />
            {:else}
                <SelectInput value={filter.jenis ?? ''} options={[{ value: 'Masuk', label: 'Masuk' }, { value: 'Keluar', label: 'Keluar' }]} placeholder="Masuk & keluar" onchange={(v) => ubahFilter({ jenis: v, page: '' })} />
            {/if}
            <div class="grid grid-cols-2 gap-2">
                <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari" oninput={(v) => ubahFilter({ dari: v, page: '' })} />
                <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga" oninput={(v) => ubahFilter({ hingga: v, page: '' })} />
            </div>
        {/if}
    </div>

    <!-- ===== Stok barang ===== -->
    {#if tab === 'stok' && barang}
        {#if barang.data.length}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">{t('Barang')}</th>
                            <th class="px-3 py-3">{t('Kategori')}</th>
                            <th class="px-3 py-3">{t('Lokasi')}</th>
                            <th class="px-3 py-3 text-right">{t('Stok')}</th>
                            <th class="px-3 py-3 text-right">{t('Minimum')}</th>
                            <th class="px-3 py-3">{t('Status')}</th>
                            <th class="px-3 py-3 text-right">{t('Aksi')}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        {#each barang.data as b (b.id)}
                            <tr class="hover:bg-slate-50/60 {b.aktif ? '' : 'opacity-60'}">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{b.nama_barang}</p>
                                    {#if b.kode_barang}<p class="font-mono text-xs text-slate-400">{b.kode_barang}</p>{/if}
                                </td>
                                <td class="px-3 py-3 text-slate-600">{b.kategori ?? '-'}</td>
                                <td class="px-3 py-3 text-slate-600">{b.lokasi ?? '-'}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <span class="font-semibold tabular-nums {b.menipis ? 'text-amber-600' : 'text-slate-900'}">{b.stok_saat_ini}</span>
                                    <span class="text-xs text-slate-500">{b.satuan}</span>
                                </td>
                                <td class="px-3 py-3 text-right text-slate-500 tabular-nums">{b.stok_minimum || '-'}</td>
                                <td class="px-3 py-3">
                                    {#if !b.aktif}<Badge variant="slate">{t('Nonaktif')}</Badge>
                                    {:else if b.menipis}<Badge variant="amber" dot>{t('Stok menipis')}</Badge>
                                    {:else}<Badge variant="green" dot>{t('Aman')}</Badge>{/if}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                        {#if bolehUbah && b.aktif}
                                            <button type="button" class="rounded-lg px-2 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-50" title={t('Barang masuk')} onclick={() => bukaMutasi(b, 'Masuk')}>+ {t('Masuk')}</button>
                                            <button type="button" class="rounded-lg px-2 py-1 text-xs font-medium text-rose-700 transition hover:bg-rose-50 disabled:opacity-40" title={t('Barang keluar')} disabled={b.stok_saat_ini <= 0} onclick={() => bukaMutasi(b, 'Keluar')}>− {t('Keluar')}</button>
                                        {/if}
                                        {#if can($page, MENU, 'create') && b.aktif && b.menipis}
                                            <button type="button" class="rounded-lg p-1.5 text-amber-500 transition hover:bg-amber-50" title={t('Ajukan pembelian')} onclick={() => bukaPengajuan(null, b)}><Icon name="clipboard" size={16} /></button>
                                        {/if}
                                        {#if bolehUbah}
                                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => bukaBarang(b)}><Icon name="pencil" size={16} /></button>
                                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title={b.aktif ? t('Nonaktifkan') : t('Aktifkan')} onclick={() => statusBarang(b)}><Icon name="power" size={16} /></button>
                                        {/if}
                                        {#if can($page, MENU, 'delete')}
                                            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = { url: `${URL}/barang/${b.id}`, label: b.nama_barang })}><Icon name="trash" size={16} /></button>
                                        {/if}
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {:else}
            <EmptyState icon="box" title={adaFilter ? 'Tidak ada barang yang cocok' : 'Belum ada barang'} description={adaFilter ? 'Ganti atau kosongkan filter di atas.' : 'Tambahkan barang inventaris kantor beserta stok awal dan batas minimumnya.'} />
        {/if}
        <Pagination paginator={barang} />
    {/if}

    <!-- ===== Pengajuan pembelian ===== -->
    {#if tab === 'pengajuan' && pengajuan}
        {#if pengajuan.data.length}
            <ul class="divide-y divide-slate-100">
                {#each pengajuan.data as p (p.id)}
                    <li class="flex flex-wrap items-start gap-4 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-slate-800">{p.nama_barang}</span>
                                <span class="text-sm text-slate-600 tabular-nums">× {p.jumlah} {p.satuan ?? ''}</span>
                                {#if p.baru}<Badge variant="sky">{t('Barang baru')}</Badge>{/if}
                                <Badge variant={opsi.warna?.[p.status] ?? 'slate'} dot>{t(p.status)}</Badge>
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {t('Diajukan :tgl', { tgl: p.diajukan })}{p.peminta ? ` · ${t('untuk :nama', { nama: p.peminta })}` : ''}{p.estimasi_harga !== null ? ` · ${t('estimasi')} ${rupiah(p.estimasi_harga)}` : ''}
                            </p>
                            {#if p.keterangan}<p class="mt-1 text-sm text-slate-600">{p.keterangan}</p>{/if}
                            <!-- Jejak proses -->
                            <p class="mt-1.5 flex flex-wrap gap-x-3 text-xs text-slate-400">
                                {#if p.tanggal_disetujui}<span>{t(p.status === 'Ditolak' ? 'Ditolak :tgl oleh :nama' : 'Disetujui :tgl oleh :nama', { tgl: p.tanggal_disetujui, nama: p.disetujui_oleh ?? '-' })}</span>{/if}
                                {#if p.tanggal_dibeli}<span>{t('Dibeli :tgl', { tgl: p.tanggal_dibeli })}</span>{/if}
                                {#if p.tanggal_diterima}<span>{t('Diterima :tgl', { tgl: p.tanggal_diterima })}</span>{/if}
                            </p>
                            {#if p.catatan_status}<p class="mt-1 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">{p.catatan_status}</p>{/if}
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            {#if p.status === 'Diajukan' && opsi.boleh_setujui}
                                <AppButton variant="secondary" onclick={() => (putusan = { p, keputusan: 'Ditolak', catatan: '' })}>{t('Tolak')}</AppButton>
                                <AppButton icon="check" onclick={() => (putusan = { p, keputusan: 'Disetujui', catatan: '' })}>{t('Setujui')}</AppButton>
                            {/if}
                            {#if p.status === 'Disetujui' && bolehUbah}
                                <AppButton icon="check" onclick={() => (lanjut = { p, tanggal: opsi.hari_ini })}>{t('Tandai Dibeli')}</AppButton>
                            {/if}
                            {#if p.status === 'Dibeli' && bolehUbah}
                                <AppButton icon="box" onclick={() => (lanjut = { p, tanggal: opsi.hari_ini })}>{t('Terima Barang')}</AppButton>
                            {/if}
                            {#if p.status === 'Diajukan' && bolehUbah}
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => bukaPengajuan(p)}><Icon name="pencil" size={16} /></button>
                            {/if}
                            {#if (p.status === 'Diajukan' || p.status === 'Ditolak') && can($page, MENU, 'delete')}
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = { url: `${URL}/pengajuan/${p.id}`, label: p.nama_barang })}><Icon name="trash" size={16} /></button>
                            {/if}
                        </div>
                    </li>
                {/each}
            </ul>
        {:else}
            <EmptyState icon="clipboard" title={adaFilter ? 'Tidak ada pengajuan yang cocok' : 'Belum ada pengajuan'} description={adaFilter ? 'Ganti atau kosongkan filter di atas.' : 'Ajukan pembelian barang; setelah disetujui, tandai dibeli lalu terima barangnya supaya stok bertambah otomatis.'} />
        {/if}
        <Pagination paginator={pengajuan} />
    {/if}

    <!-- ===== Riwayat stok ===== -->
    {#if tab === 'riwayat' && riwayat}
        {#if riwayat.data.length}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">{t('Tanggal')}</th>
                            <th class="px-3 py-3">{t('Barang')}</th>
                            <th class="px-3 py-3 text-right">{t('Jumlah')}</th>
                            <th class="px-3 py-3 text-right">{t('Stok sesudah')}</th>
                            <th class="px-3 py-3">{t('Keterangan')}</th>
                            <th class="px-3 py-3">{t('Dicatat oleh')}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        {#each riwayat.data as m (m.id)}
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{m.tanggal}</td>
                                <td class="px-3 py-3 font-medium text-slate-800">{m.barang ?? '-'}</td>
                                <td class="px-3 py-3 text-right font-semibold whitespace-nowrap tabular-nums {m.jenis === 'Masuk' ? 'text-emerald-600' : 'text-rose-600'}">{m.jenis === 'Masuk' ? '+' : '−'}{m.jumlah} <span class="text-xs font-normal text-slate-500">{m.satuan}</span></td>
                                <td class="px-3 py-3 text-right text-slate-600 tabular-nums">{m.stok_sesudah}</td>
                                <td class="px-3 py-3 text-slate-600">{m.keterangan ?? '-'}</td>
                                <td class="px-3 py-3 text-xs text-slate-500">{m.dicatat_oleh ?? '-'}</td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {:else}
            <EmptyState icon="history" title={adaFilter ? 'Tidak ada riwayat yang cocok' : 'Belum ada riwayat stok'} description={adaFilter ? 'Ganti atau kosongkan filter di atas.' : 'Riwayat muncul saat barang masuk, keluar, atau pengadaan diterima.'} />
        {/if}
        <Pagination paginator={riwayat} />
    {/if}
</div>

<!-- Form barang -->
<Modal show={Boolean(formBarang)} title={formBarang?.id ? t('Ubah Barang') : t('Tambah Barang')} maxWidth="2xl" onclose={() => (formBarang = null)}>
    {#if formBarang}
        <form class="grid gap-4 sm:grid-cols-2" onsubmit={simpanBarang}>
            <div class="sm:col-span-2">
                <InputGroup label="Nama barang" error={errors.nama_barang} required>
                    <TextInput value={formBarang.nama_barang} oninput={(v) => (formBarang.nama_barang = v)} invalid={Boolean(errors.nama_barang)} placeholder="Contoh: Kertas HVS A4" />
                </InputGroup>
            </div>
            <InputGroup label="Kode barang" error={errors.kode_barang} hint="Opsional">
                <TextInput value={formBarang.kode_barang} oninput={(v) => (formBarang.kode_barang = v)} invalid={Boolean(errors.kode_barang)} />
            </InputGroup>
            <InputGroup label="Kategori" error={errors.kategori}>
                <SelectInput value={formBarang.kategori} options={pilihan('kategori', formBarang.kategori)} placeholder="Pilih kategori" onchange={(v) => (formBarang.kategori = v)} invalid={Boolean(errors.kategori)} />
            </InputGroup>
            <InputGroup label="Satuan" error={errors.satuan} required>
                <SelectInput value={formBarang.satuan} options={pilihan('satuan', formBarang.satuan)} placeholder="Pilih satuan" onchange={(v) => (formBarang.satuan = v)} invalid={Boolean(errors.satuan)} />
            </InputGroup>
            <InputGroup label="Lokasi simpan" error={errors.lokasi}>
                <SelectInput value={formBarang.lokasi} options={pilihan('lokasi', formBarang.lokasi)} placeholder="Pilih lokasi" onchange={(v) => (formBarang.lokasi = v)} invalid={Boolean(errors.lokasi)} />
            </InputGroup>
            {#if !formBarang.id}
                <InputGroup label="Stok awal" error={errors.stok_awal} hint="Jumlah yang ada sekarang">
                    <TextInput type="number" value={formBarang.stok_awal} oninput={(v) => (formBarang.stok_awal = v)} invalid={Boolean(errors.stok_awal)} />
                </InputGroup>
            {/if}
            <InputGroup label="Stok minimum" error={errors.stok_minimum} hint="Diberi tanda menipis kalau stok sampai di angka ini (0 = tidak dipantau)">
                <TextInput type="number" value={formBarang.stok_minimum} oninput={(v) => (formBarang.stok_minimum = v)} invalid={Boolean(errors.stok_minimum)} />
            </InputGroup>
            <p class="text-xs text-slate-500 sm:col-span-2">
                {t('Kategori, satuan, atau lokasi belum ada di pilihan? Tambahkan di GA › Master Data.')}
                {#if bolehMaster}<a href="/ga/master/kategori" target="_blank" rel="noopener" class="font-medium text-brand-600 hover:underline">{t('Buka Master Data')}</a>{/if}
            </p>
            {#if formBarang.id}
                <p class="text-xs text-slate-500 sm:col-span-2">{t('Stok tidak diubah di sini. Pakai tombol Masuk / Keluar supaya riwayatnya tercatat.')}</p>
            {/if}
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (formBarang = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpanBarang}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<!-- Barang masuk / keluar -->
<Modal show={Boolean(formMutasi)} title={formMutasi ? t(formMutasi.jenis === 'Masuk' ? 'Barang Masuk' : 'Barang Keluar') : ''} onclose={() => (formMutasi = null)}>
    {#if formMutasi}
        <form class="space-y-4" onsubmit={simpanMutasi}>
            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">
                <span class="font-medium">{formMutasi.barang.nama_barang}</span>
                <span class="text-slate-500">· {t('stok sekarang :n :satuan', { n: formMutasi.barang.stok_saat_ini, satuan: formMutasi.barang.satuan })}</span>
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup label="Jumlah" error={errors.jumlah} required>
                    <TextInput type="number" value={formMutasi.jumlah} oninput={(v) => (formMutasi.jumlah = v)} invalid={Boolean(errors.jumlah)} />
                </InputGroup>
                <InputGroup label="Tanggal" error={errors.tanggal} required>
                    <TextInput type="date" value={formMutasi.tanggal} oninput={(v) => (formMutasi.tanggal = v)} invalid={Boolean(errors.tanggal)} />
                </InputGroup>
            </div>
            <InputGroup label="Keterangan" error={errors.keterangan} hint={formMutasi.jenis === 'Keluar' ? 'Contoh: dipakai kelas Batch 1, diambil Bu Rina' : 'Contoh: beli di toko X, sumbangan'}>
                <TextInput value={formMutasi.keterangan} oninput={(v) => (formMutasi.keterangan = v)} />
            </InputGroup>
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (formMutasi = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpanMutasi}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<!-- Form pengajuan -->
<Modal show={Boolean(formPengajuan)} title={formPengajuan?.id ? t('Ubah Pengajuan') : t('Ajukan Pembelian')} maxWidth="2xl" onclose={() => (formPengajuan = null)}>
    {#if formPengajuan}
        <form class="space-y-4" onsubmit={simpanPengajuan}>
            <InputGroup label="Barang" error={errors.barang_id} hint="Kosongkan kalau barangnya belum ada di daftar, lalu tulis nama barang baru di bawah">
                <SelectInput value={formPengajuan.barang_id} options={opsi.barang ?? []} placeholder="Barang baru (belum ada di daftar)" onchange={(v) => (formPengajuan.barang_id = v)} />
            </InputGroup>
            {#if !formPengajuan.barang_id}
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <InputGroup label="Nama barang baru" error={errors.nama_barang} required>
                            <TextInput value={formPengajuan.nama_barang} oninput={(v) => (formPengajuan.nama_barang = v)} invalid={Boolean(errors.nama_barang)} />
                        </InputGroup>
                    </div>
                    <InputGroup label="Satuan" error={errors.satuan} required>
                        <SelectInput value={formPengajuan.satuan} options={pilihan('satuan', formPengajuan.satuan)} placeholder="Pilih satuan" onchange={(v) => (formPengajuan.satuan = v)} invalid={Boolean(errors.satuan)} />
                    </InputGroup>
                </div>
            {:else if barangDipilih}
                <p class="text-xs text-slate-500">{t('Stok sekarang :n :satuan', { n: barangDipilih.stok, satuan: barangDipilih.satuan })}</p>
            {/if}
            <div class="grid gap-4 sm:grid-cols-3">
                <InputGroup label="Jumlah" error={errors.jumlah} required>
                    <TextInput type="number" value={formPengajuan.jumlah} oninput={(v) => (formPengajuan.jumlah = v)} invalid={Boolean(errors.jumlah)} />
                </InputGroup>
                <InputGroup label="Estimasi harga total" error={errors.estimasi_harga} hint="Opsional, dalam Rupiah">
                    <TextInput type="rupiah" value={formPengajuan.estimasi_harga} oninput={(v) => (formPengajuan.estimasi_harga = v)} invalid={Boolean(errors.estimasi_harga)} />
                </InputGroup>
                <InputGroup label="Untuk / peminta" error={errors.peminta}>
                    <TextInput value={formPengajuan.peminta} oninput={(v) => (formPengajuan.peminta = v)} placeholder="Divisi / nama" />
                </InputGroup>
            </div>
            <InputGroup label="Keperluan" error={errors.keterangan}>
                <textarea rows="3" class="form-input-base" value={formPengajuan.keterangan} oninput={(e) => (formPengajuan.keterangan = e.currentTarget.value)}></textarea>
            </InputGroup>
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (formPengajuan = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpanPengajuan}>{t(formPengajuan?.id ? 'Simpan' : 'Ajukan')}</AppButton>
    {/snippet}
</Modal>

<!-- Setujui / tolak -->
<Modal show={Boolean(putusan)} title={putusan ? t(putusan.keputusan === 'Disetujui' ? 'Setujui Pengajuan' : 'Tolak Pengajuan') : ''} onclose={() => (putusan = null)}>
    {#if putusan}
        <form class="space-y-4" onsubmit={putuskan}>
            <p class="text-sm text-slate-700"><span class="font-medium">{putusan.p.nama_barang}</span> × {putusan.p.jumlah} {putusan.p.satuan ?? ''}{putusan.p.estimasi_harga !== null ? ` · ${rupiah(putusan.p.estimasi_harga)}` : ''}</p>
            <InputGroup label={putusan.keputusan === 'Ditolak' ? 'Alasan penolakan' : 'Catatan'} error={errors.catatan} required={putusan.keputusan === 'Ditolak'}>
                <textarea rows="3" class="form-input-base" value={putusan.catatan} oninput={(e) => (putusan.catatan = e.currentTarget.value)}></textarea>
            </InputGroup>
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (putusan = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" variant={putusan?.keputusan === 'Ditolak' ? 'danger' : 'primary'} disabled={processing} onclick={putuskan}>{t(putusan?.keputusan === 'Ditolak' ? 'Tolak' : 'Setujui')}</AppButton>
    {/snippet}
</Modal>

<!-- Dibeli / diterima -->
<Modal show={Boolean(lanjut)} title={lanjut ? t(lanjut.p.status === 'Disetujui' ? 'Tandai Sudah Dibeli' : 'Terima Barang') : ''} onclose={() => (lanjut = null)}>
    {#if lanjut}
        <form class="space-y-4" onsubmit={lanjutkan}>
            <p class="text-sm text-slate-700"><span class="font-medium">{lanjut.p.nama_barang}</span> × {lanjut.p.jumlah} {lanjut.p.satuan ?? ''}</p>
            <InputGroup label={lanjut.p.status === 'Disetujui' ? 'Tanggal dibeli' : 'Tanggal diterima'} error={errors.tanggal} required>
                <TextInput type="date" value={lanjut.tanggal} oninput={(v) => (lanjut.tanggal = v)} invalid={Boolean(errors.tanggal)} />
            </InputGroup>
            {#if lanjut.p.status === 'Dibeli'}
                <p class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                    {lanjut.p.baru ? t('Barang ini belum ada di daftar, jadi akan ditambahkan otomatis dengan stok :n :satuan.', { n: lanjut.p.jumlah, satuan: lanjut.p.satuan ?? '' }) : t('Stok barang akan bertambah :n :satuan.', { n: lanjut.p.jumlah, satuan: lanjut.p.satuan ?? '' })}
                </p>
            {/if}
        </form>
    {/if}
    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (lanjut = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={lanjutkan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog show={Boolean(hapus)} title="Hapus data ini?" message={hapus?.label ?? ''} confirmLabel="Hapus" variant="danger" onconfirm={hapusData} onclose={() => (hapus = null)} />
