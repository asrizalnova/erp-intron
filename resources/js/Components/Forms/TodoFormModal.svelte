<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, todo = null, onclose = undefined } = $props();

    let judul = $state('');
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            judul = todo?.judul_tugas ?? '';
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        router.put(
            `/todo/${todo.id}`,
            { judul_tugas: judul },
            {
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

<Modal {show} title="Ubah Judul Tugas" maxWidth="lg" {onclose}>
    <form onsubmit={submit}>
        <InputGroup label="Judul Tugas" error={errors.judul_tugas} required>
            <TextInput
                value={judul}
                oninput={(value) => (judul = value)}
                placeholder="Tulis tugas yang mau dikerjakan..."
                invalid={Boolean(errors.judul_tugas)}
            />
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>{t('Simpan')}</AppButton>
    {/snippet}
</Modal>