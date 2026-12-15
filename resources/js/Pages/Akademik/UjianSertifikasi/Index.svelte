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
    import { t } from '../../../lib/i18n.js';

    let { data = { data: [] }, filter = {}, ringkasan = {}, per_bidang = [], opsi = {} } = $props();

    // Grafik lulus SSW per bidang: panjang batang relatif ke bidang terbanyak.
    const maksBidang = $derived(Math.max(1, ...per_bidang.map((b) => b.jumlah)));

    const MENU = 'akademik-ujiansertifikasi';
    const URL = '/akademik/ujian-sertifikasi';
    const JFT = 'JFT Basic A2';
    const WARNA_HASIL = { Terjadwal: 'sky', Lulus: 'green', 'Tidak Lulus': 'red', 'Tidak Hadir': 'slate' };

    // Query tanpa nilai kosong; dipakai untuk filter, Excel & PDF.
    const query = (ubah = {}) => Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    const ubahFilter = (ubah) => router.get(URL, query(ubah), { preserveState: true, preserveScroll: true, replace: true });
    const unduh = (jenis) => (window.location.href = `${URL}/${jenis}?${new URLSearchParams(query())}`);
    const adaFilter = $derived(Object.values(filter).some((v) => v));

    const skor = (u) => (u.poin === null ? '-' : u.jenis_ujian === JFT ? `${u.poin} / ${opsi.jft_maks}` : `${u.poin}%`);

    // Password Prometric disembunyikan; dibuka per baris.
    let terbuka = $state({});

    let edit = $state(null);
    let form = $state({});
    let errors = $state({});
    let processing = $state(false);
    let hapus = $state(null);

    const buka = (u = null) => {
        edit = u ?? {};
        form = u
            ? {
                  kelas_id: u.kelas_id ? String(u.kelas_id) : '',
                  siswa_id: String(u.siswa_id),
                  jenis_ujian: u.jenis_ujian ?? JFT,
                  bidang_ssw: u.bidang_ssw ?? '',
                  tanggal_ujian: u.tanggal_ujian ?? '',
                  hasil: u.hasil ?? 'Terjadwal',
                  poin: u.poin ?? '',
                  id_prometric: u.id_prometric ?? '',
                  password_prometric: '',
                  catatan: u.catatan ?? '',
              }
            : { kelas_id: filter.kelas ?? '', siswa_id: '', jenis_ujian: filter.jenis || JFT, bidang_ssw: '', tanggal_ujian: '', hasil: 'Terjadwal', poin: '', id_prometric: '', password_prometric: '', catatan: '' };
        errors = {};
    };

    const opsiSiswa = $derived((opsi.siswa ?? []).filter((s) => !form.kelas_id || s.kelas_id === form.kelas_id));
    const jft = $derived(form.jenis_ujian === JFT);
    const adaSkor = $derived(form.hasil === 'Lulus' || form.hasil === 'Tidak Lulus');

    // JFT: hasil mengikuti skor (lulus mulai 200).
    const isiSkor = (v) => {
        form.poin = v;
        if (jft && v !== '' && !Number.isNaN(Number(v))) form.hasil = Number(v) >= opsi.jft_lulus ? 'Lulus' : 'Tidak Lulus';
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
        const isi = { ...form, poin: adaSkor ? form.poin : '' };
        if (edit?.id) router.put(`${URL}/${edit.id}`, isi, o);
        else router.post(URL, isi, o);
    };

    const hapusUjian = () => router.delete(`${URL}/${hapus.id}`, { preserveScroll: true, onFinish: () => (hapus = null) });
</script>

<svelte:head>
    <title>{t('Ujian JFT & SSW')} - ERP Intron</title>
</svelte:head>

