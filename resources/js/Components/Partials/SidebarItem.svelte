
<script>
    import { inertia, page } from '@inertiajs/svelte';
    import Icon from '../UI/Icon.svelte';
    import SidebarItem from './SidebarItem.svelte';
    import { t } from '../../lib/i18n.js';

    let {
        item,
        onnavigate = undefined,
        isSuperAdmin = false,
        collapsed = false,
        sekat = false // menu tanpa grup yang muncul setelah sebuah grup
    } = $props();

    const pathOf = (url) => {
        try {
            return new URL(url, 'http://localhost').pathname;
        } catch {
            return url;
        }
    };

    const isActive = (node, path) => {
        if (!node.url) return false;

        const target = pathOf(node.url);

        return path === target || path.startsWith(`${target}/`);
    };

    const hasActiveChild = (node, path) =>
        (node.children ?? []).some(
            (child) =>
                isActive(child, path) ||
                hasActiveChild(child, path)
        );

    const currentPath = $derived($page.url.split('?')[0]);
    const nama = $derived(t(item.name));
    const children = $derived(item.children ?? []);
    const active = $derived(isActive(item, currentPath));
    const badge = $derived(item.badge ?? 0);
    const teksBadge = $derived(badge > 99 ? '99+' : String(badge));
    const judulBadge = $derived(t(':n data belum diproses', { n: badge }));

    let open = $state(false);

    // Otomatis buka dropdown superadmin jika submenu sedang aktif.
    $effect(() => {
        if (hasActiveChild(item, currentPath)) {
            open = true;
        }
    });

    const baseClass =
        'group flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition';

    const idleClass =
        'text-slate-300 hover:bg-white/5 hover:text-white';

    const activeClass =
        'bg-brand-600/90 text-white shadow-sm';
</script>

{#if children.length > 0 && isSuperAdmin}
    <li>
        <button
            type="button"
            title={collapsed ? nama : undefined}
            aria-expanded={open}
            class="relative {baseClass} {idleClass} {collapsed ? 'justify-center px-2' : ''}"
            onclick={() => (open = !open)}
        >
            {#if item.icon}
                <Icon name={item.icon} size={18} />
            {/if}

            {#if collapsed && badge > 0 && !open}
                <span class="absolute top-1 right-1 h-2 w-2 rounded-full bg-rose-500" title={judulBadge}></span>
            {/if}

            {#if !collapsed}
                <span class="flex-1 text-left truncate">
                    {nama}
                </span>

                {#if badge > 0 && !open}
                    <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-white" title={judulBadge}>{teksBadge}</span>
                {/if}

                <Icon
                    name="chevronDown"
                    size={15}
                    class="transition-transform {open ? 'rotate-180' : ''}"
                />
            {/if}
        </button>

        {#if open}
            <ul class="{collapsed ? 'mt-1 space-y-1' : 'mt-1 ml-4 space-y-1 border-l border-white/10 pl-3'}">
                {#each children as child (child.id)}
                    <SidebarItem
                        item={child}
                        {onnavigate}
                        {isSuperAdmin}
                        {collapsed}
                    />
                {/each}
            </ul>
        {/if}
    </li>

{:else if children.length > 0}
    <!-- Role biasa: grup tidak dilipat, tapi diberi judul & sekat supaya tidak bercampur. -->
    <li class="pt-3 first:pt-0">
        {#if collapsed}
            <div class="mx-2 mb-2 border-t border-white/10" title={nama}></div>
        {:else}
            <div class="mb-1.5 flex items-center gap-2 border-t border-white/10 px-3 pt-3">
                {#if item.icon}
                    <Icon name={item.icon} size={13} class="text-slate-500" />
                {/if}
                <span class="truncate text-[11px] font-semibold tracking-wider text-slate-500 uppercase">{nama}</span>
            </div>
        {/if}

        <ul class="space-y-1">
            {#each children as child (child.id)}
                <SidebarItem
                    item={child}
                    {onnavigate}
                    {isSuperAdmin}
                    {collapsed}
                />
            {/each}
        </ul>
    </li>

{:else if item.url}
    {#if sekat}
        <li class="pt-3" aria-hidden="true">
            {#if collapsed}
                <div class="mx-2 border-t border-white/10"></div>
            {:else}
                <div class="border-t border-white/10 px-3 pt-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">{t('Lainnya')}</div>
            {/if}
        </li>
    {/if}
    <li>
        <a
            href={item.url}
            use:inertia
            title={collapsed ? nama : undefined}
            class="relative {baseClass} {active ? activeClass : idleClass} {collapsed ? 'justify-center px-2' : ''}"
            onclick={() => onnavigate?.()}
        >
            {#if item.icon}
                <Icon name={item.icon} size={18} />
            {/if}

            {#if collapsed && badge > 0}
                <span class="absolute top-0.5 right-0.5 min-w-4 rounded-full bg-rose-500 px-1 text-center text-[9px] leading-4 font-semibold text-white" title={judulBadge}>{teksBadge}</span>
            {/if}

            {#if !collapsed}
                <span class="flex-1 truncate">{nama}</span>

                {#if badge > 0}
                    <span
                        class="min-w-5 rounded-full px-1.5 py-0.5 text-center text-[10px] leading-none font-semibold {active ? 'bg-white text-brand-700' : 'bg-rose-500 text-white'}"
                        title={judulBadge}
                        aria-label={judulBadge}>{teksBadge}</span
                    >
                {/if}
            {/if}
        </a>
    </li>
{/if}
