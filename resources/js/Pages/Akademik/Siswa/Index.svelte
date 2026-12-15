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
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import { can } from '../../../lib/permissions.js';
    import { t } from '../../../lib/i18n.js';

    let { daftar = [], filters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'akademik-siswa';
    const URL = '/akademik/siswa';

    const warna = (s) => opsi.warna?.[s] ?? 'slate';
    const bolehUbah = $derived(can($page, MENU, 'update'));
    const opsiFilterKelas = $derived([{ value: 'tanpa', label: 'Belum punya kelas' }, ...(opsi.kelas ?? [])]);

    const ubahFilter = (kunci, nilai) => {
        pilih = [];
        router.get(URL, { ...filters, [kunci]: nilai }, { preserveState: true, preserveScroll: true, replace: true });
    };

    // Pilih beberapa siswa lalu masukkan ke satu kelas sekaligus.
    let pilih = $state([]);
    const semuaTerpilih = $derived(daftar.length > 0 && daftar.every((s) => pilih.includes(s.id)));
    const togglePilih = (id) => (pilih = pilih.includes(id) ? pilih.filter((x) => x !== id) : [...pilih, id]);
    const togglSemua = () => (pilih = semuaTerpilih ? [] : daftar.map((s) => s.id));

    let tempat = $state(false);
    let kelasTujuan = $state('');
    let errors = $state({});
    let processing = $state(false);

    const tempatkan = () =>
        router.post(
            `${URL}/tempatkan`,
            { ids: pilih, kelas_id: kelasTujuan },
            {
                preserveScroll: true,
                onStart: () => (processing = true),
                onFinish: () => (processing = false),
                onError: (r) => (errors = r),
                onSuccess: () => {
                    tempat = false;
                    pilih = [];
                    kelasTujuan = '';
                },
            },
        );

    let edit = $state(null);
    let form = $state({});

    const buka = (s) => {
        edit = s;
        form = { kelas_id: s.kelas_id, status_pelatihan: s.status, catatan: s.catatan ?? '' };
        errors = {};
    };

    const simpan = (e) => {
        e?.preventDefault();
        router.put(`${URL}/${edit.id}`, form, {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (r) => (errors = r),
            onSuccess: () => (edit = null),
        });
    };
</script>

<svelte:head>
    <title>{t('Manajemen Siswa')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Manajemen Siswa" description="Siswa pelatihan dari calon siswa yang Lulus Psikotes. Tempatkan ke kelas dan atur status pelatihannya.">
    {#snippet actions()}
        {#if bolehUbah && pilih.length}
            <AppButton icon="layers" onclick={() => ((tempat = true), (errors = {}))}>{t('Masukkan :n siswa ke kelas', { n: pilih.length })}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
    {#each Object.entries(ringkasan) as [status, n] (status)}
        <button
            type="button"
            class="card p-4 text-left transition hover:border-brand-300 {filters.status === status ? 'border-brand-400 ring-2 ring-brand-500/15' : ''}"
            onclick={() => ubahFilter('status', filters.status === status ? '' : status)}
        >
            <p class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-slate-500 uppercase"><Badge variant={warna(status)} dot>{t(status)}</Badge></p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{n}</p>
        </button>
    {/each}
</div>

<div class="card mt-5">
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput value={filters.cari ?? ''} oninput={(v) => ubahFilter('cari', v)} placeholder="Cari nama atau kontak..." class="pl-9" />
        </div>
        <SelectInput value={filters.kelas ?? ''} options={opsiFilterKelas} placeholder="Semua kelas" onchange={(v) => ubahFilter('kelas', v)} />
        <SelectInput value={filters.status ?? ''} options={opsi.status ?? []} placeholder="Semua status" onchange={(v) => ubahFilter('status', v)} />
        <SelectInput value={filters.program ?? ''} options={opsi.program ?? []} placeholder="Semua program" onchange={(v) => ubahFilter('program', v)} />
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    {#if bolehUbah}
                        <th class="w-10 px-4 py-3">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600" checked={semuaTerpilih} onchange={togglSemua} aria-label={t('Pilih semua')} />
                        </th>
                    {/if}
                    <th class="px-4 py-3">{t('Siswa')}</th>
                    <th class="px-4 py-3">{t('Program')}</th>
                    <th class="px-4 py-3">{t('Kelas')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 whitespace-nowrap">{t('Siap Job Matching')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {#each daftar as s (s.id)}
                    <tr class="transition hover:bg-slate-50/60 {pilih.includes(s.id) ? 'bg-brand-50/40' : ''}">
                        {#if bolehUbah}
                            <td class="px-4 py-3">
                                <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600" checked={pilih.includes(s.id)} onchange={() => togglePilih(s.id)} aria-label={s.nama} />
                            </td>
                        {/if}
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{s.nama}</p>
                            <p class="text-xs text-slate-500">{[s.kontak, s.asal].filter(Boolean).join(' · ') || '-'}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-slate-700">{s.program ?? '-'}</p>
                            {#if s.batch}<p class="text-xs text-slate-400">{s.batch}</p>{/if}
                        </td>
                        <td class="px-4 py-3">
                            {#if s.kelas}
                                <p class="text-slate-700">{s.kelas}</p>
                                <p class="text-xs text-slate-500">{s.level} · {s.sensei}</p>
                            {:else}
                                <span class="text-xs text-amber-600">{t('Belum punya kelas')}</span>
                            {/if}
                        </td>
                        <td class="px-4 py-3">
                            <Badge variant={warna(s.status)} dot>{t(s.status)}</Badge>
                            {#if s.catatan}<p class="mt-1 max-w-[220px] truncate text-xs text-slate-500" title={s.catatan}>{s.catatan}</p>{/if}
                        </td>
                        <td class="px-4 py-3">
                            <!-- TG: lulus JFT & SSW (menu Ujian JFT & SSW); GJ selalu siap. -->
                            <Badge variant={s.siap_jm ? 'green' : 'slate'} dot>{s.siap_jm ? t('Siap') : t('Belum')}</Badge>
                            {#if s.program !== 'GJ'}
                                <p class="mt-1 flex gap-2 text-xs whitespace-nowrap">
                                    <span class={s.lulus_jft ? 'text-emerald-600' : 'text-slate-400'}>{s.lulus_jft ? '✓' : '–'} JFT</span>
                                    <span class={s.lulus_ssw ? 'text-emerald-600' : 'text-slate-400'}>{s.lulus_ssw ? '✓' : '–'} SSW</span>
                                </p>
                            {:else}
                                <p class="mt-1 text-xs text-slate-400">{t('Program GJ')}</p>
                            {/if}
                        </td>
                        <td class="px-4 py-3 text-right">
                            {#if bolehUbah}
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(s)}>
                                    <Icon name="pencil" size={16} />
                                </button>
                            {/if}
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if daftar.length === 0}
        <EmptyState icon="graduation" title="Belum ada siswa" description="Siswa muncul otomatis di sini setelah HR mencatat hasil Lulus Psikotes." />
    {/if}
</div>

<p class="mt-4 text-xs text-slate-500">
    {t('Data siswa diambil otomatis dari calon siswa yang Lulus Psikotes. Nama, kontak, dan program mengikuti data Marketing; yang diatur di sini hanya kelas, status pelatihan, dan catatan.')}
</p>

<Modal show={tempat} title={t('Masukkan ke Kelas')} subtitle={t(':n siswa dipilih', { n: pilih.length })} maxWidth="md" onclose={() => (tempat = false)}>
    <div class="space-y-3">
        <InputGroup label="Kelas Tujuan" error={errors.kelas_id ?? errors.ids} required>
            <SelectInput value={kelasTujuan} options={opsi.kelas ?? []} placeholder="Pilih kelas" onchange={(v) => (kelasTujuan = v)} invalid={Boolean(errors.kelas_id)} />
        </InputGroup>
        <p class="text-xs text-slate-500">{t('Siswa yang masih "Menunggu Kelas" otomatis berubah jadi "Pelatihan".')}</p>
    </div>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (tempat = false)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing || !kelasTujuan} onclick={tempatkan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<Modal show={Boolean(edit)} title={t('Ubah Data Siswa')} subtitle={edit?.nama ?? ''} maxWidth="md" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <InputGroup label="Kelas" error={errors.kelas_id}>
            <SelectInput value={form.kelas_id} options={opsi.kelas ?? []} placeholder="Belum punya kelas" onchange={(v) => (form.kelas_id = v)} invalid={Boolean(errors.kelas_id)} />
        </InputGroup>
        <InputGroup label="Status Pelatihan" error={errors.status_pelatihan} required>
            <SelectInput value={form.status_pelatihan} options={opsi.status ?? []} onchange={(v) => (form.status_pelatihan = v)} />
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
