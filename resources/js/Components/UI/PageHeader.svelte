<script>
    import { t } from '../../lib/i18n.js';
    let { title, description = null, actions } = $props();
</script>

<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{t(title)}</h1>
        {#if description}
            <p class="mt-1 text-sm text-slate-500">{t(description)}</p>
        {/if}
    </div>

    {#if actions}
        <div class="flex flex-wrap items-center gap-2">
            {@render actions()}
        </div>
    {/if}
</div>
