<script>
    import { fade, fly } from 'svelte/transition';
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let {
        show = false,
        title = null,
        subtitle = null,
        maxWidth = 'xl',
        closeable = true,
        onclose = undefined,
        children,
        footer,
    } = $props();

    const widths = {
        sm: 'sm:max-w-sm',
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
        '3xl': 'sm:max-w-3xl',
        '4xl': 'sm:max-w-4xl',
        '5xl': 'sm:max-w-5xl',
        '6xl': 'sm:max-w-6xl',
    };

    const width = $derived(widths[maxWidth] ?? widths.xl);

    const close = () => {
        if (closeable) {
            onclose?.();
        }
    };

    // Kunci scroll halaman dan dukung tombol Escape selama modal terbuka.
    $effect(() => {
        if (!show) {
            return;
        }

        const onKeydown = (event) => {
            if (event.key === 'Escape') {
                close();
            }
        };

        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeydown);

        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeydown);
        };
    });
</script>

{#if show}
    <div class="fixed inset-0 z-50 overflow-y-auto" transition:fade={{ duration: 150 }}>
        <button
            type="button"
            aria-label={t('Tutup')}
            class="fixed inset-0 h-full w-full cursor-default bg-slate-900/50 backdrop-blur-sm"
            onclick={close}
        ></button>

        <div class="flex min-h-full items-end justify-center p-0 sm:items-center sm:p-6">
            <div
                class="relative w-full rounded-t-2xl bg-white shadow-xl sm:rounded-2xl {width}"
                transition:fly={{ y: 12, duration: 180 }}
            >
                {#if title}
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">{t(title)}</h2>
                            {#if subtitle}
                                <p class="mt-0.5 text-sm text-slate-500">{t(subtitle)}</p>
                            {/if}
                        </div>

                        {#if closeable}
                            <button
                                type="button"
                                aria-label={t('Tutup')}
                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                                onclick={close}
                            >
                                <Icon name="close" size={18} />
                            </button>
                        {/if}
                    </div>
                {/if}

                <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
                    {@render children?.()}
                </div>

                {#if footer}
                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-4">
                        {@render footer()}
                    </div>
                {/if}
            </div>
        </div>
    </div>
{/if}
