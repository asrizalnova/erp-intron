<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, onclose = undefined } = $props();

    const blankData = () => ({
        nama_barang: '',
        satuan: '',
        stok_saat_ini: '',
        stok_minimum: '',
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
                      nama_barang: item.nama_barang ?? '',
                      satuan: item.satuan ?? '',
                      stok_saat_ini: item.stok_saat_ini ?? '',
                      stok_minimum: item.stok_minimum ?? '',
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
            router.put(`/ga/barang/${item.id}`, data, options);
        } else {
            router.post('/ga/barang', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data' : 'Tambah Data'}
    subtitle="Master Barang Inventaris"
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Nama Barang" error={errors.nama_barang} required>
            <TextInput
                type="text"
                value={data.nama_barang}
                oninput={(value) => (data.nama_barang = value)}
                invalid={Boolean(errors.nama_barang)}
            />
        </InputGroup>
        <InputGroup label="Satuan" error={errors.satuan}>
            <TextInput
                type="text"
                value={data.satuan}
                oninput={(value) => (data.satuan = value)}
                invalid={Boolean(errors.satuan)}
            />
        </InputGroup>
        <InputGroup label="Stok Saat Ini" error={errors.stok_saat_ini}>
            <TextInput
                type="number"
                value={data.stok_saat_ini}
                oninput={(value) => (data.stok_saat_ini = value)}
                invalid={Boolean(errors.stok_saat_ini)}
            />
        </InputGroup>
        <InputGroup label="Stok Minimum" error={errors.stok_minimum}>
            <TextInput
                type="number"
                value={data.stok_minimum}
                oninput={(value) => (data.stok_minimum = value)}
                invalid={Boolean(errors.stok_minimum)}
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
