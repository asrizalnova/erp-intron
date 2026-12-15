<script>
    import { t } from '../../lib/i18n.js';
    let { checked = false, label = null, description = null, disabled = false, onchange = undefined } = $props();
</script>

<button
    type="button"
    role="switch"
    aria-checked={checked}
    {disabled}
    class="flex w-full items-center gap-3 text-left disabled:opacity-60"
    onclick={() => onchange?.(!checked)}
>
    <span
        class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition {checked
            ? 'bg-brand-600'
            : 'bg-slate-300'}"
    >
        <span
            class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition {checked
                ? 'translate-x-4'
                : 'translate-x-0.5'}"
        ></span>
    </span>

    {#if label || description}
        <span>
            <span class="block text-sm font-medium text-slate-700">{t(label)}</span>
            {#if description}
                <span class="block text-xs text-slate-500">{t(description)}</span>
            {/if}
        </span>
    {/if}
</button>
