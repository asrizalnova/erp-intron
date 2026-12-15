<script>
    import { inertia } from '@inertiajs/svelte';
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let {
        variant = 'primary',
        size = 'md',
        icon = null,
        type = 'button',
        href = null,
        disabled = false,
        loading = false,
        block = false,
        title = undefined,
        onclick = undefined,
        class: className = '',
        children,
    } = $props();

    const variants = {
        primary: 'bg-brand-600 text-white shadow-sm hover:bg-brand-700 focus-visible:outline-brand-600',
        secondary: 'border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 focus-visible:outline-slate-400',
        danger: 'bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:outline-rose-600',
        warning: 'bg-amber-500 text-white shadow-sm hover:bg-amber-600 focus-visible:outline-amber-500',
        ghost: 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-slate-400',
        subtle: 'bg-brand-50 text-brand-700 hover:bg-brand-100 focus-visible:outline-brand-500',
    };

    const sizes = {
        sm: 'gap-1.5 px-2.5 py-1.5 text-xs',
        md: 'gap-2 px-3.5 py-2 text-sm',
    };

    const iconSize = $derived(size === 'sm' ? 15 : 17);

    const classes = $derived(
        [
            'inline-flex items-center justify-center rounded-lg font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60',
            variants[variant] ?? variants.primary,
            sizes[size] ?? sizes.md,
            block ? 'w-full' : '',
            className,
        ].join(' '),
    );
</script>

{#if href}
    <a {href} use:inertia class={classes} title={title ? t(title) : title}>
        {#if icon}
            <Icon name={icon} size={iconSize} />
        {/if}
        {@render children?.()}
    </a>
{:else}
    <button {type} class={classes} disabled={disabled || loading} title={title ? t(title) : title} {onclick}>
        {#if loading}
            <Icon name="refresh" size={iconSize} class="animate-spin" />
        {:else if icon}
            <Icon name={icon} size={iconSize} />
        {/if}
        {@render children?.()}
    </button>
{/if}
