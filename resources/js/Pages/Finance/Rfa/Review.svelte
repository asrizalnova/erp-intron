<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import RfaDetail from '../../../Components/Finance/RfaDetail.svelte';
    import RfaKeputusanModal from '../../../Components/Forms/RfaKeputusanModal.svelte';
    import RfaKoreksiModal from '../../../Components/Forms/RfaKoreksiModal.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { pengajuan, filters = {}, menunggu = {}, opsi = {} } = $props();

    const MENU = 'rfa-finance'; // harus sama dengan slug menu & middleware route
    const URL = '/rfa/review/';

    let detail = $state(null);
    let target = $state(null);
    let aksi = $state(null);
    let koreksi = $state(null);

    // Definisi tiap keputusan ditaruh di satu tempat supaya tombol, judul,
    // dan aturan catatannya tidak pernah saling bertentangan.
    const AKSI = {
        acc: {
            url: URL,
            jalur: 'acc',
            judul: 'ACC Pengajuan',
            tombol: 'ACC, Lanjut ke Direktur',
            wajib: false,
            maks: 100,
            hint: 'Opsional, maksimal 100 karakter.',
            placeholder: 'Contoh: sudah sesuai anggaran divisi',
        },
        tolak: {
            url: URL,
            jalur: 'tolak',
            judul: 'Tolak Pengajuan',
            tombol: 'Tolak',
            variant: 'danger',
            wajib: true,
            maks: 100,
            hint: 'Maksimal 100 karakter.',
            placeholder: 'Contoh: melebihi pagu divisi bulan ini',
            peringatan: 'Penolakan di tahap ini final. Pemohon harus mengajukan RFA baru kalau masih diperlukan.',
        },
        cairkan: {
            url: URL,
            jalur: 'cairkan',
            judul: 'Tandai Dana Dicairkan',
            tombol: 'Tandai Sudah Cair',
            wajib: false,
            maks: 100,
            hint: 'Opsional, biasanya diisi nomor referensi transfer.',
            placeholder: 'Contoh: TRF/BCA/20261123/0091',
            peringatan: 'Tandai ini hanya setelah uangnya benar-benar ditransfer. Setelah ditandai, pemohon bisa mulai mengajukan LPJ.',
        },
    };

    const buka = (item, nama) => {
        target = item;
        aksi = AKSI[nama];
    };

    // Tanggal persis dan bulan/tahun saling meniadakan: memilih satu
    // mengosongkan yang lain supaya hasilnya tidak tiba-tiba kosong.
    const ubahFilter = (kunci, nilai) => {
        const ubah = { [kunci]: nilai };
        if (kunci === 'tanggal' && nilai) Object.assign(ubah, { bulan: '', tahun: '' });
        if ((kunci === 'bulan' || kunci === 'tahun') && nilai) ubah.tanggal = '';

        router.get(
            '/rfa/review',
            { ...filters, ...ubah },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // PDF langsung terunduh (server mengirim sebagai lampiran), memakai filter yang sedang aktif.
    const ekspor = (jalur) => {
        const params = new URLSearchParams(Object.entries(filters).filter(([, v]) => String(v ?? '').trim() !== ''));
        const a = document.createElement('a');
        a.href = `/rfa/review/${jalur}?${params}`;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    const unduhPdf = (r) => {
        const a = document.createElement('a');
        a.href = `/rfa/review/${r.id}/pdf`;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
    const penjelasan = (status) => opsi.penjelasan_status?.[status] ?? '';
</script>

<svelte:head>
    <title>{t('RFA Review Finance')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('RFA Review Finance')}
    description="Periksa pengajuan dana seluruh divisi, lalu tandai pencairannya setelah Direktur menyetujui."
>
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton icon="fileCheck" variant="secondary" onclick={() => ekspor('ekspor-excel')}>{t('Ekspor Excel')}</AppButton>
            <AppButton icon="filePdf" variant="secondary" onclick={() => ekspor('ekspor')}>{t('Ekspor PDF')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="mb-5 grid gap-3 sm:grid-cols-2">
    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Menunggu Finance')}
    >
        <div>
            <p class="text-xs text-slate-500">{t('Menunggu diperiksa')}</p>
            <p class="text-2xl font-semibold text-slate-900">{menunggu.periksa ?? 0}</p>
        </div>
        <Icon name="history" size={20} class="text-amber-500" />
    </button>

    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Disetujui')}
    >
        <div>
            <p class="text-xs text-slate-500">{t('Disetujui, belum dicairkan')}</p>
            <p class="text-2xl font-semibold text-slate-900">{menunggu.cairkan ?? 0}</p>
        </div>
        <Icon name="wallet" size={20} class="text-emerald-500" />
    </button>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari proyek, nomor RFA, pemohon..."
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
        value={filters.divisi ?? ''}
        options={(opsi.divisi ?? []).map((d) => ({ value: d, label: d }))}
        placeholder="Semua divisi"
        onchange={(value) => ubahFilter('divisi', value)}
    />

    <TextInput
        type="date"
        value={filters.tanggal ?? ''}
        oninput={(value) => ubahFilter('tanggal', value)}
    />

    <SelectInput
        value={filters.bulan ?? ''}
        options={(opsi.bulan ?? []).map((b, i) => ({ value: String(i + 1), label: b }))}
        placeholder="Semua bulan"
        onchange={(value) => ubahFilter('bulan', value)}
    />

    <SelectInput
        value={filters.tahun ?? ''}
        options={(opsi.tahun ?? []).map((y) => ({ value: String(y), label: String(y) }))}
        placeholder="Semua tahun"
        onchange={(value) => ubahFilter('tahun', value)}
    />

    {#if filters.tanggal || filters.bulan || filters.tahun}
        <AppButton
            variant="ghost"
            icon="close"
            onclick={() => router.get('/rfa/review', { ...filters, tanggal: '', bulan: '', tahun: '' }, { preserveState: true, preserveScroll: true, replace: true })}
        >
            {t('Hapus filter tanggal')}
        </AppButton>
    {/if}
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Proyek')}</th>
                    <th class="px-4 py-3">{t('Pemohon')}</th>
                    <th class="px-4 py-3">{t('Kategori')}</th>
                    <th class="px-4 py-3">{t('Diajukan')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Total')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each pengajuan.data as r (r.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{r.nama_proyek}</p>
                            <p class="text-xs text-slate-500">{r.form_no}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-slate-700">{r.nama_pemohon}</p>
                            <p class="text-xs text-slate-500">{r.divisi || t('tanpa divisi')}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{r.kategori_biaya}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{r.diajukan}</td>
                        <td class="px-4 py-3"><Badge variant={warnaStatus(r.status)} dot>{t(r.status)}</Badge></td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900">{rupiah(r.total)}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Lihat detail')} onclick={() => (detail = r)}>
                                    <Icon name="eye" size={16} />
                                </button>
                                {#if can($page, MENU, 'export')}
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Unduh PDF')} onclick={() => unduhPdf(r)}>
                                        <Icon name="filePdf" size={16} />
                                    </button>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

{#if pengajuan.data.length === 0}
    <EmptyState
        icon="wallet"
        title="Tidak ada pengajuan"
        description="Belum ada pengajuan RFA yang cocok dengan filter ini."
    />
{/if}

<Pagination paginator={pengajuan} />

<p class="mt-4 text-xs text-slate-500">
    {t('Menolak wajib disertai alasan, dan penolakan di tahap Finance bersifat final. Menandai dana cair hanya bisa setelah Direktur menyetujui, dan sengaja dipisah dari persetujuan karena approve dan transfer sering beda hari. Nomor RFA serta kategori biaya bisa dikoreksi kapan saja, termasuk setelah dana cair, karena keduanya dipakai pelaporan dan bukan bagian dari keputusan.')}
</p>

<Modal
    show={Boolean(detail)}
    title={detail?.nama_proyek ?? ''}
    subtitle={detail ? `${detail.form_no} · ${detail.nama_pemohon}` : ''}
    maxWidth="3xl"
    onclose={() => (detail = null)}
>
    {#if detail}
        <RfaDetail pengajuan={detail} penjelasan={penjelasan(detail.status)} />
    {/if}

    {#snippet footer()}
        {#if detail}
            {@const r = detail}
            {#if can($page, MENU, 'update')}
                <AppButton variant="secondary" icon="pencil" onclick={() => { koreksi = r; detail = null; }}>
                    {t('Koreksi Nomor / Kategori')}
                </AppButton>
            {/if}
            {#if can($page, MENU, 'approve') && r.status === 'Menunggu Finance'}
                <AppButton variant="danger" icon="close" onclick={() => { buka(r, 'tolak'); detail = null; }}>{t('Tolak')}</AppButton>
                <AppButton icon="check" onclick={() => { buka(r, 'acc'); detail = null; }}>{t('ACC')}</AppButton>
            {/if}
            {#if can($page, MENU, 'approve') && r.status === 'Disetujui'}
                <AppButton icon="wallet" onclick={() => { buka(r, 'cairkan'); detail = null; }}>{t('Tandai Dana Cair')}</AppButton>
            {/if}
        {/if}
    {/snippet}
</Modal>

<RfaKeputusanModal
    show={Boolean(target && aksi)}
    item={target}
    {aksi}
    onclose={() => { target = null; aksi = null; }}
/>

<RfaKoreksiModal
    show={Boolean(koreksi)}
    item={koreksi}
    {opsi}
    onclose={() => (koreksi = null)}
/>