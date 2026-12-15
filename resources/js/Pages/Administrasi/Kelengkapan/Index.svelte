<script>
    import { page } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import KelengkapanFormModal from '../../../Components/Forms/KelengkapanFormModal.svelte';
    import { can } from '../../../lib/permissions.js';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { siswa = [], filters: initialFilters = {}, ringkasan = {}, opsi = {} } = $props();

    const MENU = 'administrasi';

    const filters = createFilters(
        '/administrasi/kelengkapan',
        { search: initialFilters.search ?? '', kelengkapan: initialFilters.kelengkapan ?? '' },
        ['siswa', 'ringkasan'],
    );

    // Disimpan id-nya saja supaya modal ikut memakai data terbaru setelah berkas diunggah.
    let editingId = $state(null);
    const editing = $derived(siswa.find((s) => s.lead_id === editingId) ?? null);

    const dokumen = $derived(Object.entries(opsi.dokumen ?? {}));
    const wajib = $derived(new Set(opsi.wajib ?? []));
</script>

<svelte:head>
    <title>{t('Kelengkapan Data Siswa')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title="Kelengkapan Data Siswa"
    description="Dokumen dan biodata calon siswa yang sudah lulus psikotes."
/>

<div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Lulus Psikotes')}</p>
        <p class="mt-1 text-xl font-semibold text-slate-900">{ringkasan.total ?? 0}</p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Dokumen Lengkap')}</p>
        <p class="mt-1 text-xl font-semibold text-emerald-600">{ringkasan.lengkap ?? 0}</p>
    </div>

    <div class="card px-4 py-3">
        <p class="text-xs font-medium text-slate-500">{t('Belum Lengkap')}</p>
        <p class="mt-1 text-xl font-semibold text-amber-600">
            {(ringkasan.total ?? 0) - (ringkasan.lengkap ?? 0)}
        </p>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="flex flex-wrap gap-3 border-b border-slate-200 p-4">
        <div class="relative min-w-[240px] flex-1">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput
                value={filters.values.search}
                oninput={(value) => filters.set('search', value)}
                placeholder="Cari nama, kontak, kota, batch..."
                class="pl-9"
            />
        </div>

        <SelectInput
            value={filters.values.kelengkapan}
            options={[
                { value: 'lengkap', label: 'Sudah lengkap' },
                { value: 'belum', label: 'Belum lengkap' },
            ]}
            placeholder="Semua status"
            onchange={(value) => filters.set('kelengkapan', value)}
            class="w-48"
        />

        {#if filters.hasActive}
            <AppButton variant="ghost" icon="close" title="Reset filter" onclick={() => filters.reset()} />
        {/if}
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Calon Siswa')}</th>

                    {#each dokumen as [kunci, label] (kunci)}
                        <th class="px-2 py-3 text-center" title={wajib.has(kunci) ? `${t(label)} (${t('wajib')})` : `${t(label)} (${t('opsional')})`}>
                            {t(label)}
                            {#if wajib.has(kunci)}
                                <span class="text-rose-400">*</span>
                            {/if}
                        </th>
                    {/each}

                    <th class="px-4 py-3">{t('Ijazah')}</th>
                    <th class="px-4 py-3">{t('Status')}</th>
                    <th class="px-4 py-3 text-right">{t('Aksi')}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each siswa as item (item.lead_id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{item.nama_calon}</p>
                            <p class="text-xs text-slate-500">
                                {item.batch ?? t('Tanpa batch')}
                                {#if item.usia}
                                    <span class="text-slate-300">&middot;</span> {t(':n th', { n: item.usia })}
                                {/if}
                            </p>
                        </td>

                        {#each dokumen as [kunci] (kunci)}
                            <td class="px-2 py-3 text-center">
                                {#if item.berkas?.[kunci]}
                                    <a href={item.berkas[kunci].url} target="_blank" rel="noopener" class="inline-flex rounded p-0.5 text-emerald-600 hover:bg-emerald-50" title={t('Lihat berkas')}>
                                        <Icon name="paperclip" size={16} />
                                    </a>
                                {:else if item.kelengkapan.terima[kunci]}
                                    <Icon name="check" size={16} class="mx-auto text-emerald-500" />
                                {:else if item.kelengkapan.wajib.includes(kunci)}
                                    <span class="text-slate-300">&ndash;</span>
                                {:else}
                                    <span class="text-slate-200">&ndash;</span>
                                {/if}
                            </td>
                        {/each}

                        <td class="px-4 py-3">
                            {#if item.kelengkapan.titip === 'Ya'}
                                <Badge variant="sky">{t('Dititipkan')}</Badge>
                            {:else if item.kelengkapan.titip === 'Tidak'}
                                <Badge variant="slate">{t('Dibawa sendiri')}</Badge>
                            {:else}
                                <span class="text-xs text-slate-400">{t('Belum dipilih')}</span>
                            {/if}
                        </td>

                        <td class="px-4 py-3">
                            {#if item.kelengkapan.lengkap}
                                <Badge variant="green" dot>{t('Lengkap')}</Badge>
                            {:else}
                                <Badge variant="amber" dot>
                                    {item.kelengkapan.jumlah}/{item.kelengkapan.total}
                                </Badge>
                            {/if}
                        </td>

                        <td class="px-4 py-3 text-right">
                            {#if can($page, MENU, 'update')}
                                <AppButton size="sm" variant="secondary" icon="pencil" onclick={() => (editingId = item.lead_id)}>
                                    {item.sudah_didata ? t('Ubah') : t('Data')}
                                </AppButton>
                            {/if}
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if siswa.length === 0}
        <EmptyState
            icon="folder"
            title="Belum ada siswa"
            description={filters.hasActive
                ? 'Coba ubah kata kunci atau reset filter.'
                : 'Calon siswa akan muncul di sini setelah HR mencatat hasil psikotesnya sebagai Lulus.'}
        >
            {#if filters.hasActive}
                <AppButton variant="secondary" icon="refresh" onclick={() => filters.reset()}>{t('Reset Filter')}</AppButton>
            {/if}
        </EmptyState>
    {/if}
</div>

<p class="mt-3 text-xs text-slate-500">
    <Icon name="paperclip" size={12} class="inline text-emerald-600" /> {t('= berkas sudah diunggah (klik untuk membuka).')}
    <Icon name="check" size={12} class="inline text-emerald-500" /> {t('= diterima, belum ada berkas.')}
</p>

<p class="mt-1 text-xs text-slate-500">
    <span class="text-rose-400">*</span> {t('berarti dokumen wajib untuk status Lengkap. SKCK dan Paspor tidak dihitung. Kalau ijazah dipilih "Dibawa sendiri", ijazah juga tidak ikut dihitung, supaya siswa yang memang tidak menitipkan ijazahnya tetap bisa berstatus lengkap.')}
</p>

<KelengkapanFormModal show={Boolean(editing)} siswa={editing} {opsi} onclose={() => (editingId = null)} />