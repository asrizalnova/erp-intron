<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import Icon from '../UI/Icon.svelte';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, opsi = {}, onclose = undefined } = $props();

    const barisKosong = () => ({
        nama_item: '',
        merek_material: '',
        harga_satuan: '',
        qty: 1,
        tanggal_penggunaan: '',
    });

    const blankData = () => ({
        nama_proyek: '',
        alasan_pengajuan: '',
        kategori_biaya: '',
        bank: '',
        nama_rekening: '',
        nomor_rekening: '',
        bukti: null,
        items: [barisKosong()],
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(item));

    const kategoriTerpilih = $derived(
        (opsi.kategori ?? []).find((k) => k.nama === data.kategori_biaya) ?? null,
    );

    const total = $derived(
        data.items.reduce(
            (jumlah, b) => jumlah + (Number(b.harga_satuan) || 0) * (Number(b.qty) || 0),
            0,
        ),
    );

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = item
                ? {
                      nama_proyek: item.nama_proyek,
                      alasan_pengajuan: item.alasan_pengajuan,
                      kategori_biaya: item.kategori_biaya,
                      bank: item.bank,
                      nama_rekening: item.nama_rekening,
                      nomor_rekening: item.nomor_rekening,
                      bukti: null,
                      items: (item.items ?? []).map((b) => ({
                          nama_item: b.nama_item,
                          merek_material: b.merek_material ?? '',
                          harga_satuan: b.harga_satuan,
                          qty: b.qty,
                          tanggal_penggunaan: b.tanggal_penggunaan ?? '',
                      })),
                  }
                : {
                      ...blankData(),
                      // Pengajuan baru: isi rekening dari RFA terakhir user ini.
                      bank: opsi.rekening_terakhir?.bank ?? '',
                      nama_rekening: opsi.rekening_terakhir?.nama_rekening ?? '',
                      nomor_rekening: opsi.rekening_terakhir?.nomor_rekening ?? '',
                  };

            if (data.items.length === 0) data.items = [barisKosong()];
        }

        wasOpen = show;
    });

    const tambahBaris = () => {
        data.items = [...data.items, barisKosong()];
    };

    const hapusBaris = (indeks) => {
        // Minimal satu baris harus tetap ada, karena pengajuan tanpa item
        // akan ditolak server dan formnya jadi tidak bisa disubmit sama sekali.
        if (data.items.length <= 1) return;

        data.items = data.items.filter((_, i) => i !== indeks);
    };

    // Error baris datang dari server sebagai "items.0.nama_item".
    const errorBaris = (indeks, kolom) => errors[`items.${indeks}.${kolom}`];

    const submit = (event) => {
        event?.preventDefault();

        const options = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            forceFormData: true,
            onError: (received) => (errors = received),
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        };

        if (isEdit) {
            // POST + _method karena PHP tidak membaca berkas dari request PUT multipart.
            router.post(`/rfa/saya/${item.id}`, { ...data, _method: 'put' }, options);
        } else {
            router.post('/rfa/saya', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Pengajuan RFA' : 'Ajukan RFA Baru'}
    subtitle={isEdit ? item?.form_no : 'Nomor RFA dibuat otomatis setelah disimpan'}
    maxWidth="3xl"
    {onclose}
>
    <form class="space-y-5" onsubmit={submit}>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Nama Proyek / Perihal" error={errors.nama_proyek} required>
                <TextInput
                    value={data.nama_proyek}
                    oninput={(value) => (data.nama_proyek = value)}
                    placeholder="Contoh: Pengadaan ATK kantor November"
                    invalid={Boolean(errors.nama_proyek)}
                />
            </InputGroup>

            <InputGroup
                label="Kategori Biaya"
                error={errors.kategori_biaya}
                hint={kategoriTerpilih
                    ? `${kategoriTerpilih.tipe}${kategoriTerpilih.perlu_lpj ? t(', wajib LPJ setelah dana cair') : t(', tanpa LPJ')}`
                    : 'Menentukan apakah nanti wajib dilaporkan lewat LPJ.'}
                required
            >
                <SelectInput
                    value={data.kategori_biaya}
                    options={(opsi.kategori ?? []).map((k) => ({ value: k.nama, label: `${k.nama} (${k.tipe})` }))}
                    placeholder="Pilih kategori"
                    onchange={(value) => (data.kategori_biaya = value)}
                    invalid={Boolean(errors.kategori_biaya)}
                />
            </InputGroup>
        </div>

        <InputGroup
            label="Alasan Pengajuan"
            error={errors.alasan_pengajuan}
            hint="Jelaskan kebutuhannya, supaya Finance tidak perlu bertanya balik."
            required
        >
            <textarea
                rows="3"
                maxlength="5000"
                class="form-input-base {errors.alasan_pengajuan ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                value={data.alasan_pengajuan}
                oninput={(event) => (data.alasan_pengajuan = event.currentTarget.value)}
            ></textarea>
        </InputGroup>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-medium text-slate-700">{t('Rekening Tujuan Transfer')}</p>
                {#if !isEdit && opsi.rekening_terakhir && (data.bank || data.nama_rekening || data.nomor_rekening)}
                    <span class="flex items-center gap-2 text-xs text-slate-500">
                        {t('Diisi otomatis dari RFA terakhir Anda')}
                        <button
                            type="button"
                            class="font-medium text-brand-600 hover:underline"
                            onclick={() => Object.assign(data, { bank: '', nama_rekening: '', nomor_rekening: '' })}
                        >
                            {t('Kosongkan')}
                        </button>
                    </span>
                {/if}
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <InputGroup label="Bank" error={errors.bank} required>
                    <TextInput
                        value={data.bank}
                        oninput={(value) => (data.bank = value)}
                        placeholder="Contoh: BCA"
                        invalid={Boolean(errors.bank)}
                    />
                </InputGroup>

                <InputGroup label="Nama Rekening" error={errors.nama_rekening} required>
                    <TextInput
                        value={data.nama_rekening}
                        oninput={(value) => (data.nama_rekening = value)}
                        invalid={Boolean(errors.nama_rekening)}
                    />
                </InputGroup>

                <InputGroup label="Nomor Rekening" error={errors.nomor_rekening} required>
                    <TextInput
                        value={data.nomor_rekening}
                        oninput={(value) => (data.nomor_rekening = value)}
                        invalid={Boolean(errors.nomor_rekening)}
                    />
                </InputGroup>
            </div>
        </div>

        <InputGroup
            label="Bukti / Lampiran (opsional)"
            error={errors.bukti}
            hint={item?.bukti_nama
                ? t('Tersimpan: :nama. Pilih berkas baru untuk mengganti.', { nama: item.bukti_nama })
                : t('Boleh dikosongkan. Mis. penawaran, foto barang, atau dokumen pendukung (maks 5 MB).')}
        >
            <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                onchange={(event) => (data.bukti = event.currentTarget.files?.[0] ?? null)}
            />
        </InputGroup>

        <div>
            <div class="mb-2 flex items-center justify-between">
                <p class="text-sm font-medium text-slate-700">{t('Rincian Item')}</p>

                <button
                    type="button"
                    class="flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:border-brand-400 hover:text-brand-600"
                    onclick={tambahBaris}
                >
                    <Icon name="plus" size={14} />
                    {t('Tambah Baris')}
                </button>
            </div>

            {#if errors.items}
                <p class="mb-2 text-xs text-rose-600">{errors.items}</p>
            {/if}

            <div class="space-y-3">
                {#each data.items as baris, i (i)}
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">{t('Baris :n', { n: i + 1 })}</span>

                            <div class="flex items-center gap-3">
                                <span class="text-xs font-medium text-slate-700">
                                    {rupiah((Number(baris.harga_satuan) || 0) * (Number(baris.qty) || 0))}
                                </span>

                                <button
                                    type="button"
                                    class="rounded p-0.5 text-slate-400 transition hover:text-rose-600 disabled:opacity-30"
                                    title={t('Hapus baris')}
                                    disabled={data.items.length <= 1}
                                    onclick={() => hapusBaris(i)}
                                >
                                    <Icon name="trash" size={14} />
                                </button>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <div class="lg:col-span-2">
                                <InputGroup label="Nama Item" error={errorBaris(i, 'nama_item')} required>
                                    <TextInput
                                        value={baris.nama_item}
                                        oninput={(value) => (baris.nama_item = value)}
                                        placeholder="Contoh: Kertas A4 80gsm"
                                        invalid={Boolean(errorBaris(i, 'nama_item'))}
                                    />
                                </InputGroup>
                            </div>

                            <InputGroup label="Merek / Material" error={errorBaris(i, 'merek_material')}>
                                <TextInput
                                    value={baris.merek_material}
                                    oninput={(value) => (baris.merek_material = value)}
                                    invalid={Boolean(errorBaris(i, 'merek_material'))}
                                />
                            </InputGroup>

                            <InputGroup label="Harga Satuan" error={errorBaris(i, 'harga_satuan')} required>
                                <TextInput
                                    type="number"
                                    value={baris.harga_satuan}
                                    oninput={(value) => (baris.harga_satuan = value)}
                                    placeholder="50000"
                                    invalid={Boolean(errorBaris(i, 'harga_satuan'))}
                                />
                            </InputGroup>

                            <InputGroup label="Qty" error={errorBaris(i, 'qty')} required>
                                <TextInput
                                    type="number"
                                    value={baris.qty}
                                    oninput={(value) => (baris.qty = value)}
                                    invalid={Boolean(errorBaris(i, 'qty'))}
                                />
                            </InputGroup>

                            <div class="lg:col-span-2">
                                <InputGroup
                                    label="Tanggal Penggunaan"
                                    error={errorBaris(i, 'tanggal_penggunaan')}
                                    required
                                >
                                    <TextInput
                                        type="date"
                                        value={baris.tanggal_penggunaan}
                                        oninput={(value) => (baris.tanggal_penggunaan = value)}
                                        invalid={Boolean(errorBaris(i, 'tanggal_penggunaan'))}
                                    />
                                </InputGroup>
                            </div>
                        </div>
                    </div>
                {/each}
            </div>

            <div class="mt-3 flex items-center justify-between rounded-xl bg-slate-100 px-4 py-2.5">
                <span class="text-sm font-medium text-slate-700">{t('Total Pengajuan')}</span>
                <span class="text-lg font-semibold text-slate-900">{rupiah(total)}</span>
            </div>
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Ajukan RFA')}
        </AppButton>
    {/snippet}
</Modal>