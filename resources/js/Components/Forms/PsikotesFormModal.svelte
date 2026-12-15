<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, lead = null, psikotes = null, opsi = {}, onclose = undefined } = $props();

    const hariIni = () => new Date().toISOString().slice(0, 10);

    const blankData = () => ({ hasil: '', tanggal_psikotes: hariIni(), catatan: '' });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(psikotes));
    const nama = $derived(psikotes?.nama_calon ?? lead?.nama_calon ?? '');

    const asOptions = (list = []) => list.map((item) => ({ value: item, label: item }));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = psikotes
                ? {
                      hasil: psikotes.hasil ?? '',
                      tanggal_psikotes: psikotes.tanggal_psikotes ?? hariIni(),
                      catatan: psikotes.catatan ?? '',
                  }
                : blankData();
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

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
            router.put(`/hr/psikotes/${psikotes.id}`, data, options);
        } else {
            router.post(`/hr/psikotes/${lead.id}`, data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Koreksi Hasil Psikotes' : 'Catat Hasil Psikotes'}
    subtitle={nama}
    maxWidth="lg"
    {onclose}
>
    <form id="psikotes-form" class="space-y-5" onsubmit={submit}>
        <!-- Konsekuensi pilihan ditulis terang-terangan, karena menyimpan
             form ini langsung mengubah status calon siswa di Marketing. -->
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
            {t('Menyimpan hasil ini otomatis mengubah status calon siswa: Lulus jadi "Lulus Psikotes", Tidak Lulus jadi "Tidak Lanjut".')}
        </div>

        <InputGroup label="Hasil Psikotes" error={errors.hasil} required>
            <SelectInput
                value={data.hasil}
                options={asOptions(opsi.hasil)}
                placeholder="Pilih hasil"
                onchange={(value) => (data.hasil = value)}
                invalid={Boolean(errors.hasil)}
            />
        </InputGroup>

        <InputGroup label="Tanggal Psikotes" error={errors.tanggal_psikotes}>
            <TextInput
                type="date"
                value={data.tanggal_psikotes}
                oninput={(value) => (data.tanggal_psikotes = value)}
                invalid={Boolean(errors.tanggal_psikotes)}
            />
        </InputGroup>

        <InputGroup label="Catatan" error={errors.catatan}>
            <textarea
                rows="3"
                class="form-input-base {errors.catatan ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                placeholder={t('Catatan hasil wawancara, kesan, atau alasan tidak lulus.')}
                value={data.catatan}
                oninput={(event) => (data.catatan = event.currentTarget.value)}
            ></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Hasil')}
        </AppButton>
    {/snippet}
</Modal>
