<script>
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { icon = 'folder', title = 'Belum ada data', description = null, children } = $props();
</script>

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <Icon name={icon} size={22} />
    </span>

    <p class="text-sm font-semibold text-slate-800">{t(title)}</p>

    {#if description}
        <p class="mt-1 max-w-sm text-sm text-slate-500">{t(description)}</p>
    {/if}

    {#if children}
        <div class="mt-4">{@render children()}</div>
    {/if}
</div>