<PageHeader title="Ujian JFT & SSW" description="Jadwal, skor, dan hasil ujian JFT Basic A2 & SSW siswa.">
    {#snippet actions()}
        {#if can($page, MENU, 'export')}
            <AppButton variant="secondary" icon="fileCheck" onclick={() => unduh('ekspor')}>{t('Download Excel Rekap')}</AppButton>
            <AppButton variant="secondary" icon="filePdf" onclick={() => unduh('pdf')}>{t('Download PDF Rekap')}</AppButton>
        {/if}
        {#if can($page, MENU, 'create')}
            <AppButton icon="plus" onclick={() => buka()}>{t('Catat Ujian')}</AppButton>
        {/if}
    {/snippet}
</PageHeader>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4">
        <p class="text-xs text-slate-500">{t('Ujian akan datang')}</p>
        <p class="mt-1 text-2xl font-semibold text-sky-600 tabular-nums">{ringkasan.terjadwal ?? 0}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-slate-500">{t('Siswa lulus JFT')}</p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.lulus_jft ?? 0}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-slate-500">{t('Siswa lulus SSW')}</p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">{ringkasan.lulus_ssw ?? 0}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-slate-500">{t('Siap Job Matching')}</p>
        <p class="mt-1 text-2xl font-semibold text-emerald-600 tabular-nums">{ringkasan.siap ?? 0}</p>
        <p class="text-xs text-slate-400">{t('TG: lulus JFT & SSW · GJ: selalu siap')}</p>
    </div>
</div>

<div class="card mt-5 p-5">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-sm font-semibold text-slate-900">{t('Lulus SSW per Bidang')}</h2>
        <p class="text-xs text-slate-500">{t('Jumlah siswa lulus, mengikuti filter level, kelas & tanggal')}</p>
    </div>
    <div class="grid gap-x-10 gap-y-3 md:grid-cols-2">
        {#each per_bidang as b (b.bidang)}
            <div>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class={b.jumlah ? 'text-slate-700' : 'text-slate-400'}>{t(b.bidang)}</span>
                    <span class="font-semibold tabular-nums {b.jumlah ? 'text-slate-900' : 'text-slate-300'}">{b.jumlah}</span>
                </div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                    {#if b.jumlah}<div class="h-full rounded-full bg-emerald-500" style="width: {(b.jumlah / maksBidang) * 100}%"></div>{/if}
                </div>
            </div>
        {/each}
    </div>
</div>

<div class="card mt-5">
    <!-- Dua baris rapi: (cari, ujian, hasil) lalu (level, kelas, dari, hingga). -->
    <div class="grid items-start gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative sm:col-span-2">
            <Icon name="search" size={16} class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-slate-400" />
            <TextInput value={filter.cari ?? ''} oninput={(v) => ubahFilter({ cari: v })} placeholder="Cari nama, ID Prometric..." class="pl-9" />
        </div>
        <SelectInput value={filter.jenis ?? ''} options={opsi.jenis ?? []} placeholder="Semua ujian" onchange={(v) => ubahFilter({ jenis: v })} />
        <SelectInput value={filter.hasil ?? ''} options={opsi.hasil ?? []} placeholder="Semua hasil" onchange={(v) => ubahFilter({ hasil: v })} />
        <SelectInput value={filter.level ?? ''} options={opsi.level ?? []} placeholder="Semua level" onchange={(v) => ubahFilter({ level: v, kelas: '' })} />
        <SelectInput value={filter.kelas ?? ''} options={opsi.kelas ?? []} placeholder="Semua kelas" onchange={(v) => ubahFilter({ kelas: v })} />
        <TextInput type="date" value={filter.dari ?? ''} placeholder="Dari tanggal" oninput={(v) => ubahFilter({ dari: v })} />
        <TextInput type="date" value={filter.hingga ?? ''} placeholder="Hingga tanggal" oninput={(v) => ubahFilter({ hingga: v })} />
    </div>

    {#if data.data.length}
        <!-- Kolom mengikuti riwayat ujian portal lama; tabel lebar digeser ke samping. -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">{t('Siswa')}</th>
                        <th class="">{t('Batch')}</th>
                        <th class="">{t('Jenis ujian')}</th>
                        <th class="">{t('Bidang SSW')}</th>
                        <th class="">{t('Tanggal ujian')}</th>
                        <th class="">{t('Hasil')}</th>
                        <th class=" text-right">{t('Poin')}</th>
                        <th class="">{t('ID Prometric')}</th>
                        <th class="">{t('Password Prometric')}</th>
                        <th class="">{t('Catatan')}</th>
                        <th class="">{t('PIC')}</th>
                        <th class=" text-right">{t('Aksi')}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {#each data.data as u (u.id)}
                        <tr class="align-top hover:bg-slate-50/60">
                            <td class="px-4 py-3 font-medium whitespace-nowrap text-slate-800">{u.nama}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">
                                {u.kelas ?? '-'}
                                {#if u.level}<p class="text-xs text-slate-400">{u.level}</p>{/if}
                            </td>
                            <td class="px-3 py-3 font-medium whitespace-nowrap text-slate-700">{u.jenis_ujian}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{u.bidang_ssw ? t(u.bidang_ssw) : '-'}</td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <p class="text-slate-700">{u.tanggal_label ?? '-'}</p>
                                {#if u.akan_datang && u.hasil === 'Terjadwal'}<p class="text-xs text-sky-600">{t('Akan datang')}</p>{/if}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap"><Badge variant={WARNA_HASIL[u.hasil] ?? 'slate'} dot>{t(u.hasil)}</Badge></td>
                            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap tabular-nums {u.hasil === 'Lulus' ? 'text-emerald-600' : u.hasil === 'Tidak Lulus' ? 'text-rose-600' : 'text-slate-700'}">{skor(u)}</td>
                            <td class="px-3 py-3 font-mono text-xs whitespace-nowrap text-slate-700">{u.id_prometric || '-'}</td>
                            <td class="px-3 py-3 font-mono text-xs whitespace-nowrap">
                                {#if opsi.lihat_password && u.password_prometric}
                                    <button type="button" class="flex items-center gap-1.5 text-slate-600 hover:text-slate-900" title={t(terbuka[u.id] ? 'Sembunyikan password' : 'Lihat password')} onclick={() => (terbuka[u.id] = !terbuka[u.id])}>
                                        <Icon name="eye" size={14} class="text-slate-400" />{terbuka[u.id] ? u.password_prometric : '••••••••'}
                                    </button>
                                {:else if u.id_prometric && !opsi.lihat_password}
                                    <span class="text-slate-400">••••••••</span>
                                {:else}
                                    <span class="text-slate-400">-</span>
                                {/if}
                            </td>
                            <td class="max-w-56 px-3 py-3 text-xs text-slate-600"><p class="line-clamp-2" title={u.catatan}>{u.catatan || '-'}</p></td>
                            <td class="px-3 py-3 text-xs whitespace-nowrap text-slate-500">{u.pic || '-'}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    {#if can($page, MENU, 'update')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-brand-600" title={t('Ubah')} onclick={() => buka(u)}><Icon name="pencil" size={16} /></button>
                                    {/if}
                                    {#if can($page, MENU, 'delete')}
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title={t('Hapus')} onclick={() => (hapus = u)}><Icon name="trash" size={16} /></button>
                                    {/if}
                                    {#if !can($page, MENU, 'update') && !can($page, MENU, 'delete')}<span class="text-slate-300">-</span>{/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {:else if adaFilter}
        <EmptyState icon="certificate" title="Tidak ada ujian yang cocok" description="Ganti atau kosongkan filter di atas." />
    {:else}
        <EmptyState icon="certificate" title="Belum ada ujian tercatat" description="Catat jadwal ujian JFT atau SSW siswa, lalu isi skor dan hasilnya setelah ujian." />
    {/if}

    <Pagination paginator={data} />
</div>

<p class="mt-3 text-xs text-slate-500">
    {t('Riwayat ujian bersifat tambah-terus: siswa yang ujian ulang dicatat sebagai baris baru, bukan mengubah baris lama. Siswa Program TG siap Job Matching kalau punya minimal satu hasil LULUS JFT Basic A2 dan satu LULUS SSW; Program GJ selalu siap.')}
</p>

<Modal show={Boolean(edit)} title={edit?.id ? t('Ubah Ujian') : t('Catat Ujian')} maxWidth="2xl" onclose={() => (edit = null)}>
    <form class="space-y-4" onsubmit={simpan}>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Kelas">
                <SelectInput value={form.kelas_id} options={opsi.kelas_form ?? []} placeholder="Semua kelas" onchange={(v) => { form.kelas_id = v; form.siswa_id = ''; }} />
            </InputGroup>
            <InputGroup label="Siswa" error={errors.siswa_id} required>
                <SelectInput value={form.siswa_id} options={opsiSiswa} placeholder="Pilih siswa" onchange={(v) => (form.siswa_id = v)} invalid={Boolean(errors.siswa_id)} />
            </InputGroup>
        </div>

        <InputGroup label="Jenis ujian" error={errors.jenis_ujian} required>
            <div class="grid grid-cols-2 gap-2">
                {#each opsi.jenis ?? [] as j (j.value)}
                    <button
                        type="button"
                        class="rounded-lg border px-3 py-2 text-sm font-medium transition {form.jenis_ujian === j.value ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'}"
                        onclick={() => (form.jenis_ujian = j.value)}>{j.label}</button
                    >
                {/each}
            </div>
        </InputGroup>

        <div class="grid gap-4 sm:grid-cols-2">
            {#if !jft}
                <InputGroup label="Bidang SSW" error={errors.bidang_ssw} required>
                    <SelectInput value={form.bidang_ssw} options={opsi.bidang ?? []} placeholder="Pilih bidang" onchange={(v) => (form.bidang_ssw = v)} invalid={Boolean(errors.bidang_ssw)} />
                </InputGroup>
            {/if}
            <InputGroup label="Tanggal ujian" error={errors.tanggal_ujian} required>
                <TextInput type="date" value={form.tanggal_ujian} oninput={(v) => (form.tanggal_ujian = v)} invalid={Boolean(errors.tanggal_ujian)} />
            </InputGroup>
            <InputGroup label="Hasil" error={errors.hasil} required>
                <SelectInput value={form.hasil} options={opsi.hasil ?? []} onchange={(v) => (form.hasil = v)} invalid={Boolean(errors.hasil)} />
            </InputGroup>
            {#if adaSkor}
                <InputGroup label="Skor" error={errors.poin} hint={jft ? t('Skala 10–:maks, lulus mulai :lulus', { maks: opsi.jft_maks, lulus: opsi.jft_lulus }) : t('Dalam persen (0–100)')}>
                    <TextInput type="number" value={form.poin} oninput={isiSkor} invalid={Boolean(errors.poin)} />
                </InputGroup>
            {/if}
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="ID Prometric" error={errors.id_prometric}>
                <TextInput value={form.id_prometric} autocomplete="off" oninput={(v) => (form.id_prometric = v)} />
            </InputGroup>
            <InputGroup label="Password Prometric" error={errors.password_prometric} hint={edit?.id ? 'Kosongkan kalau tidak diubah' : null}>
                <TextInput value={form.password_prometric} autocomplete="new-password" oninput={(v) => (form.password_prometric = v)} />
            </InputGroup>
        </div>

        <InputGroup label="Catatan" error={errors.catatan}>
            <textarea rows="2" class="form-input-base" value={form.catatan} oninput={(e) => (form.catatan = e.currentTarget.value)}></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" onclick={() => (edit = null)}>{t('Batal')}</AppButton>
        <AppButton icon="check" disabled={processing} onclick={simpan}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus data ujian ini?"
    message={hapus ? `${hapus.nama} · ${hapus.jenis_ujian} · ${hapus.tanggal_label ?? ''}` : ''}
    confirmLabel="Hapus"
    variant="danger"
    onconfirm={hapusUjian}
    onclose={() => (hapus = null)}
/>
