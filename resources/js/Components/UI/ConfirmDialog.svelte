<script>
    import Modal from './Modal.svelte';
    import AppButton from './AppButton.svelte';
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let {
        show = false,
        title = 'Konfirmasi',
        message = 'Apakah Anda yakin?',
        confirmLabel = 'Ya, lanjutkan',
        cancelLabel = 'Batal',
        variant = 'danger',
        processing = false,
        onconfirm = undefined,
        onclose = undefined,
    } = $props();
</script>

<Modal {show} maxWidth="md" {onclose}>
    <div class="flex gap-4 py-2">
        <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {variant === 'danger'
                ? 'bg-rose-100 text-rose-600'
                : 'bg-amber-100 text-amber-600'}"
        >
            <Icon name="alert" size={20} />
        </span>

        <div>
            <h3 class="text-base font-semibold text-slate-900">{t(title)}</h3>
            <p class="mt-1 text-sm text-slate-600">{t(message)}</p>
        </div>
    </div>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>
            {t(cancelLabel)}
        </AppButton>

        <AppButton {variant} loading={processing} onclick={() => onconfirm?.()}>
            {t(confirmLabel)}
        </AppButton>
    {/snippet}
</Modal>
