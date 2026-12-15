<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import Icon from '../UI/Icon.svelte';
    import ConfirmDialog from '../UI/ConfirmDialog.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, siswa = null, opsi = {}, onclose = undefined } = $props();

    let data = $state({});
    let errors = $state({});
    let processing = $state(false);
    let tab = $state('dokumen');
    let wasOpen = false;
    let berkas = $state({});
    let mengunggah = $state({});
    let adaPerubahan = false;

    const dokumen = $derived(Object.entries(opsi.dokumen ?? {}));
    const wajib = $derived(new Set(opsi.wajib ?? []));

    const asOptions = (list = []) => list.map((item) => ({ value: item, label: item }));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            tab = 'dokumen';
            data = { ...(siswa?.form ?? {}), nama_calon: siswa?.nama_calon ?? '' };
            berkas = { ...(siswa?.berkas ?? {}) };
            mengunggah = {};
            adaPerubahan = false;
        }

        wasOpen = show;
    });

    // Kalau ijazah dipilih "Dibawa sendiri", ijazah tidak lagi jadi syarat
    // lengkap. Hitungan ini mengikuti aturan yang sama di server.
    const wajibEfektif = $derived(
        data.titip_ijazah === 'Tidak'
            ? [...wajib].filter((k) => k !== 'ijazah')
            : [...wajib],
    );

    const sudahTerisi = $derived(wajibEfektif.filter((k) => Boolean(data[`terima_${k}`])).length);

    // Berkas scan/foto dokumen. Diunggah di latar belakang (fetch), jadi
    // halaman tidak dimuat ulang dan beberapa dokumen bisa diunggah bersamaan.
    // Daftar siswa disegarkan sekali saja ketika form ditutup.
    const sedangUnggah = $derived(Object.values(mengunggah).some(Boolean));
    const ukuran = (b) => (b >= 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`);

    const tokenCsrf = () => {
        const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
        if (cookie) return { 'X-XSRF-TOKEN': decodeURIComponent(cookie.split('=')[1]) };
        return { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' };
    };

    const kirim = async (method, url, body = null) => {
        const res = await fetch(url, {
            method,
            body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...tokenCsrf() },
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) {
            const pesan = json.errors ? Object.values(json.errors).flat()[0] : json.pesan || json.message;
            throw new Error(res.status === 413 ? t('Ukuran berkas terlalu besar.') : pesan || t('Gagal mengunggah. Coba lagi.'));
        }
        return json;
    };

    const unggah = async (kunci, file) => {
        if (!file) return;
        const lead = siswa.lead_id;
        const form = new FormData();
        form.append('berkas', file);

        mengunggah = { ...mengunggah, [kunci]: true };
        errors = { ...errors, [`berkas_${kunci}`]: null };

        try {
            const hasil = await kirim('POST', `/administrasi/kelengkapan/${lead}/berkas/${kunci}`, form);
            if (siswa?.lead_id !== lead) return; // form sudah berganti siswa
            berkas = { ...berkas, [kunci]: hasil.berkas };
            // Server mengisi tanggal terima kalau masih kosong; samakan di form.
            if (!data[`terima_${kunci}`] && hasil.terima) data[`terima_${kunci}`] = hasil.terima;
            adaPerubahan = true;
        } catch (e) {
            errors = { ...errors, [`berkas_${kunci}`]: e.message };
        } finally {
            mengunggah = { ...mengunggah, [kunci]: false };
        }
    };

    // Konfirmasi hapus berkas: { kunci, label }
    let hapus = $state(null);
    let menghapus = $state(false);

    const hapusBerkas = async () => {
        const { kunci } = hapus;
        menghapus = true;
        try {
            await kirim('DELETE', `/administrasi/kelengkapan/${siswa.lead_id}/berkas/${kunci}`);
            const sisa = { ...berkas };
            delete sisa[kunci];
            berkas = sisa;
            adaPerubahan = true;
        } catch (e) {
            errors = { ...errors, [`berkas_${kunci}`]: e.message };
        } finally {
            menghapus = false;
            hapus = null;
        }
    };

    // Tutup form; kalau ada berkas yang berubah, segarkan daftar sekali di latar belakang.
    const tutup = () => {
        if (adaPerubahan) {
            router.reload({ only: ['siswa', 'ringkasan'], preserveScroll: true });
            adaPerubahan = false;
        }
        onclose?.();
    };

    const submit = (event) => {
        event?.preventDefault();

        router.put(`/administrasi/kelengkapan/${siswa.lead_id}`, data, {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => {
                errors = received;

                // Lompat ke tab yang memuat error, supaya pesannya kelihatan.
                const kunciBiodata = ['tanggal_lahir', 'tinggi_badan', 'berat_badan', 'alamat'];
                if (Object.keys(received).some((k) => kunciBiodata.includes(k))) {
                    tab = 'biodata';
                }
            },
            onSuccess: () => {
                errors = {};
                adaPerubahan = false; // Simpan sudah memuat ulang data
                onclose?.();
            },
        });
    };
</script>

<Modal
    {show}
    title="Kelengkapan Data Siswa"
    subtitle={siswa?.nama_calon ?? ''}
    maxWidth="3xl"
    onclose={tutup}
>
    <InputGroup label="Nama Siswa" error={errors.nama_calon} hint="Perubahan nama ikut tersimpan di data calon siswa dan semua menu terkait." required>
        <TextInput value={data.nama_calon} oninput={(v) => (data.nama_calon = v)} invalid={Boolean(errors.nama_calon)} />
    </InputGroup>

    <div class="mb-5"></div>

    <div class="mb-5 flex gap-1 rounded-xl bg-slate-200/60 p-1">
        <button
            type="button"
            class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === 'dokumen'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'}"
            onclick={() => (tab = 'dokumen')}
        >
            {t('Dokumen')}
            <span class="ml-1.5 text-xs font-semibold {sudahTerisi === wajibEfektif.length ? 'text-emerald-600' : 'text-amber-600'}">
                {sudahTerisi}/{wajibEfektif.length}
            </span>
        </button>

        <button
            type="button"
            class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition {tab === 'biodata'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'}"
            onclick={() => (tab = 'biodata')}
        >
            {t('Biodata')}
        </button>
    </div>

    <form class="space-y-5" onsubmit={submit}>
        {#if tab === 'dokumen'}
            <p class="text-xs text-slate-500">
                {t('Isi dengan tanggal dokumen diterima. Kosongkan kalau belum diterima.')}
                {t('Scan/foto dokumen bisa diunggah (JPG, PNG, WebP, PDF, maks. 6 MB); tanggal terima otomatis terisi.')}
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                {#each dokumen as [kunci, label] (kunci)}
                    <InputGroup
                        label={t(label) + (wajib.has(kunci) ? '' : ` (${t('opsional')})`)}
                        error={errors[`terima_${kunci}`]}
                    >
                        <TextInput
                            type="date"
                            value={data[`terima_${kunci}`] ?? ''}
                            oninput={(value) => (data[`terima_${kunci}`] = value)}
                            invalid={Boolean(errors[`terima_${kunci}`])}
                        />

                        {#if berkas[kunci]}
                            <div class="mt-2 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50/60 px-2.5 py-1.5 text-xs">
                                <Icon name="paperclip" size={14} class="shrink-0 text-emerald-600" />
                                <a href={berkas[kunci].url} target="_blank" rel="noopener" class="min-w-0 flex-1 truncate font-medium text-emerald-800 hover:underline" title={`${berkas[kunci].nama} · ${berkas[kunci].diunggah ?? ''} ${berkas[kunci].oleh ? '· ' + berkas[kunci].oleh : ''}`}>
                                    {berkas[kunci].nama}
                                </a>
                                <span class="shrink-0 text-emerald-700/70">{ukuran(berkas[kunci].ukuran)}</span>
                                <label class="shrink-0 cursor-pointer rounded p-1 text-slate-500 hover:bg-white hover:text-brand-600" title={t('Ganti berkas')}>
                                    <Icon name="refresh" size={13} />
                                    <input type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden" onchange={(e) => { unggah(kunci, e.currentTarget.files?.[0]); e.currentTarget.value = ''; }} />
                                </label>
                                <button type="button" class="shrink-0 rounded p-1 text-slate-500 hover:bg-white hover:text-rose-600" title={t('Hapus berkas')} onclick={() => (hapus = { kunci, label })}>
                                    <Icon name="trash" size={13} />
                                </button>
                            </div>
                        {:else}
                            <label class="mt-2 flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-2.5 py-1.5 text-xs text-slate-500 transition hover:border-brand-400 hover:bg-brand-50/40 hover:text-brand-700 {mengunggah[kunci] ? 'pointer-events-none opacity-60' : ''}">
                                <Icon name="upload" size={13} />
                                {mengunggah[kunci] ? t('Mengunggah...') : t('Unggah scan / foto')}
                                <input type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden" onchange={(e) => { unggah(kunci, e.currentTarget.files?.[0]); e.currentTarget.value = ''; }} />
                            </label>
                        {/if}
                        {#if errors[`berkas_${kunci}`]}<p class="mt-1 text-xs text-rose-600">{errors[`berkas_${kunci}`]}</p>{/if}
                    </InputGroup>
                {/each}
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <p class="mb-3 text-sm font-medium text-slate-700">{t('Penitipan Ijazah')}</p>

                <div class="grid gap-3 sm:grid-cols-2">
                    <InputGroup label="Ijazah dititipkan ke LPK?" error={errors.titip_ijazah}>
                        <SelectInput
                            value={data.titip_ijazah ?? ''}
                            options={[
                                { value: 'Ya', label: 'Ya, dititipkan' },
                                { value: 'Tidak', label: 'Tidak, dibawa sendiri' },
                            ]}
                            placeholder="Belum dipilih"
                            onchange={(value) => (data.titip_ijazah = value)}
                            invalid={Boolean(errors.titip_ijazah)}
                        />
                    </InputGroup>

                    <InputGroup label="Tanggal Ijazah Diambil Kembali" error={errors.ambil_ijazah}>
                        <TextInput
                            type="date"
                            value={data.ambil_ijazah ?? ''}
                            oninput={(value) => (data.ambil_ijazah = value)}
                            invalid={Boolean(errors.ambil_ijazah)}
                        />
                    </InputGroup>
                </div>

                {#if data.titip_ijazah === 'Tidak'}
                    <p class="mt-2 text-xs text-sky-700">
                        {t('Ijazah tidak dihitung sebagai syarat lengkap untuk siswa ini.')}
                    </p>
                {/if}
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <InputGroup label="Nomor KTP (NIK)" error={errors.nomor_ktp}>
                    <TextInput
                        value={data.nomor_ktp ?? ''}
                        oninput={(value) => (data.nomor_ktp = value)}
                        invalid={Boolean(errors.nomor_ktp)}
                    />
                </InputGroup>

                <InputGroup label="Nomor KK" error={errors.nomor_kk}>
                    <TextInput
                        value={data.nomor_kk ?? ''}
                        oninput={(value) => (data.nomor_kk = value)}
                        invalid={Boolean(errors.nomor_kk)}
                    />
                </InputGroup>

                <InputGroup label="Nomor Paspor" error={errors.nomor_paspor}>
                    <TextInput
                        value={data.nomor_paspor ?? ''}
                        oninput={(value) => (data.nomor_paspor = value)}
                        invalid={Boolean(errors.nomor_paspor)}
                    />
                </InputGroup>

                <InputGroup label="Paspor Terbit" error={errors.tanggal_terbit_paspor}>
                    <TextInput
                        type="date"
                        value={data.tanggal_terbit_paspor ?? ''}
                        oninput={(value) => (data.tanggal_terbit_paspor = value)}
                        invalid={Boolean(errors.tanggal_terbit_paspor)}
                    />
                </InputGroup>

                <InputGroup label="Paspor Berlaku Sampai" error={errors.tanggal_expired_paspor}>
                    <TextInput
                        type="date"
                        value={data.tanggal_expired_paspor ?? ''}
                        oninput={(value) => (data.tanggal_expired_paspor = value)}
                        invalid={Boolean(errors.tanggal_expired_paspor)}
                    />
                </InputGroup>
            </div>
        {:else}
            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup label="Tempat Lahir" error={errors.tempat_lahir}>
                    <TextInput
                        value={data.tempat_lahir ?? ''}
                        oninput={(value) => (data.tempat_lahir = value)}
                        invalid={Boolean(errors.tempat_lahir)}
                    />
                </InputGroup>

                <InputGroup label="Tanggal Lahir" error={errors.tanggal_lahir} hint="Usia dihitung otomatis.">
                    <TextInput
                        type="date"
                        value={data.tanggal_lahir ?? ''}
                        oninput={(value) => (data.tanggal_lahir = value)}
                        invalid={Boolean(errors.tanggal_lahir)}
                    />
                </InputGroup>

                <InputGroup label="Desa / Kelurahan" error={errors.desa}>
                    <TextInput value={data.desa ?? ''} oninput={(value) => (data.desa = value)} />
                </InputGroup>

                <InputGroup label="Kecamatan" error={errors.kecamatan}>
                    <TextInput value={data.kecamatan ?? ''} oninput={(value) => (data.kecamatan = value)} />
                </InputGroup>

                <InputGroup label="Jenis Sekolah Terakhir" error={errors.jenis_sekolah_akhir}>
                    <SelectInput
                        value={data.jenis_sekolah_akhir ?? ''}
                        options={asOptions(opsi.jenis_sekolah)}
                        placeholder="Belum diisi"
                        onchange={(value) => (data.jenis_sekolah_akhir = value)}
                    />
                </InputGroup>

                <InputGroup label="Jurusan" error={errors.jurusan}>
                    <TextInput value={data.jurusan ?? ''} oninput={(value) => (data.jurusan = value)} />
                </InputGroup>

                <InputGroup label="Nama Ayah" error={errors.nama_ayah}>
                    <TextInput value={data.nama_ayah ?? ''} oninput={(value) => (data.nama_ayah = value)} />
                </InputGroup>

                <InputGroup label="Nama Ibu" error={errors.nama_ibu}>
                    <TextInput value={data.nama_ibu ?? ''} oninput={(value) => (data.nama_ibu = value)} />
                </InputGroup>

                <InputGroup label="Kontak Orang Tua 1" error={errors.no_kontak_ortu_1}>
                    <TextInput
                        value={data.no_kontak_ortu_1 ?? ''}
                        oninput={(value) => (data.no_kontak_ortu_1 = value)}
                    />
                </InputGroup>

                <InputGroup label="Kontak Orang Tua 2" error={errors.no_kontak_ortu_2}>
                    <TextInput
                        value={data.no_kontak_ortu_2 ?? ''}
                        oninput={(value) => (data.no_kontak_ortu_2 = value)}
                    />
                </InputGroup>

                <InputGroup label="Status Perkawinan" error={errors.status_perkawinan}>
                    <SelectInput
                        value={data.status_perkawinan ?? ''}
                        options={asOptions(opsi.status_perkawinan)}
                        placeholder="Belum diisi"
                        onchange={(value) => (data.status_perkawinan = value)}
                    />
                </InputGroup>

                <InputGroup label="Golongan Darah" error={errors.golongan_darah}>
                    <SelectInput
                        value={data.golongan_darah ?? ''}
                        options={asOptions(opsi.golongan_darah)}
                        placeholder="Belum diisi"
                        onchange={(value) => (data.golongan_darah = value)}
                    />
                </InputGroup>

                <InputGroup label="Tinggi Badan (cm)" error={errors.tinggi_badan}>
                    <TextInput
                        type="number"
                        value={data.tinggi_badan ?? ''}
                        oninput={(value) => (data.tinggi_badan = value)}
                        invalid={Boolean(errors.tinggi_badan)}
                    />
                </InputGroup>

                <InputGroup label="Berat Badan (kg)" error={errors.berat_badan}>
                    <TextInput
                        type="number"
                        value={data.berat_badan ?? ''}
                        oninput={(value) => (data.berat_badan = value)}
                        invalid={Boolean(errors.berat_badan)}
                    />
                </InputGroup>
            </div>

            <InputGroup label="Alamat" error={errors.alamat}>
                <textarea
                    rows="2"
                    class="form-input-base"
                    value={data.alamat ?? ''}
                    oninput={(event) => (data.alamat = event.currentTarget.value)}
                ></textarea>
            </InputGroup>

            <InputGroup label="Catatan" error={errors.catatan}>
                <textarea
                    rows="2"
                    class="form-input-base"
                    placeholder={t('Dokumen yang masih kurang, janji pengiriman, dan sebagainya.')}
                    value={data.catatan ?? ''}
                    oninput={(event) => (data.catatan = event.currentTarget.value)}
                ></textarea>
            </InputGroup>
        {/if}
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={tutup}>{t('Tutup')}</AppButton>
        <AppButton loading={processing} disabled={sedangUnggah} onclick={submit}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>

<ConfirmDialog
    show={Boolean(hapus)}
    title="Hapus berkas ini?"
    message={hapus ? t('Berkas :dok milik :nama akan dihapus permanen. Tanggal terima dokumen tidak berubah.', { dok: t(hapus.label), nama: siswa?.nama_calon ?? '' }) : ''}
    confirmLabel="Hapus"
    processing={menghapus}
    onconfirm={hapusBerkas}
    onclose={() => (hapus = null)}
/>
