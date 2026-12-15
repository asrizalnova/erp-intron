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
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar = [], filters = {}, opsi = {} } = $props();

    const MENU = 'akademik-sensei';
    const URL = '/akademik/sensei';

    const warna = (s) => opsi.warna?.[s] ?? 'slate';
    const labelLevel = (v) => opsi.level?.find((l) => l.value === v)?.label ?? v;
    const inisial = (n) => (n ?? '?').replace(/sensei/i, '').trim().charAt(0).toUpperCase() || '?';

    const ubahFilter = (kunci, nilai) => router.get(URL, { ...filters, [kunci]: nilai }, { preserveState: true, preserveScroll: true, replace: true });

    let edit = $state(null);
    let form = $state({});
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (s = null) => {
        edit = s ?? {};
        form = s
            ? { nama_sensei: s.nama_sensei, level: s.level, login: s.login ?? '', status: s.status, catatan: s.catatan ?? '' }
            : { nama_sensei: '', level: opsi.level?.[0]?.value ?? '', login: '', status: 'Aktif', catatan: '' };
        errors = {};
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
        if (edit?.id) router.put(`${URL}/${edit.id}`, form, o);
        else router.post(URL, form, o);
    };

    const hapusSensei = () => router.delete(`${URL}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
</script>

<svelte:head>
    <title>{t('Manajemen Sensei')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Manajemen Sensei" description="Data sensei, level yang diampu, akun login, dan beban mengajar saat ini.">
    {#snippet actions()}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Tambah Sensei')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="mb-4 grid gap-3 sm:grid-cols-3">
    <div class="relative sm:col-span-2">
        <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
        <TextInput value={filters.cari ?? ''} oninput={(v) => ubahFilter('cari', v)} placeholder="Cari nama sensei..." class="pl-9" />
    </div>
    <SelectInput value={filters.status ?? ''} options={opsi.status ?? []} placeholder="Semua status" onchange={(v) => ubahFilter('status', v)} />
</div>

{#if daftar.length === 0}
    <div class="card"><EmptyState icon="chalkboard" title="Belum ada sensei" description="Tambahkan sensei supaya bisa dipilih sebagai pengajar kelas." /></div>
{:else}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        {#each daftar as s (s.id)}
            <div class="card flex flex-col p-5 {s.status !== 'Aktif' ? 'opacity-70' : ''}">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-base font-semibold text-brand-600">{inisial(s.nama_sensei)}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-slate-900">{s.nama_sensei}</p>
                        <p class="truncate text-xs text-slate-500">{labelLevel(s.level)}</p>
                    </div>
                    <Badge variant={warna(s.status)} dot>{t(s.status)}</Badge>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2 text-center">
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="text-lg font-semibold text-slate-900 tabular-nums">{s.kelas_aktif.length}</p>
                        <p class="text-xs text-slate-500">{t('kelas aktif')}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="text-lg font-semibold text-slate-900 tabular-nums">{s.siswa_aktif}</p>
                        <p class="text-xs text-slate-500">{t('siswa diajar')}</p>
                    </div>
                </div>

                {#if s.kelas_aktif.length}
                    <ul class="mt-3 space-y-1 text-xs text-slate-600">
                        {#each s.kelas_aktif as k (k.nama)}
                            <li class="flex items-center gap-1.5"><Icon name="layers" size={12} class="text-slate-400" /><span class="truncate">{k.nama}</span><span class="ml-auto text-slate-400">{t(k.status)}</span></li>
                        {/each}
                    </ul>
                {/if}

                <p class="mt-3 flex items-center gap-1.5 text-xs {s.login ? 'text-slate-500' : 'text-amber-600'}">
                    <Icon name="user" size={12} />
                    {s.login ? `${s.akun ?? s.login} (${s.login})` : t('Belum terhubung ke akun login')}
                </p>
                {#if s.catatan}<p class="mt-1 text-xs text-slate-500 italic">{s.catatan}</p>{/if}

                {#if can($page, MENU, 'update') || can($page, MENU, 'delete')}
                    <div class="mt-auto flex justify-end gap-1 border-t border-slate-100 pt-3">
                        {#if can($page, MENU, 'update')}
                            <AppButton variant="ghost" icon="pencil" onclick={() => buka(s)}>{t('Ubah')}</AppButton>
                        {/if}
                        {#if can($page, MENU, 'delete') && s.kelas_total === 0}
                            <AppButton variant="ghost" icon="trash" onclick={() => (hapus = s)}>{t('Hapus')}</AppButton>
                        {/if}
                    </div>
                {/if}
            </div>
        {/each}
    </div>
{/if}

<Modal show={Boolean(edit)} title={edit?.id ? t('Ubah Sensei') : t('Tambah Sensei')} maxWidth="lg" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Nama Sensei" error={errors.nama_sensei} required>
            <TextInput value={form.nama_sensei} oninput={(v) => (form.nama_sensei = v)} placeholder="Contoh: Riska Sensei" invalid={Boolean(errors.nama_sensei)} />
        </InputGroup>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Level yang Diampu" error={errors.level} required>
                <SelectInput value={form.level} options={opsi.level ?? []} onchange={(v) => (form.level = v)} />
            </InputGroup>
            <InputGroup label="Status" error={errors.status} required>
                <SelectInput value={form.status} options={opsi.status ?? []} onchange={(v) => (form.status = v)} />
            </InputGroup>
        </div>
        <InputGroup label="Akun Login" error={errors.login} hint="Hubungkan ke akun ERP supaya sensei melihat kelasnya sendiri di Dashboard Akademik.">
            <SelectInput value={form.login} options={opsi.akun ?? []} placeholder="Tidak dihubungkan" onchange={(v) => (form.login = v)} invalid={Boolean(errors.login)} />
        </InputGroup>
        <InputGroup label="Catatan" error={errors.catatan}>
            <textarea rows="3" class="form-input-base" value={form.catatan} oninput={(e) => (form.catatan = e.currentTarget.value)}></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus sensei ini?"
    message={hapus?.nama_sensei ?? ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusSensei}
    onclose={() => (hapus = null)}
/>
