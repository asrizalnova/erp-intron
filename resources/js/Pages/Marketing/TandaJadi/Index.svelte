<script>
    import { page, router } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import ConfirmDialog from '../../../Components/UI/ConfirmDialog.svelte';
    import Modal from '../../../Components/UI/Modal.svelte';
    import { t } from '../../../lib/i18n.js';
    import TandaJadiFormModal from '../../../Components/Forms/TandaJadiFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { rupiah } from '../../../lib/format.js';

    let { baris = [], filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'marketing-tanda-jadi';

    let showForm = $state(false);
    let target = $state(null);
    // Detail siswa dibuka lewat ikon mata di popup; data terbaru dari props.
    let dibuka = $state(null);
    const detail = $derived(baris.find((x) => x.lead_id === dibuka) ?? null);
    let modeUbah = $state(false);
    let deleting = $state(null);
    let processing = $state(false);

    const buka = (b, ubah) => {
        target = b;
        modeUbah = ubah;
        showForm = true;
    };

    const destroy = () => {
        router.delete(`/marketing/tanda-jadi/input/${deleting.record_id}`, {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => {
                processing = false;
                deleting = null;
            },
        });
    };

    const ubahFilter = (kunci, nilai) => {
        router.get(
            '/marketing/tanda-jadi',
            { ...filters, [kunci]: nilai },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const warnaStatus = (status) => opsi.warna_status?.[status] ?? 'slate';
    const penjelasan = (status) => opsi.penjelasan?.[status] ?? '';
</script>

<svelte:head>
    <title>Tanda Jadi - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Tanda Jadi"
    description="Input bukti transfer Tanda Jadi siswa yang sudah lulus psikotes, lalu diverifikasi Finance."
/>

{#if (opsi.setelan_belum_lengkap ?? []).length > 0}
    <p class="card mb-5 border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        Setelan biaya belum lengkap di Finance ({(opsi.setelan_belum_lengkap ?? []).join(', ')}), jadi
        nominal tagihan di halaman ini masih memakai nilai bawaan. Minta Finance mengisinya dulu supaya
        angkanya benar.
    </p>
{/if}

<div class="mb-5 grid gap-3 sm:grid-cols-3">
    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Belum diinput')}
    >
        <div>
            <p class="text-xs text-slate-500">Perlu diinput</p>
            <p class="text-2xl font-semibold {(ringkasan.perlu_input ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900'}">
                {ringkasan.perlu_input ?? 0}
            </p>
        </div>
        <Icon name="history" size={20} class="text-amber-500" />
    </button>

    <button
        type="button"
        class="card flex items-center justify-between px-4 py-3 text-left transition hover:border-brand-300"
        onclick={() => ubahFilter('status', 'Menunggu verifikasi')}
    >
        <div>
            <p class="text-xs text-slate-500">Menunggu Finance</p>
            <p class="text-2xl font-semibold text-slate-900">{ringkasan.menunggu ?? 0}</p>
        </div>
        <Icon name="fileCheck" size={20} class="text-sky-500" />
    </button>

    <div class="card px-4 py-3">
        <p class="text-xs text-slate-500">Nominal Tanda Jadi</p>
        <p class="text-2xl font-semibold text-slate-900">{rupiah(ringkasan.nominal_tanda_jadi ?? 0)}</p>
    </div>
</div>

<div class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput
            value={filters.cari ?? ''}
            oninput={(value) => ubahFilter('cari', value)}
            placeholder="Cari nama siswa atau batch..."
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

<div class="space-y-3">
    {#each baris as b (b.lead_id)}
        <div class="card flex items-start gap-4 px-4 py-3">
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-slate-800">{b.nama_calon}</span>
                    <Badge variant={warnaStatus(b.status_siswa)} dot>{b.status_siswa}</Badge>
                </p>

                <p class="mt-0.5 truncate text-xs text-slate-500">
                    {b.batch || 'tanpa batch'}
                    <span class="text-slate-300">&middot;</span> {b.skema}
                    <span class="text-slate-300">&middot;</span> sisa {rupiah(b.tagihan.sisa)}
                </p>
            </div>

            <button
                type="button"
                class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600"
                title={t('Lihat detail')}
                aria-label={t('Lihat detail')}
                onclick={() => (dibuka = b.lead_id)}
            >
                <Icon name="eye" size={18} />
            </button>
        </div>
    {/each}
</div>

{#if baris.length === 0}
    <EmptyState
        icon="wallet"
        title="Tidak ada siswa"
        description="Belum ada siswa lulus psikotes yang cocok dengan filter ini."
    />
{/if}

<p class="mt-4 text-xs text-slate-500">
    Begitu disimpan, pembayarannya langsung tercatat di Finance dan gerbang Administrasi serta Akademik
    siswa terbuka, tanpa menunggu verifikasi. Itu disengaja supaya siswa yang sudah benar-benar
    membayar tidak tertahan. Kalau Finance menolak, pencatatannya otomatis dibatalkan dan siswa kembali
    terbaca belum membayar. Nominal boleh lebih besar dari Tanda Jadi; kelebihannya otomatis masuk
    tahap berikutnya di tangga tagihan.
</p>

<TandaJadiFormModal
    show={showForm}
    item={target}
    opsi={{ ...opsi, nominal_tanda_jadi: ringkasan.nominal_tanda_jadi }}
    ubah={modeUbah}
    onclose={() => (showForm = false)}
/>

<ConfirmDialog
    show={Boolean(deleting)}
    title={t('Hapus input Tanda Jadi')}
    message={t('Input Tanda Jadi :nama beserta bukti transfernya akan dihapus, dan pencatatan pembayarannya di Finance ikut dibatalkan.', { nama: deleting?.nama_calon ?? '' })}
    confirmLabel={t('Ya, hapus')}
    {processing}
    onconfirm={destroy}
    onclose={() => (deleting = null)}
/>

<!-- Detail siswa -->
<Modal show={Boolean(detail)} title={detail?.nama_calon ?? ''} maxWidth="2xl" onclose={() => (dibuka = null)}>
    {#if detail}
        {@const b = detail}
        <p class="-mt-2 mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <Badge variant={warnaStatus(b.status_siswa)} dot>{b.status_siswa}</Badge>
            {b.batch || 'tanpa batch'} &middot; {b.skema}
        </p>
        <div class="space-y-4">
            <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
                {penjelasan(b.status_siswa)}
            </p>

            <div>
                <p class="mb-1.5 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    Tangga Tagihan
                </p>

                <div class="space-y-1.5">
                    {#each b.tagihan.tangga as t (t.jenis)}
                        <div class="flex items-center gap-3 text-sm">
                            <span class="w-48 shrink-0 text-slate-600">{t.jenis}</span>

                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full {t.lunas ? 'bg-emerald-500' : 'bg-amber-500'}"
                                    style="width: {t.jumlah > 0 ? Math.min(100, (t.terisi / t.jumlah) * 100) : 0}%"
                                ></div>
                            </div>

                            <span class="w-44 shrink-0 text-right text-xs text-slate-600">
                                {rupiah(t.terisi)} / {rupiah(t.jumlah)}
                            </span>
                        </div>
                    {/each}
                </div>

                <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-sm">
                    <span class="text-slate-600">
                        Dibayar {rupiah(b.tagihan.dibayar)} dari {rupiah(b.tagihan.total_tagihan)}
                    </span>

                    {#if b.tagihan.lunas}
                        <Badge variant="green" dot>Lunas</Badge>
                    {:else}
                        <span class="font-semibold text-slate-900">Sisa {rupiah(b.tagihan.sisa)}</span>
                    {/if}
                </div>
            </div>

            {#if b.record_id}
                <div class="rounded-xl border border-slate-200 p-3 text-xs">
                    <p class="text-slate-500">Input terakhir</p>
                    <p class="mt-0.5 text-slate-700">
                        {rupiah(b.jumlah)} &middot; transfer {b.tanggal_transfer ?? '-'}
                    </p>

                    {#if b.ada_bukti}
                        <a
                            href={`/marketing/tanda-jadi/bukti/${b.record_id}`}
                            target="_blank"
                            rel="noopener"
                            class="mt-1 inline-block text-brand-600 underline-offset-2 hover:underline"
                        >
                            Buka bukti transfer
                        </a>
                    {/if}

                    {#if b.boleh_ubah && (can($page, MENU, 'update') || can($page, MENU, 'delete'))}
                        <div class="mt-2 flex gap-2">
                            {#if can($page, MENU, 'update')}
                                <AppButton size="sm" variant="secondary" icon="pencil" onclick={() => { buka(b, true); dibuka = null; }}>
                                    {t('Ubah')}
                                </AppButton>
                            {/if}

                            {#if can($page, MENU, 'delete')}
                                <AppButton size="sm" variant="ghost" icon="trash" onclick={() => { deleting = b; dibuka = null; }}>
                                    {t('Hapus')}
                                </AppButton>
                            {/if}
                        </div>
                    {/if}

                    {#if b.catatan_finance}
                        <p class="mt-2 rounded-lg bg-rose-50 px-2.5 py-1.5 text-rose-800">
                            Catatan Finance: {b.catatan_finance}
                        </p>
                    {/if}
                </div>
            {/if}

            {#if b.boleh_input && can($page, MENU, 'create')}
                <AppButton icon="plus" onclick={() => { buka(b, false); dibuka = null; }}>
                    {b.record_id ? 'Input Ulang' : 'Input Tanda Jadi'}
                </AppButton>
            {/if}
        </div>
    {/if}

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (dibuka = null)}>{t('Tutup')}</AppButton>
    {/snippet}
</Modal>
