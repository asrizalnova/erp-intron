<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { rupiah } from '../../lib/format.js';

    let { show = false, item = null, calon = [], opsi = {}, onclose = undefined } = $props();

    const kosong = () => ({
        lead_id: '',
        tanggal_surat: opsi.hari_ini ?? '',
        batas_bayar: '',
        bank: opsi.bawaan?.bank ?? '',
        nomor_rekening: opsi.bawaan?.nomor_rekening ?? '',
        nama_rekening: opsi.bawaan?.nama_rekening ?? '',
        penandatangan_nama: opsi.bawaan?.penandatangan_nama ?? '',
        penandatangan_jabatan: opsi.bawaan?.penandatangan_jabatan ?? '',
        tembusan: opsi.bawaan?.tembusan ?? '',
        catatan: '',
    });

    let form = $state(kosong());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const mengubah = $derived(Boolean(item));

    const calonOptions = $derived(
        (calon ?? []).map((c) => ({ value: String(c.id), label: c.label })),
    );

    // Rincian ditampilkan apa adanya dari server. Angkanya dihitung ulang di
    // sana dari tangga tagihan siswa, jadi tidak ada perhitungan uang yang
    // dikerjakan di browser.
    const rincian = $derived(item?.rincian ?? []);

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            form = item
                ? {
                      lead_id: String(item.lead_id ?? ''),
                      tanggal_surat: item.tanggal_surat_input ?? '',
                      batas_bayar: item.batas_bayar_input ?? '',
                      bank: item.bank ?? '',
                      nomor_rekening: item.nomor_rekening ?? '',
                      nama_rekening: item.nama_rekening ?? '',
                      penandatangan_nama: item.penandatangan_nama ?? '',
                      penandatangan_jabatan: item.penandatangan_jabatan ?? '',
                      tembusan: item.tembusan ?? '',
                      catatan: item.catatan ?? '',
                  }
                : kosong();
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        const opsiKirim = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => (errors = received),
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        };

        if (mengubah) {
            router.put(`/finance/surat-biaya/${item.id}`, form, opsiKirim);
        } else {
            router.post('/finance/surat-biaya', form, opsiKirim);
        }
    };
</script>

<Modal
    {show}
    title={mengubah ? 'Ubah Draft Surat Biaya' : 'Buat Surat Biaya'}
    subtitle={mengubah ? item.nama_calon : 'Rincian biayanya diambil otomatis dari skema pembayaran siswa.'}
    maxWidth="2xl"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        {#if !mengubah}
            <InputGroup
                label="Siswa"
                error={errors.lead_id}
                hint="Hanya siswa berstatus Lulus Psikotes yang belum punya surat biaya."
                required
            >
                <SelectInput
                    value={form.lead_id}
                    options={calonOptions}
                    placeholder="Pilih siswa..."
                    invalid={Boolean(errors.lead_id)}
                    onchange={(value) => (form.lead_id = value)}
                />
            </InputGroup>

            {#if calonOptions.length === 0}
                <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
                    Semua siswa lulus psikotes sudah punya surat biaya, atau belum ada siswa yang lulus
                    psikotes.
                </p>
            {/if}
        {/if}

        {#if mengubah && rincian.length > 0}
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                <p class="mb-1.5 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    Rincian Biaya ({item.skema})
                </p>

                {#each rincian as r (r.jenis)}
                    <div class="flex items-center justify-between py-0.5">
                        <span class="text-slate-600">{r.jenis}</span>
                        <span class="text-slate-800">{rupiah(r.jumlah)}</span>
                    </div>
                {/each}

                <div class="mt-1 flex items-center justify-between border-t border-slate-200 pt-1 font-semibold">
                    <span class="text-slate-700">Total</span>
                    <span class="text-slate-900">{rupiah(item.total_biaya)}</span>
                </div>
            </div>
        {/if}

        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Tanggal Surat" error={errors.tanggal_surat} required>
                <TextInput
                    type="date"
                    value={form.tanggal_surat}
                    oninput={(value) => (form.tanggal_surat = value)}
                    invalid={Boolean(errors.tanggal_surat)}
                />
            </InputGroup>

            <InputGroup
                label="Batas Pembayaran"
                error={errors.batas_bayar}
                hint="Boleh dikosongkan kalau surat tidak memakai tenggat."
            >
                <TextInput
                    type="date"
                    value={form.batas_bayar}
                    oninput={(value) => (form.batas_bayar = value)}
                    invalid={Boolean(errors.batas_bayar)}
                />
            </InputGroup>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <p class="mb-3 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                Rekening Pembayaran
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup label="Bank" error={errors.bank}>
                    <TextInput
                        value={form.bank}
                        oninput={(value) => (form.bank = value)}
                        invalid={Boolean(errors.bank)}
                    />
                </InputGroup>

                <InputGroup label="Nomor Rekening" error={errors.nomor_rekening}>
                    <TextInput
                        value={form.nomor_rekening}
                        oninput={(value) => (form.nomor_rekening = value)}
                        invalid={Boolean(errors.nomor_rekening)}
                    />
                </InputGroup>

                <div class="sm:col-span-2">
                    <InputGroup label="Atas Nama" error={errors.nama_rekening}>
                        <TextInput
                            value={form.nama_rekening}
                            oninput={(value) => (form.nama_rekening = value)}
                            invalid={Boolean(errors.nama_rekening)}
                        />
                    </InputGroup>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <p class="mb-3 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                Penandatangan
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup label="Nama" error={errors.penandatangan_nama}>
                    <TextInput
                        value={form.penandatangan_nama}
                        oninput={(value) => (form.penandatangan_nama = value)}
                        invalid={Boolean(errors.penandatangan_nama)}
                    />
                </InputGroup>

                <InputGroup label="Jabatan" error={errors.penandatangan_jabatan}>
                    <TextInput
                        value={form.penandatangan_jabatan}
                        oninput={(value) => (form.penandatangan_jabatan = value)}
                        invalid={Boolean(errors.penandatangan_jabatan)}
                    />
                </InputGroup>
            </div>
        </div>

        <InputGroup label="Tembusan" error={errors.tembusan}>
            <TextInput
                value={form.tembusan}
                oninput={(value) => (form.tembusan = value)}
                invalid={Boolean(errors.tembusan)}
            />
        </InputGroup>

        <InputGroup
            label="Catatan Tambahan"
            error={errors.catatan}
            hint="Muncul sebagai paragraf tambahan di surat. Boleh dikosongkan."
        >
            <textarea
                rows="3"
                maxlength="2000"
                class="form-input-base {errors.catatan ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                value={form.catatan}
                oninput={(event) => (form.catatan = event.currentTarget.value)}
            ></textarea>
        </InputGroup>

        <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            Surat disimpan sebagai draft dulu dan belum punya nomor. Nomor resmi baru terbit saat kamu
            menekan Terbitkan, dan setelah itu isinya tidak bisa diubah lagi.
        </p>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>Batal</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {mengubah ? 'Simpan Draft' : 'Simpan Draft'}
        </AppButton>
    {/snippet}
</Modal>