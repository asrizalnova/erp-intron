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
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import { t } from '../../../lib/i18n.js';
    import KaryawanFormModal from '../../../Components/Forms/KaryawanFormModal.svelte';
    import { can } from '../../../lib/permissions.js';

    let { karyawan, filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'data-karyawan';

    let showForm = $state(false);
    let editing = $state(null);
    let deleting = $state(null);
    let processing = $state(false);
    // Detail karyawan dibuka lewat ikon mata di popup; data terbaru dari props.
    let dibuka = $state(null);
    const detail = $derived(karyawan.data.find((x) => x.id === dibuka) ?? null);

    const skema = $derived(opsi.skema ?? []);
    const grup = $derived(opsi.grup ?? []);

    const fieldGrup = (nama) => skema.filter((f) => f.grup === nama);

    const ubahFilter = (kunci, nilai) => {
        router.get(
            '/hr/karyawan',
            { ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const toggleStatus = (k) => {
        router.patch(
            `/hr/karyawan/${k.id}/status`,
            { status: k.aktif ? 'Nonaktif' : 'Aktif' },
            { preserveScroll: true, preserveState: true },
        );
    };

    const destroy = () => {
        processing = true;

        router.delete(`/hr/karyawan/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';

    const keteranganKontrak = (k) => {
        if (k.sisa_hari_kontrak === null) return '';

        return k.sisa_hari_kontrak < 0
            ? `Status berakhir ${Math.abs(k.sisa_hari_kontrak)} hari lalu`
            : `Status berakhir ${k.sisa_hari_kontrak} hari lagi`;
    };
</script>

<svelte:head>
    <title>Data Karyawan - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Data Karyawan"
    description="Biodata dan data kepegawaian seluruh karyawan LPK. Terpisah dari akun login portal."
>
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => { editing = null; showForm = true; }}>
                Tambah Karyawan
            </AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="mb-5 grid gap-3 sm:grid-cols-3">
    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">Total karyawan</p>
        <p class="text-2xl font-semibold text-slate-900">{ringkasan.total ?? 0}</p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">Aktif</p>
        <p class="text-2xl font-semibold text-emerald-600">{ringkasan.aktif ?? 0}</p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">Status berakhir &le; {opsi.ambang_kontrak ?? 30} hari</p>
        <p class="text-2xl font-semibold {(ringkasan.kontrak_segera_habis ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900'}">
            {ringkasan.kontrak_segera_habis ?? 0}
        </p>
    </div>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari nama, ID karyawan, jabatan, NIK..."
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
        value={filters.departemen ?? ''}
        options={(opsi.departemen ?? []).map((d) => ({ value: d, label: d }))}
        placeholder="Semua departemen"
        onchange={(value) => ubahFilter('departemen', value)}
    />
</div>

<div class="space-y-3">
    {#each karyawan.data as k (k.id)}
        <div class="card flex items-start gap-4 px-4 py-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">
                {k.inisial}
            </span>

            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-slate-800">{k.nama_lengkap}</span>
                    <Badge variant={warnaStatus(k.status)} dot>{k.status}</Badge>
                    {#if k.kontrak_perlu_perhatian}
                        <Badge variant="amber">{keteranganKontrak(k)}</Badge>
                    {/if}
                </p>

                <p class="mt-0.5 truncate text-xs text-slate-500">
                    {k.field.nomor_induk}
                    <span class="text-slate-300">&middot;</span> {k.tampil.jabatan}
                    {#if k.field.departemen}
                        <span class="text-slate-300">&middot;</span> {k.tampil.departemen}
                    {/if}
                </p>
            </div>

            <button
                type="button"
                class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                title={t('Lihat detail')}
                aria-label={t('Lihat detail')}
                onclick={() => (dibuka = k.id)}
            >
                <Icon name="eye" size={18} />
            </button>
        </div>
    {/each}
</div>

{#if karyawan.data.length === 0}
    <EmptyState
        icon="idCard"
        title="Karyawan tidak ditemukan"
        description="Belum ada data karyawan yang cocok dengan filter ini."
    />
{/if}

<Pagination paginator={karyawan} />

<p class="mt-4 text-xs text-slate-500">
    Modul ini berdiri sendiri dari menu Pengguna. Di sini data kepegawaian seluruh karyawan LPK,
    termasuk yang tidak punya akun portal; di Pengguna yang diatur adalah siapa boleh membuka menu
    apa. Untuk karyawan yang resign, pakai Nonaktifkan, bukan Hapus: datanya masih dibutuhkan untuk
    arsip, pajak, dan BPJS bertahun-tahun setelah orangnya keluar.
</p>

<KaryawanFormModal
    show={showForm}
    item={editing}
    {opsi}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title="Hapus data karyawan"
    message={`Data ${deleting?.nama_lengkap ?? ''} akan dihapus permanen beserta seluruh riwayat pelatihan, pendidikan, jabatan, dan dokumennya. Untuk karyawan resign, Nonaktifkan lebih tepat.`}
    confirmLabel="Ya, hapus permanen"
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>

<!-- Detail karyawan -->
<Modal show={Boolean(detail)} title={detail?.nama_lengkap ?? ''} maxWidth="4xl" onclose={() => (dibuka = null)}>
    {#if detail}
        {@const k = detail}
        <p class="-mt-2 mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <Badge variant={warnaStatus(k.status)} dot>{k.status}</Badge>
            {k.field.nomor_induk} &middot; {k.tampil.jabatan}
        </p>
        <div class="space-y-4">
            {#each grup as nama (nama)}
                <div>
                    <p class="mb-1.5 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        {nama}
                    </p>

                    <dl class="grid gap-x-4 gap-y-1.5 sm:grid-cols-2 lg:grid-cols-3">
                        {#each fieldGrup(nama) as f (f.key)}
                            <div class="text-sm">
                                <dt class="text-xs text-slate-500">{f.label}</dt>
                                <dd class="text-slate-800">
                                    {k.tampil[f.key]}
                                    {#if f.key === 'tanggal_lahir' && k.usia !== null}
                                        <span class="text-xs text-slate-400">({k.usia} tahun)</span>
                                    {/if}
                                </dd>
                            </div>
                        {/each}
                    </dl>
                </div>
            {/each}

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                {#if can($page, MENU, 'update')}
                    <AppButton
                        variant="secondary"
                        icon="pencil"
                        onclick={() => { editing = k; dibuka = null; showForm = true; }}
                    >
                        Ubah
                    </AppButton>

                    <AppButton variant="secondary" icon="power" onclick={() => toggleStatus(k)}>
                        {k.aktif ? 'Nonaktifkan' : 'Aktifkan'}
                    </AppButton>
                {/if}

                {#if can($page, MENU, 'delete')}
                    <AppButton variant="ghost" icon="trash" onclick={() => { deleting = k; dibuka = null; }}>
                        Hapus
                    </AppButton>
                {/if}

                {#if k.diperbarui}
                    <span class="ml-auto text-xs text-slate-400">
                        Diperbarui {k.diperbarui} oleh {k.diperbarui_oleh || '-'}
                    </span>
                {/if}
            </div>
        </div>
    {/if}

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (dibuka = null)}>{t('Tutup')}</AppButton>
    {/snippet}
</Modal>
