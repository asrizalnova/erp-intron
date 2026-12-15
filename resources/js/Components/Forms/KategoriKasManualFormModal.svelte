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
        berlaku_untuk: '',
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
                      berlaku_untuk: item.berlaku_untuk ?? '',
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
            router.put(`/finance/kategori-kas/${item.id}`, data, options);
        } else {
            router.post('/finance/kategori-kas', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data' : 'Tambah Data'}
    subtitle="Kelola Kategori Arus Kas"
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
        <InputGroup label="Berlaku Untuk" error={errors.berlaku_untuk} required>
            <SelectInput
                value={data.berlaku_untuk}
                options={['Masuk', 'Keluar', 'Keduanya'].map((o) => ({ value: o, label: o }))}
                placeholder="Pilih berlaku untuk"
                onchange={(value) => (data.berlaku_untuk = value)}
                invalid={Boolean(errors.berlaku_untuk)}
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
