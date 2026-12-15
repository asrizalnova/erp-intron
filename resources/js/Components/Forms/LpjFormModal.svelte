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

    let { show = false, item = null, rfaSiap = [], opsi = {}, onclose = undefined } = $props();

    const barisKosong = () => ({
        id: null,
        keterangan: '',
        nominal: '',
        tanggal_penggunaan: '',
        jenis: 'Pengeluaran',
        nomor_invoice: '',
        bukti: null,
        bukti_nama: '',
    });

    const blankData = () => ({
        rfa_pengajuan_id: '',
        items: [barisKosong()],
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(item));

    const rfaTerpilih = $derived(
        isEdit
            ? item?.rfa ?? null
            : rfaSiap.find((r) => String(r.id) === String(data.rfa_pengajuan_id)) ?? null,
    );

    const danaCair = $derived(rfaTerpilih?.dana_cair ?? rfaTerpilih?.total ?? 0);

    const totalPengeluaran = $derived(
        data.items
            .filter((b) => b.jenis !== 'Pengembalian')
            .reduce((jumlah, b) => jumlah + (Number(b.nominal) || 0), 0),
    );

    const totalPengembalian = $derived(
        data.items
            .filter((b) => b.jenis === 'Pengembalian')
            .reduce((jumlah, b) => jumlah + (Number(b.nominal) || 0), 0),
    );

    const selisih = $derived(danaCair - totalPengeluaran - totalPengembalian);

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = item
                ? {
                      rfa_pengajuan_id: item.rfa?.id ?? '',
                      items: (item.items ?? []).map((b) => ({
                          id: b.id,
                          keterangan: b.keterangan,
                          nominal: b.nominal,
                          tanggal_penggunaan: b.tanggal_penggunaan ?? '',
                          jenis: b.jenis,
                          nomor_invoice: b.nomor_invoice ?? '',
                          bukti: null,
                          bukti_nama: b.punya_bukti ? b.bukti_nama : '',
                      })),
                  }
                : {
                      ...blankData(),
                      // Kalau cuma ada satu RFA yang bisa dilaporkan, langsung terpilih.
                      rfa_pengajuan_id: rfaSiap.length === 1 ? rfaSiap[0].id : '',
                  };

            if (data.items.length === 0) data.items = [barisKosong()];
        }

        wasOpen = show;
    });

    const tambahBaris = () => {
        data.items = [...data.items, barisKosong()];
    };

    const hapusBaris = (indeks) => {
        // Minimal satu baris harus tetap ada, karena laporan tanpa baris
        // akan ditolak server dan formnya jadi tidak bisa disubmit.
        if (data.items.length <= 1) return;

        data.items = data.items.filter((_, i) => i !== indeks);
    };

    const errorBaris = (indeks, kolom) => errors[`items.${indeks}.${kolom}`];

    const submit = (event) => {
        event?.preventDefault();

        const options = {
            preserveScroll: true,
            forceFormData: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => (errors = received),
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        };

        if (isEdit) {
            // rfa_pengajuan_id sengaja tidak ikut dikirim: RFA-nya sudah
            // menempel dan server menolak kalau dicoba dipindah.
            // POST + _method karena PHP tidak membaca berkas dari request PUT multipart.
            router.post(`/lpj/saya/${item.id}`, { _method: 'put', items: data.items }, options);
        } else {
            router.post('/lpj/saya', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Revisi Laporan LPJ' : 'Buat Laporan LPJ'}
    subtitle={rfaTerpilih ? `${rfaTerpilih.form_no} — ${rfaTerpilih.nama_proyek}` : 'Pilih RFA yang dananya sudah cair'}
    maxWidth="3xl"
    {onclose}
>
    <form class="space-y-5" onsubmit={submit}>
        {#if !isEdit}
            <InputGroup
                label="RFA yang Dilaporkan"
                error={errors.rfa_pengajuan_id}
                hint="Hanya RFA milikmu yang dananya sudah cair dan belum punya laporan."
                required
            >
                <SelectInput
                    value={data.rfa_pengajuan_id}
                    options={rfaSiap.map((r) => ({
                        value: r.id,
                        label: `${r.form_no} — ${r.nama_proyek} (${rupiah(r.total)})`,
                    }))}
                    placeholder="Pilih RFA"
                    onchange={(value) => (data.rfa_pengajuan_id = value)}
                    invalid={Boolean(errors.rfa_pengajuan_id)}
                />
            </InputGroup>
        {:else if item?.ditolak}
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
                {t('Laporan ini dikembalikan Finance. Perbaiki yang diminta, lalu simpan untuk mengajukannya ulang. Bukti dan nomor invoice pada baris yang kamu pertahankan tidak akan hilang.')}
            </p>
        {/if}

        <div>
            <div class="mb-2 flex items-center justify-between">
                <p class="text-sm font-medium text-slate-700">{t('Rincian Penggunaan')}</p>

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
                {#each data.items as baris, i (baris)}
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">
                                {t('Baris :n', { n: i + 1 })}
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

                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <div class="lg:col-span-2">
                                <InputGroup label="Keterangan" error={errorBaris(i, 'keterangan')} required>
                                    <TextInput
                                        value={baris.keterangan}
                                        oninput={(value) => (baris.keterangan = value)}
                                        placeholder="Contoh: Cetak brosur 500 lembar"
                                        invalid={Boolean(errorBaris(i, 'keterangan'))}
                                    />
                                </InputGroup>
                            </div>

                            <InputGroup label="Jenis" error={errorBaris(i, 'jenis')} required>
                                <SelectInput
                                    value={baris.jenis}
                                    options={(opsi.jenis ?? []).map((j) => ({ value: j, label: j }))}
                                    onchange={(value) => (baris.jenis = value)}
                                    invalid={Boolean(errorBaris(i, 'jenis'))}
                                />
                            </InputGroup>

                            <InputGroup label="Nominal" error={errorBaris(i, 'nominal')} required>
                                <TextInput
                                    type="number"
                                    value={baris.nominal}
                                    oninput={(value) => (baris.nominal = value)}
                                    placeholder="150000"
                                    invalid={Boolean(errorBaris(i, 'nominal'))}
                                />
                            </InputGroup>

                            <InputGroup label="Tanggal" error={errorBaris(i, 'tanggal_penggunaan')}>
                                <TextInput
                                    type="date"
                                    value={baris.tanggal_penggunaan}
                                    oninput={(value) => (baris.tanggal_penggunaan = value)}
                                    invalid={Boolean(errorBaris(i, 'tanggal_penggunaan'))}
                                />
                            </InputGroup>

                            <div class="lg:col-span-2">
                                <InputGroup
                                    label="Nomor Invoice"
                                    error={errorBaris(i, 'nomor_invoice')}
                                    hint="Opsional."
                                >
                                    <TextInput
                                        value={baris.nomor_invoice}
                                        oninput={(value) => (baris.nomor_invoice = value)}
                                        placeholder="Contoh: INV/2026/11/0421"
                                        invalid={Boolean(errorBaris(i, 'nomor_invoice'))}
                                    />
                                </InputGroup>
                            </div>

                            <div class="lg:col-span-3">
                                <InputGroup
                                    label="Bukti"
                                    error={errorBaris(i, 'bukti')}
                                    hint={baris.bukti_nama
                                        ? t('Tersimpan: :nama. Pilih berkas baru untuk mengganti.', { nama: baris.bukti_nama })
                                        : 'Opsional. PDF, gambar, Word, atau Excel, maks 5 MB.'}
                                >
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                                        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                                        onchange={(event) => (baris.bukti = event.currentTarget.files?.[0] ?? null)}
                                    />
                                </InputGroup>
                            </div>
                        </div>
                    </div>
                {/each}
            </div>

            <div class="mt-3 space-y-1 rounded-xl bg-slate-100 px-4 py-3 text-sm">
                <div class="flex items-center justify-between text-slate-600">
                    <span>{t('Dana cair')}</span>
                    <span>{rfaTerpilih ? rupiah(danaCair) : '—'}</span>
                </div>

                <div class="flex items-center justify-between text-slate-600">
                    <span>{t('Total pengeluaran')}</span>
                    <span>{rupiah(totalPengeluaran)}</span>
                </div>

                <div class="flex items-center justify-between text-slate-600">
                    <span>{t('Dikembalikan')}</span>
                    <span>{rupiah(totalPengembalian)}</span>
                </div>

                {#if rfaTerpilih}
                    <div class="flex items-center justify-between border-t border-slate-300 pt-1 font-semibold {Math.abs(selisih) < 0.01 ? 'text-emerald-700' : 'text-amber-700'}">
                        <span>{t('Selisih')}</span>
                        <span>{rupiah(selisih)}</span>
                    </div>

                    <p class="text-xs {Math.abs(selisih) < 0.01 ? 'text-emerald-700' : 'text-amber-700'}">
                        {#if Math.abs(selisih) < 0.01}
                            {t('Seluruh dana sudah dipertanggungjawabkan.')}
                        {:else if selisih > 0}
                            {t('Masih ada :jumlah yang belum dilaporkan.', { jumlah: rupiah(selisih) })}
                        {:else}
                            {t('Laporan melebihi dana cair sebesar :jumlah.', { jumlah: rupiah(-selisih) })}
                        {/if}
                    </p>
                {:else}
                    <p class="border-t border-slate-300 pt-1 text-xs text-slate-500">
                        {t('Pilih RFA dulu untuk menghitung selisih.')}
                    </p>
                {/if}
            </div>

            <p class="mt-2 text-xs text-slate-500">
                {t('Selisih nol berarti seluruh dana sudah dipertanggungjawabkan. Kalau ada sisa yang dikirim balik ke rekening perusahaan, catat sebagai baris Pengembalian, bukan Pengeluaran. Bukti bisa dilampirkan di sini atau nanti dari detail laporan.')}
            </p>
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? (item?.ditolak ? t('Simpan & Ajukan Ulang') : t('Simpan Perubahan')) : t('Ajukan LPJ')}
        </AppButton>
    {/snippet}
</Modal>