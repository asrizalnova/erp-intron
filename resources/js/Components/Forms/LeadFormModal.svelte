
<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import SearchSelect from '../UI/SearchSelect.svelte';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';
    import { FORMAT_TEMPEL, uraikanTempel, cariProvinsi, cariKota } from '../../lib/tempelCalonSiswa.js';

    let { show = false, lead = null, opsi = {}, onclose = undefined } = $props();

    const blankData = () => ({
        nama_calon: '',
        kontak: '',
        sumber: '',
        skema_pembayaran: '',
        status: '',
        program: '',
        pendidikan_terakhir: '',
        jenis_kelamin: '',
        provinsi: '',
        kota_kabupaten: '',
        catatan: '',
        batch_nomor: '',
        batch_bulan: '',
        batch_tahun: '',
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    // Data wilayah Indonesia
    let provinsiList = $state([]);
    let kotaList = $state([]);

    let loadingProvinsi = $state(false);
    let loadingKota = $state(false);
    let errorWilayah = $state('');

    const isEdit = $derived(Boolean(lead));

    const asOptions = (list = []) =>
        list.map((item) => ({ value: item, label: item }));

    // Pilihan skema pembayaran
    const skemaOptions = [
        {
            value: 'Skema 1',
            label: 'Skema 1 - Pelatihan & Keberangkatan Pribadi',
        },
        {
            value: 'Skema 2',
            label: 'Skema 2 - Pelatihan Pribadi, Keberangkatan Dana Talang',
        },
        {
            value: 'Skema 3',
            label: 'Skema 3 - Full Dana Talang',
        },
    ];

    // Pilihan provinsi
    const provinsiOptions = $derived(
        provinsiList.map((item) => ({
            value: item.name,
            label: item.name,
        }))
    );

    // Pilihan kabupaten/kota mengikuti provinsi
    const kotaOptions = $derived(
        kotaList.map((item) => ({
            value: item.name,
            label: item.name,
        }))
    );

    /*
     * Status "Lulus Psikotes" hanya ditetapkan HR.
     * Status tersebut tidak dapat diubah dari modal marketing.
     */
    const statusOptions = $derived(
        lead?.status_terkunci
            ? asOptions([lead.status])
            : asOptions(opsi.status_manual ?? [])
    );

    // Batch dipilih dari daftar yang dikelola Superadmin. Batch lama calon
    // siswa ini tetap muncul walau sudah dinonaktifkan.
    // Batch berjalan yang diatur Superadmin jadi isian awal form calon siswa baru.
    // Marketing tetap bisa mengubahnya, mis. calon siswa yang ingin ikut batch tahun depan.
    const batchAwal = () => {
        const b = opsi.batch_berjalan;
        return b ? { batch_nomor: String(b.nomor), batch_bulan: b.bulan, batch_tahun: String(b.tahun) } : {};
    };

    /*
     * Mengambil daftar provinsi Indonesia.
     * Data wilayah menggunakan API emsifa.
     */
    $effect(() => {
        if (!show || provinsiList.length > 0) return;

        let cancelled = false;

        const loadProvinsi = async () => {
            loadingProvinsi = true;
            errorWilayah = '';

            try {
                const response = await fetch(
                    'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json'
                );

                if (!response.ok) {
                    throw new Error(t('Gagal mengambil data provinsi.'));
                }

                const result = await response.json();

                if (!cancelled) {
                    provinsiList = result;
                }
            } catch (error) {
                if (!cancelled) {
                    errorWilayah = t('Gagal memuat daftar provinsi. Periksa koneksi internet.');
                    console.error(error);
                }
            } finally {
                if (!cancelled) {
                    loadingProvinsi = false;
                }
            }
        };

        loadProvinsi();

        return () => {
            cancelled = true;
        };
    });

    /*
     * Mengambil kabupaten/kota berdasarkan provinsi terpilih.
     * Tetap mendukung data lama saat modal edit dibuka.
     */
    $effect(() => {
        const namaProvinsi = data.provinsi;
        const tersedia = provinsiList.length;

        if (!show || !namaProvinsi || tersedia === 0) {
            kotaList = [];
            return;
        }

        const provinsi = provinsiList.find(
            (item) => item.name === namaProvinsi
        );

        if (!provinsi) {
            kotaList = [];
            return;
        }

        let cancelled = false;

        const loadKota = async () => {
            loadingKota = true;
            kotaList = [];

            try {
                const response = await fetch(
                    `https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${provinsi.id}.json`
                );

                if (!response.ok) {
                    throw new Error(t('Gagal mengambil data kabupaten/kota.'));
                }

                const result = await response.json();

                if (!cancelled) {
                    kotaList = result;
                }
            } catch (error) {
                if (!cancelled) {
                    errorWilayah = t('Gagal memuat kabupaten/kota.');
                    console.error(error);
                }
            } finally {
                if (!cancelled) {
                    loadingKota = false;
                }
            }
        };

        loadKota();

        return () => {
            cancelled = true;
        };
    });

    // Isi ulang form setiap kali modal dibuka.
    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            errorWilayah = '';
            bukaTempel = false;
            teksTempel = '';
            hasilTempel = null;
            kotaTertunda = null;

            data = lead
                ? {
                      ...blankData(),
                      nama_calon: lead.nama_calon ?? '',
                      kontak: lead.kontak ?? '',
                      sumber: lead.sumber ?? '',
                      skema_pembayaran: lead.skema_pembayaran ?? '',
                      status: lead.status ?? '',
                      program: lead.program ?? '',
                      pendidikan_terakhir: lead.pendidikan_terakhir ?? '',
                      jenis_kelamin: lead.jenis_kelamin ?? '',
                      provinsi: lead.provinsi ?? '',
                      kota_kabupaten: lead.kota_kabupaten ?? '',
                      catatan: lead.catatan ?? '',
                      batch_nomor: lead.batch_bagian?.nomor != null ? String(lead.batch_bagian.nomor) : '',
                      batch_bulan: lead.batch_bagian?.bulan ?? '',
                      batch_tahun: lead.batch_bagian?.tahun != null ? String(lead.batch_bagian.tahun) : '',
                  }
                : { ...blankData(), ...batchAwal() };
        }

        wasOpen = show;
    });

    /*
     * Tempel format: data calon siswa ditempel sebagai teks "Label: isi"
     * (mis. dari WhatsApp) lalu form terisi otomatis. Kabupaten/kota diisi
     * setelah daftarnya untuk provinsi tersebut selesai dimuat.
     */
    let bukaTempel = $state(false);
    let teksTempel = $state('');
    let hasilTempel = $state(null); // { terisi: string[], gagal: {label, nilai}[] }
    let kotaTertunda = $state(null);
    let formatDisalin = $state(false);

    const LABEL_FIELD = {
        nama_calon: 'Nama', kontak: 'No HP', jenis_kelamin: 'Jenis Kelamin', pendidikan_terakhir: 'Pendidikan',
        program: 'Program', skema_pembayaran: 'Skema', sumber: 'Sumber', catatan: 'Catatan',
        batch_nomor: 'Batch', provinsi: 'Provinsi', kota_kabupaten: 'Kabupaten / Kota',
    };

    const isiDariTempel = () => {
        const r = uraikanTempel(teksTempel, {
            sumber: opsi.sumber ?? [],
            program: opsi.program ?? [],
            pendidikan: opsi.pendidikan ?? [],
            bulan: opsi.bulan ?? [],
            skema: skemaOptions.map((o) => o.value),
        });

        const gagal = [...r.gagal];
        const terisi = Object.keys(r.isi).filter((k) => !['batch_bulan', 'batch_tahun'].includes(k));
        Object.assign(data, r.isi);

        if (r.provinsi) {
            const prov = cariProvinsi(r.provinsi, provinsiList);
            if (prov) {
                if (data.provinsi !== prov.name) changeProvinsi(prov.name);
                terisi.push('provinsi');
                kotaTertunda = r.kota;
            } else {
                gagal.push({ label: 'Provinsi', nilai: r.provinsi });
            }
        } else if (r.kota) {
            gagal.push({ label: 'Kabupaten / Kota', nilai: `${r.kota} (${t('isi provinsi juga')})` });
        }

        hasilTempel = { terisi, gagal, kosong: r.terbaca === 0 };
        if (r.terbaca > 0) {
            errors = {};
        }
    };

    // Isi kabupaten/kota hasil tempel begitu daftarnya untuk provinsi terpilih siap.
    $effect(() => {
        if (!kotaTertunda || loadingKota || kotaList.length === 0) return;

        const kota = cariKota(kotaTertunda, kotaList);
        if (kota) {
            data.kota_kabupaten = kota.name;
            hasilTempel = hasilTempel && { ...hasilTempel, terisi: [...hasilTempel.terisi, 'kota_kabupaten'] };
        } else if (hasilTempel) {
            hasilTempel = { ...hasilTempel, gagal: [...hasilTempel.gagal, { label: 'Kabupaten / Kota', nilai: kotaTertunda }] };
        }
        kotaTertunda = null;
    });

    const salinFormat = async () => {
        try {
            await navigator.clipboard.writeText(FORMAT_TEMPEL);
        } catch {
            teksTempel = FORMAT_TEMPEL; // clipboard diblokir: taruh formatnya di kotak saja
        }
        formatDisalin = true;
        setTimeout(() => (formatDisalin = false), 2000);
    };

    // Ganti provinsi sekaligus reset kabupaten/kota.
    const changeProvinsi = (value) => {
        data.provinsi = value;
        data.kota_kabupaten = '';
        kotaList = [];
        errorWilayah = '';
    };

    const submit = (event) => {
        event?.preventDefault();

        const payload = { ...data };

        if (!isEdit) {
            delete payload.status;
        }

        const options = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => (errors = received),
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        };

        if (isEdit) {
            router.put(
                `/marketing/calon-siswa/${lead.id}`,
                payload,
                options
            );
        } else {
            router.post(
                '/marketing/calon-siswa',
                payload,
                options
            );
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Calon Siswa' : 'Tambah Calon Siswa'}
    subtitle={isEdit
        ? t('Memperbarui data :nama', { nama: lead?.nama_calon ?? '' })
        : 'Catat calon siswa baru hasil marketing'}
    maxWidth="3xl"
    {onclose}
>
    {#if !isEdit}
        <div class="mb-5 rounded-xl border border-dashed border-brand-300 bg-brand-50/40">
            <button type="button" class="flex w-full items-center gap-2 px-4 py-3 text-left text-sm font-medium text-brand-700" onclick={() => (bukaTempel = !bukaTempel)}>
                <Icon name="clipboard" size={16} />
                <span class="flex-1">{t('Tempel data dari format (isi otomatis)')}</span>
                <Icon name="chevronDown" size={15} class="transition-transform {bukaTempel ? 'rotate-180' : ''}" />
            </button>

            {#if bukaTempel}
                <div class="space-y-3 border-t border-brand-200/70 px-4 pt-3 pb-4">
                    <p class="text-xs text-slate-600">
                        {t('Tempel teks berformat "Label: isi", satu data per baris (mis. dari chat WhatsApp). Label yang dikenali: Nama, No HP/WA, Jenis Kelamin, Pendidikan Terakhir, Provinsi, Kota/Kabupaten, Program, Skema, Sumber, Batch, Catatan.')}
                    </p>
                    <textarea
                        rows="7"
                        class="form-input-base font-mono text-xs"
                        placeholder={FORMAT_TEMPEL}
                        value={teksTempel}
                        oninput={(e) => (teksTempel = e.currentTarget.value)}
                    ></textarea>
                    <div class="flex flex-wrap items-center gap-2">
                        <AppButton icon="check" disabled={!teksTempel.trim()} onclick={isiDariTempel}>{t('Isi Otomatis')}</AppButton>
                        <AppButton variant="secondary" icon={formatDisalin ? 'check' : 'clipboard'} onclick={salinFormat}>
                            {formatDisalin ? t('Format disalin') : t('Salin format kosong')}
                        </AppButton>
                        {#if teksTempel}
                            <AppButton variant="ghost" icon="close" onclick={() => ((teksTempel = ''), (hasilTempel = null))}>{t('Kosongkan')}</AppButton>
                        {/if}
                    </div>

                    {#if hasilTempel}
                        {#if hasilTempel.kosong}
                            <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                {t('Tidak ada data yang terbaca. Pastikan tiap baris berformat "Label: isi".')}
                            </p>
                        {:else}
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                                <p class="font-medium">{t(':n data terisi otomatis', { n: hasilTempel.terisi.length })}{kotaTertunda ? ` · ${t('menunggu daftar kabupaten/kota...')}` : ''}</p>
                                <p class="mt-0.5">{hasilTempel.terisi.map((k) => t(LABEL_FIELD[k] ?? k)).join(', ')}</p>
                            </div>
                            {#if hasilTempel.gagal.length}
                                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                    <p class="font-medium">{t('Belum terisi, periksa manual:')}</p>
                                    <ul class="mt-1 list-inside list-disc">
                                        {#each hasilTempel.gagal as g, i (i)}
                                            <li><span class="font-medium">{t(g.label)}</span>: {g.nilai}</li>
                                        {/each}
                                    </ul>
                                </div>
                            {/if}
                        {/if}
                        <p class="text-xs text-slate-500">{t('Periksa lagi isian di bawah sebelum menyimpan.')}</p>
                    {/if}
                </div>
            {/if}
        </div>
    {/if}

    <form id="lead-form" class="space-y-5" onsubmit={submit}>
        <div class="grid gap-4 sm:grid-cols-2">

            <InputGroup label="Nama Calon Siswa" error={errors.nama_calon} required>
                <TextInput
                    value={data.nama_calon}
                    oninput={(value) => (data.nama_calon = value)}
                    placeholder="Contoh: Siti Rahma"
                    invalid={Boolean(errors.nama_calon)}
                />
            </InputGroup>

            <InputGroup
                label="Nomor Kontak"
                error={errors.kontak}
                // hint="Simpan angka 0 di depan, contoh 081234567890."
            >
                <TextInput
                    value={data.kontak}
                    oninput={(value) => (data.kontak = value)}
                    placeholder="081234567890"
                    invalid={Boolean(errors.kontak)}
                />
            </InputGroup>

            <InputGroup label="Sumber" error={errors.sumber} required>
                <SelectInput
                    value={data.sumber}
                    options={asOptions(opsi.sumber)}
                    placeholder="Pilih sumber"
                    onchange={(value) => (data.sumber = value)}
                    invalid={Boolean(errors.sumber)}
                />
            </InputGroup>

            <InputGroup
                label="Skema Pembayaran"
                error={errors.skema_pembayaran}
                hint="Menentukan tahapan tagihan Finance begitu siswa lulus psikotes."
                required
            >
                <SelectInput
                    value={data.skema_pembayaran}
                    options={skemaOptions}
                    placeholder="Pilih skema pembayaran"
                    onchange={(value) => (data.skema_pembayaran = value)}
                    invalid={Boolean(errors.skema_pembayaran)}
                />
            </InputGroup>

            {#if isEdit}
                <InputGroup
                    label="Status"
                    error={errors.status}
                    hint={lead?.status_terkunci
                        ? 'Status ini ditetapkan HR dari hasil psikotes, jadi tidak bisa diubah di sini.'
                        : null}
                    required
                >
                    <SelectInput
                        value={data.status}
                        options={statusOptions}
                        disabled={lead?.status_terkunci}
                        onchange={(value) => (data.status = value)}
                        invalid={Boolean(errors.status)}
                    />
                </InputGroup>
            {/if}

            <InputGroup label="Program" error={errors.program}>
                <SelectInput
                    value={data.program}
                    options={asOptions(opsi.program)}
                    placeholder="Belum ditentukan"
                    onchange={(value) => (data.program = value)}
                    invalid={Boolean(errors.program)}
                />
            </InputGroup>

            <InputGroup label="Jenis Kelamin" error={errors.jenis_kelamin}>
                <SelectInput
                    value={data.jenis_kelamin}
                    options={asOptions(opsi.jenis_kelamin)}
                    placeholder="Belum diisi"
                    onchange={(value) => (data.jenis_kelamin = value)}
                    invalid={Boolean(errors.jenis_kelamin)}
                />
            </InputGroup>

            <InputGroup label="Pendidikan Terakhir" error={errors.pendidikan_terakhir}>
                <SelectInput
                    value={data.pendidikan_terakhir}
                    options={asOptions(opsi.pendidikan)}
                    placeholder="Belum diisi"
                    onchange={(value) => (data.pendidikan_terakhir = value)}
                    invalid={Boolean(errors.pendidikan_terakhir)}
                />
            </InputGroup>

            <!-- Provinsi -->
            <InputGroup label="Provinsi" error={errors.provinsi} hint="Ketik untuk mencari">
                <SearchSelect
                    value={data.provinsi}
                    options={provinsiOptions}
                    placeholder={loadingProvinsi
                        ? 'Memuat provinsi...'
                        : 'Ketik atau pilih provinsi'}
                    disabled={loadingProvinsi || provinsiList.length === 0}
                    onchange={changeProvinsi}
                    invalid={Boolean(errors.provinsi)}
                />
            </InputGroup>

            <!-- Kabupaten/Kota -->
            <InputGroup label="Kabupaten / Kota" error={errors.kota_kabupaten} hint="Ketik untuk mencari">
                <SearchSelect
                    value={data.kota_kabupaten}
                    options={kotaOptions}
                    placeholder={!data.provinsi
                        ? 'Pilih provinsi terlebih dahulu'
                        : loadingKota
                            ? 'Memuat kabupaten/kota...'
                            : 'Ketik atau pilih kabupaten/kota'}
                    disabled={!data.provinsi || loadingKota || kotaList.length === 0}
                    onchange={(value) => (data.kota_kabupaten = value)}
                    invalid={Boolean(errors.kota_kabupaten)}
                />
            </InputGroup>

        </div>

        {#if errorWilayah}
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-600">
                {errorWilayah}
            </div>
        {/if}

        <!-- Batch -->
        <div class="rounded-xl border border-slate-200 p-4">
            <p class="mb-3 text-sm font-medium text-slate-700">{t('Batch')}</p>

            <div class="grid gap-3 sm:grid-cols-3">
                <InputGroup label="Nomor" error={errors.batch_nomor}>
                    <TextInput type="number" value={data.batch_nomor} placeholder="Contoh: 1" oninput={(value) => (data.batch_nomor = value)} invalid={Boolean(errors.batch_nomor)} />
                </InputGroup>
                <InputGroup label="Bulan" error={errors.batch_bulan}>
                    <SearchSelect value={data.batch_bulan} options={asOptions(opsi.bulan)} placeholder="Ketik bulan" onchange={(value) => (data.batch_bulan = value)} invalid={Boolean(errors.batch_bulan)} />
                </InputGroup>
                <InputGroup label="Tahun" error={errors.batch_tahun}>
                    <TextInput type="number" value={data.batch_tahun} placeholder="Contoh: 2027" oninput={(value) => (data.batch_tahun = value)} invalid={Boolean(errors.batch_tahun)} />
                </InputGroup>
            </div>

            <p class="mt-2 text-xs text-slate-500">
                {#if !isEdit && opsi.batch_berjalan}
                    {t('Terisi otomatis batch berjalan (:batch) yang diatur Superadmin. Ubah kalau calon siswa ingin ikut batch lain.', { batch: opsi.batch_berjalan.nama })}
                {:else}
                    {t('Kosongkan ketiganya kalau batch belum ditentukan. Mengisi sebagian akan ditolak.')}
                {/if}
            </p>
        </div>

        <InputGroup label="Catatan" error={errors.catatan}>
            <textarea
                rows="3"
                class="form-input-base {errors.catatan
                    ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                    : ''}"
                placeholder={t('Catatan hasil menghubungi calon siswa, kendala, atau kesepakatan.')}
                value={data.catatan}
                oninput={(event) => (data.catatan = event.currentTarget.value)}
            ></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton
            variant="secondary"
            disabled={processing}
            onclick={() => onclose?.()}
        >
            {t('Batal')}
        </AppButton>

        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Calon Siswa')}
        </AppButton>
    {/snippet}
</Modal>
