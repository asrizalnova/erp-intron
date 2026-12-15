<script>
    import { inertia } from '@inertiajs/svelte';
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { paginator } = $props();

    const links = $derived(paginator?.links ?? []);
    const pages = $derived(links.slice(1, -1));
    const previous = $derived(links[0] ?? null);
    const next = $derived(links[links.length - 1] ?? null);

    const base = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-2.5 text-sm font-medium transition';
    const enabled = 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50';
    const disabled = 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300';

    const options = { preserveScroll: true, preserveState: true };
</script>

{#if paginator?.total > 0}
    <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">
            {t('Menampilkan :dari–:sampai dari :total data', { dari: paginator.from, sampai: paginator.to, total: paginator.total })}
        </p>

        {#if paginator.last_page > 1}
            <nav class="flex flex-wrap items-center gap-1">
                {#if previous?.url}
                    <a href={previous.url} use:inertia={options} class="{base} {enabled}" aria-label={t('Halaman sebelumnya')}>
                        <Icon name="chevronLeft" size={16} />
                    </a>
                {:else}
                    <span class="{base} {disabled}"><Icon name="chevronLeft" size={16} /></span>
                {/if}

                {#each pages as link, index (index)}
                    {#if link.active}
                        <span class="{base} border-brand-600 bg-brand-600 text-white">{link.label}</span>
                    {:else if link.url}
                        <a href={link.url} use:inertia={options} class="{base} {enabled}">{link.label}</a>
                    {:else}
                        <span class="{base} border-transparent bg-transparent text-slate-400">{link.label}</span>
                    {/if}
                {/each}

                {#if next?.url}
                    <a href={next.url} use:inertia={options} class="{base} {enabled}" aria-label={t('Halaman berikutnya')}>
                        <Icon name="chevronRight" size={16} />
                    </a>
                {:else}
                    <span class="{base} {disabled}"><Icon name="chevronRight" size={16} /></span>
                {/if}
            </nav>
        {/if}
    </div>
{/if}
