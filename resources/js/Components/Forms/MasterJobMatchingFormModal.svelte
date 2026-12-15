<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, onclose = undefined } = $props();

    const blankData = () => ({
        kategori: '',
        nilai: '',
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
                      kategori: item.kategori ?? '',
                      nilai: item.nilai ?? '',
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
            router.put(`/job-matching/master/${item.id}`, data, options);
        } else {
            router.post('/job-matching/master', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data' : 'Tambah Data'}
    subtitle="Master Data Job Matching"
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Kategori" error={errors.kategori} required>
            <TextInput
                type="text"
                value={data.kategori}
                oninput={(value) => (data.kategori = value)}
                invalid={Boolean(errors.kategori)}
            />
        </InputGroup>
        <InputGroup label="Nilai" error={errors.nilai} required>
            <TextInput
                type="text"
                value={data.nilai}
                oninput={(value) => (data.nilai = value)}
                invalid={Boolean(errors.nilai)}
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
