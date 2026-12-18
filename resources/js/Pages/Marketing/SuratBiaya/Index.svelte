<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ScrollableTable from '../../../Components/UI/ScrollableTable.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar, filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'marketing-surat-biaya';

    let konfirmasi = $state(null);

    const ubahFilter = (kunci, nilai) => {
        router.get(
            '/marketing/surat-biaya',
            { ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const tandai = () => {
        router.patch(
            `/marketing/surat-biaya/${konfirmasi.id}/terkirim`,
            {},
            { preserveScroll: true, onFinish: () => (konfirmasi = null) },
        );
    };
</script>

<svelte:head>
    <title>Surat Biaya - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Surat Biaya"
    description="Unduh surat biaya yang sudah diterbitkan Finance, sampaikan ke siswa, lalu tandai terkirim."
/>

<div class="mb-5 grid gap-3 sm:grid-cols-2">
    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Terbit')}
    >
        <div>
            <p class="text-xs text-slate-500">Perlu disampaikan</p>
            <p class="text-2xl font-semibold {(ringkasan.perlu_dikirim ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900'}">
                {ringkasan.perlu_dikirim ?? 0}
            </p>
        </div>
        <Icon name="share" size={20} class="text-amber-500" />
    </button>

    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Terkirim')}
    >
        <div>
            <p class="text-xs text-slate-500">Sudah disampaikan</p>
            <p class="text-2xl font-semibold text-slate-900">{ringkasan.terkirim ?? 0}</p>
        </div>
        <Icon name="fileCheck" size={20} class="text-emerald-500" />
    </button>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari batch atau nomor surat..."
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
        value={filters.batch ?? ''}
        options={(opsi.batch ?? []).map((b) => ({ value: b, label: b }))}
        placeholder="Semua batch"
        onchange={(value) => ubahFilter('batch', value)}
    />
</div>

<div class="card overflow-hidden">
    <ScrollableTable>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Psikotes & Siswa')}</th>
                    <th class="px-4 py-3">Nomor Surat</th>
                    <th class="px-4 py-3">Total Biaya</th>
                    <th class="px-4 py-3">Batas Bayar</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each daftar.data as s (s.id)}
                    <tr class="align-top transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{s.penerima}</p>
                            {#if s.nomor_pengumuman}
                                <p class="font-mono text-[11px] text-slate-400">{t('Pengumuman')} {s.nomor_pengumuman}</p>
                            {/if}
                            {#if s.peserta?.length}
                                <p class="mt-0.5 max-w-sm text-xs text-slate-500" title={s.peserta.join(', ')}>
                                    <span class="font-medium text-slate-600">{t(':jumlah siswa lulus', { jumlah: s.peserta.length })}:</span>
                                    {s.peserta.slice(0, 4).join(', ')}{s.peserta.length > 4 ? ', …' : ''}
                                </p>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <p class="font-mono text-xs text-slate-700">{s.nomor_surat}</p>
                            <p class="text-xs text-slate-400">{s.tanggal_surat ?? ''}</p>
                        </td>

                        <td class="px-4 py-3 font-semibold text-slate-900">{rupiah(s.total_biaya)}</td>

                        <td class="px-4 py-3 text-xs text-slate-600">{s.batas_bayar ?? '-'}</td>

                        <td class="px-4 py-3">
                            <Badge variant={s.warna} dot>{s.status}</Badge>

                            {#if s.terkirim_nama}
                                <p class="mt-1 text-xs text-slate-400">
                                    oleh {s.terkirim_nama}
                                    {#if s.tanggal_terkirim}<br />{s.tanggal_terkirim}{/if}
                                </p>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <a
                                    href={`/finance/surat-biaya/${s.id}/cetak`}
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-brand-600 transition hover:bg-brand-50"
                                >
                                    <Icon name="filePdf" size={14} />
                                    Buka Surat
                                </a>

                                {#if s.boleh_ditandai_terkirim && can($page, MENU, 'update')}
                                    <AppButton icon="check" onclick={() => (konfirmasi = s)}>
                                        Tandai Terkirim
                                    </AppButton>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </ScrollableTable>

    {#if daftar.data.length === 0}
        <EmptyState
            icon="invoice"
            title="Belum ada surat"
            description="Finance belum menerbitkan surat biaya yang cocok dengan filter ini. Draft Finance tidak muncul di sini."
        />
    {/if}

    <Pagination paginator={daftar} />
</div>

<p class="mt-4 text-xs text-slate-500">
    Hanya surat yang sudah bernomor muncul di sini, karena surat tanpa nomor belum sah disampaikan. Tanda
    terkirim tidak bisa dibatalkan: surat yang sudah sampai ke siswa tidak bisa ditarik kembali, jadi
    tandai setelah benar-benar disampaikan.
</p>

<ConfirmDialog
    show={Boolean(konfirmasi)}
    title="Tandai sudah disampaikan?"
    message={konfirmasi
        ? `Surat ${konfirmasi.nomor_surat} untuk ${konfirmasi.penerima} akan ditandai sudah disampaikan. Tanda ini tidak bisa dibatalkan.`
        : ''}
    confirmLabel="Tandai Terkirim"
    onconfirm={tandai}
    onclose={() => (konfirmasi = null)}
/>