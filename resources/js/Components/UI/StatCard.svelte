<script>
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { label, value, icon = 'info', hint = null, tone = 'brand' } = $props();

    const tones = {
        brand: 'bg-brand-50 text-brand-600',
        green: 'bg-emerald-50 text-emerald-600',
        amber: 'bg-amber-50 text-amber-600',
        sky: 'bg-sky-50 text-sky-600',
        slate: 'bg-slate-100 text-slate-600',
    };

    const toneClass = $derived(tones[tone] ?? tones.brand);
</script>

<div class="card p-4">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-medium text-slate-500">{t(label)}</p>
        <span class="flex h-9 w-9 items-center justify-center rounded-lg {toneClass}">
            <Icon name={icon} size={18} />
        </span>
    </div>

    <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{value}</p>

    {#if hint}
        <p class="mt-1 text-xs text-slate-500">{t(hint)}</p>
    {/if}
</div>
