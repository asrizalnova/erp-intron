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
        deskripsi: '',
        poin: '',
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
                      deskripsi: item.deskripsi ?? '',
                      poin: item.poin ?? '',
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
            router.put(`/akademik/master-pelanggaran/${item.id}`, data, options);
        } else {
            router.post('/akademik/master-pelanggaran', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data' : 'Tambah Data'}
    subtitle="Master Pelanggaran"
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Kode" error={errors.kode} required>
            <TextInput
                type="number"
                value={data.kode}
                oninput={(value) => (data.kode = value)}
                invalid={Boolean(errors.kode)}
            />
        </InputGroup>
        <InputGroup label="Deskripsi" error={errors.deskripsi} required>
            <TextInput
                type="text"
                value={data.deskripsi}
                oninput={(value) => (data.deskripsi = value)}
                invalid={Boolean(errors.deskripsi)}
            />
        </InputGroup>
        <InputGroup label="Poin" error={errors.poin} required>
            <TextInput
                type="number"
                value={data.poin}
                oninput={(value) => (data.poin = value)}
                invalid={Boolean(errors.poin)}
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
