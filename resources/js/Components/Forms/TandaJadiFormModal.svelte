<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import Icon from '../UI/Icon.svelte';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    // ubah = true: mengubah input terakhir (item.record_id) yang masih menunggu verifikasi.
    let { show = false, item = null, opsi = {}, ubah = false, onclose = undefined } = $props();

    let jumlah = $state('');
    let tanggal = $state('');
    let berkas = $state(null);
    let input = $state(null);
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const nominalDisarankan = $derived(opsi.nominal_tanda_jadi ?? 0);
    const sisaTagihan = $derived(item?.tagihan?.sisa ?? 0);

    // Peringatan, bukan larangan: nominal transfer boleh berbeda dari nominal
    // Tanda Jadi, misalnya siswa membayar sekaligus dengan Uang Seragam.
    // Kelebihannya otomatis masuk tahap berikutnya.
    const lebihDariSisa = $derived(Number(jumlah) > sisaTagihan && sisaTagihan > 0);

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            berkas = null;
            jumlah = ubah ? String(item?.jumlah ?? '') : nominalDisarankan ? String(nominalDisarankan) : '';
            tanggal = ubah ? (item?.tanggal_transfer_iso ?? '') : (opsi.hari_ini ?? '');

            if (input) input.value = '';
        }

        wasOpen = show;
    });

    const pilihBerkas = (event) => {
        const file = event.currentTarget.files?.[0] ?? null;
        const maksMb = opsi.maks_bukti_mb ?? 6;

        // Cek di browser dulu: berkas yang terlalu besar ditolak server tanpa
        // penjelasan yang jelas, jadi beri tahu sebelum disimpan.
        if (file && file.size > maksMb * 1024 * 1024) {
            berkas = null;
            event.currentTarget.value = '';
            errors = { ...errors, bukti: `Ukuran berkas ${(file.size / 1024 / 1024).toFixed(1)} MB, maksimal ${maksMb} MB. Kecilkan dulu fotonya.` };

            return;
        }

        berkas = file;
        errors = { ...errors, bukti: undefined };
    };

    const submit = (event) => {
        event?.preventDefault();

        // POST + _method karena PHP tidak membaca berkas dari request PUT multipart.
        router.post(
            ubah ? `/marketing/tanda-jadi/input/${item.record_id}` : `/marketing/tanda-jadi/${item.lead_id}`,
            { ...(ubah ? { _method: 'put' } : {}), jumlah, tanggal_transfer: tanggal, bukti: berkas },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => (processing = true),
                onFinish: () => (processing = false),
                onError: (received) => (errors = received),
                onSuccess: () => {
                    errors = {};
                    onclose?.();
                },
            },
        );
    };
</script>

<Modal
    {show}
    title={ubah ? t('Ubah Tanda Jadi') : 'Input Tanda Jadi'}
    subtitle={item ? `${item.nama_calon}${item.batch ? ` — ${item.batch}` : ''}` : ''}
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        {#if item?.tagihan}
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-slate-600">Total tagihan ({item.skema})</span>
                    <span class="font-medium text-slate-800">{rupiah(item.tagihan.total_tagihan)}</span>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-slate-600">Sudah dibayar</span>
                    <span class="text-slate-800">{rupiah(item.tagihan.dibayar)}</span>
                </div>

                <div class="mt-1 flex items-center justify-between border-t border-slate-200 pt-1 font-semibold">
                    <span class="text-slate-700">Sisa</span>
                    <span class="text-slate-900">{rupiah(item.tagihan.sisa)}</span>
                </div>
            </div>
        {/if}

        <InputGroup
            label="Nominal Transfer"
            error={errors.jumlah}
            hint={`Nominal Tanda Jadi yang berlaku ${rupiah(nominalDisarankan)}. Boleh lebih kalau siswa membayar sekaligus; kelebihannya otomatis masuk tahap berikutnya.`}
            required
        >
            <TextInput
                type="rupiah"
                value={jumlah}
                oninput={(value) => (jumlah = value)}
                invalid={Boolean(errors.jumlah)}
            />
        </InputGroup>

        {#if lebihDariSisa}
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
                Nominal ini melebihi sisa tagihan siswa. Kelebihannya tetap dicatat di tahap terakhir,
                tapi pastikan dulu angkanya benar.
            </p>
        {/if}

        <InputGroup label="Tanggal Transfer" error={errors.tanggal_transfer} required>
            <TextInput
                type="date"
                value={tanggal}
                oninput={(value) => (tanggal = value)}
                invalid={Boolean(errors.tanggal_transfer)}
            />
        </InputGroup>

        <InputGroup
            label="Bukti Transfer"
            error={errors.bukti}
            hint={ubah
                ? t('Kosongkan kalau bukti lama tidak diganti.')
                : `Foto (JPG, PNG, WebP) atau PDF, maksimal ${opsi.maks_bukti_mb ?? 6} MB.`}
            required={!ubah}
        >
            <button
                type="button"
                class="flex w-full items-center gap-2 rounded-xl border border-dashed px-3 py-2.5 text-sm transition {errors.bukti
                    ? 'border-rose-400 text-rose-700'
                    : 'border-slate-300 text-slate-600 hover:border-brand-400 hover:text-brand-600'}"
                onclick={() => input?.click()}
            >
                <Icon name={berkas ? 'fileCheck' : 'folder'} size={16} />
                <span class="min-w-0 flex-1 truncate text-left">
                    {berkas ? berkas.name : ubah ? t('Pilih berkas baru untuk mengganti bukti') : 'Pilih berkas bukti transfer'}
                </span>
            </button>

            <input
                bind:this={input}
                type="file"
                class="hidden"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                onchange={pilihBerkas}
            />
        </InputGroup>

        <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            Begitu disimpan, pembayarannya langsung tercatat di Finance dan gerbang Administrasi serta
            Akademik siswa ini terbuka. Finance akan memverifikasi nominal dan buktinya; kalau ditolak,
            pencatatannya otomatis dibatalkan.
        </p>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>Batal</AppButton>
        <AppButton loading={processing} onclick={submit}>{ubah ? t('Simpan Perubahan') : 'Simpan Tanda Jadi'}</AppButton>
    {/snippet}
</Modal>