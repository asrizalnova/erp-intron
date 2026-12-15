<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, onclose = undefined } = $props();

    const blankData = () => ({
        kode: '',
        nama: '',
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
                      kode: item.kode ?? '',
                      nama: item.nama ?? '',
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
            router.put(`/penomoran/kode/${item.id}`, data, options);
        } else {
            router.post('/penomoran/kode', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data' : 'Tambah Data'}
    subtitle="Penomoran Dokumen"
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Kode" error={errors.kode} required>
            <TextInput
                type="text"
                value={data.kode}
                oninput={(value) => (data.kode = value)}
                invalid={Boolean(errors.kode)}
            />
        </InputGroup>
        <InputGroup label="Nama Dokumen" error={errors.nama} required>
            <TextInput
                type="text"
                value={data.nama}
                oninput={(value) => (data.nama = value)}
                invalid={Boolean(errors.nama)}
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
