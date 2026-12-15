<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, onclose = undefined } = $props();

    const blankData = () => ({
        nama: '',
        tipe: '',
        perlu_lpj: '',
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(item));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = item
                ? {
                      nama: item.nama ?? '',
                      tipe: item.tipe ?? '',
                      perlu_lpj: item.perlu_lpj ?? '',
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
            router.put(`/rfa/kategori/${item.id}`, data, options);
        } else {
            router.post('/rfa/kategori', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data' : 'Tambah Data'}
    subtitle="Kelola Kategori RFA"
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Nama Kategori" error={errors.nama} required>
            <TextInput
                type="text"
                value={data.nama}
                oninput={(value) => (data.nama = value)}
                invalid={Boolean(errors.nama)}
            />
        </InputGroup>
        <InputGroup label="Tipe" error={errors.tipe} required>
            <SelectInput
                value={data.tipe}
                options={['OPEX', 'CAPEX'].map((o) => ({ value: o, label: o }))}
                placeholder="Pilih tipe"
                onchange={(value) => (data.tipe = value)}
                invalid={Boolean(errors.tipe)}
            />
        </InputGroup>
        <InputGroup label="Wajib LPJ" error={errors.perlu_lpj}>
            <SelectInput
                value={data.perlu_lpj}
                options={['Ya', 'Tidak'].map((o) => ({ value: o, label: o }))}
                placeholder="Pilih wajib lpj"
                onchange={(value) => (data.perlu_lpj = value)}
                invalid={Boolean(errors.perlu_lpj)}
            />
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan')}
        </AppButton>
    {/snippet}
</Modal>
