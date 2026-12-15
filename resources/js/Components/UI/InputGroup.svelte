<script>
    import { t } from '../../lib/i18n.js';
    let { label = null, error = null, hint = null, required = false, inputId = null, children } = $props();
</script>

<div>
    {#if label}
        <label for={inputId} class="mb-1.5 block text-sm font-medium text-slate-700">
            {t(label)}
            {#if required}<span class="text-rose-500">*</span>{/if}
        </label>
    {/if}

    {@render children?.()}

    {#if error}
        <p class="mt-1.5 text-xs font-medium text-rose-600">{error}</p>
    {:else if hint}
        <p class="mt-1.5 text-xs text-slate-500">{t(hint)}</p>
    {/if}
</div>
