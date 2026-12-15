<script>
    import { inertia, page, router } from '@inertiajs/svelte';
    import { fly } from 'svelte/transition';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { ontoggle = undefined } = $props();

    const user = $derived($page.props?.auth?.user ?? null);

    let dropdownOpen = $state(false);
    let dropdownEl;

    // Tutup dropdown saat klik di luar area dropdown.
    $effect(() => {
        if (!dropdownOpen) {
            return;
        }

        const onDocumentClick = (event) => {
            if (dropdownEl && !dropdownEl.contains(event.target)) {
                dropdownOpen = false;
            }
        };

        document.addEventListener('click', onDocumentClick);

        return () => document.removeEventListener('click', onDocumentClick);
    });

    const logout = () => {
        dropdownOpen = false;
        router.post('/logout');
    };
</script>

<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
    <button
        type="button"
        aria-label={t('Buka menu')}
        class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 lg:hidden"
        onclick={() => ontoggle?.()}
    >
        <Icon name="menu" size={20} />
    </button>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-slate-500">
            {user?.division?.name ? t('Divisi :nama', { nama: user.division.name }) : t('Sistem Internal')}
        </p>
    </div>

    <div class="relative" bind:this={dropdownEl}>
        <button
            type="button"
            class="flex items-center gap-2.5 rounded-lg py-1.5 pr-2 pl-1.5 transition hover:bg-slate-100"
            onclick={() => (dropdownOpen = !dropdownOpen)}
        >
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">
                {user?.initials ?? ''}
            </span>

            <span class="hidden text-left sm:block">
                <span class="block max-w-[11rem] truncate text-sm font-medium text-slate-800">{user?.name ?? ''}</span>
                <span class="block text-xs text-slate-500">{user?.role?.name ?? t('Tanpa role')}</span>
            </span>

            <Icon name="chevronDown" size={15} class="text-slate-400" />
        </button>

        {#if dropdownOpen}
            <div
                class="absolute right-0 mt-2 w-60 origin-top-right overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg"
                transition:fly={{ y: -6, duration: 140 }}
            >
                <div class="border-b border-slate-100 px-4 py-3">
                    <p class="truncate text-sm font-semibold text-slate-900">{user?.name ?? ''}</p>
                    <p class="truncate text-xs text-slate-500">{user?.email ?? ''}</p>
                </div>

                <div class="p-1.5">
                    <a
                        href="/profil"
                        use:inertia
                        class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-slate-100"
                        onclick={() => (dropdownOpen = false)}
                    >
                        <Icon name="user" size={17} class="text-slate-400" />
                        {t('Profil Saya')}
                    </a>

                    <button
                        type="button"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 transition hover:bg-rose-50"
                        onclick={logout}
                    >
                        <Icon name="logout" size={17} />
                        {t('Keluar')}
                    </button>
                </div>
            </div>
        {/if}
    </div>
</header>
