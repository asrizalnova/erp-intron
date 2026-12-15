<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, sumber = null, onclose = undefined } = $props();

    let nama = $state('');
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(sumber));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            nama = sumber?.nama ?? '';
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
            router.put(`/marketing/sumber/${sumber.id}`, { nama }, options);
        } else {
            router.post('/marketing/sumber', { nama }, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Sumber' : 'Tambah Sumber'}
    subtitle={isEdit
        ? 'Mengganti nama akan ikut memperbarui semua calon siswa yang memakai sumber ini.'
        : 'Pilihan baru ini langsung muncul di form calon siswa.'}
    maxWidth="md"
    {onclose}
>
    <form id="sumber-form" onsubmit={submit}>
        <InputGroup label="Nama Sumber" error={errors.nama} required>
            <TextInput
                value={nama}
                oninput={(value) => (nama = value)}
                placeholder="Contoh: Instagram"
                invalid={Boolean(errors.nama)}
            />
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Sumber')}
        </AppButton>
    {/snippet}
</Modal>
