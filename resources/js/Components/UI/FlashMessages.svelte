<script>
    import { page } from '@inertiajs/svelte';
    import { fly } from 'svelte/transition';
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    const styles = {
        success: {
            wrapper: 'border-emerald-200 bg-emerald-50 text-emerald-800',
            icon: 'check',
            iconClass: 'bg-emerald-100 text-emerald-600',
        },
        error: {
            wrapper: 'border-rose-200 bg-rose-50 text-rose-800',
            icon: 'alert',
            iconClass: 'bg-rose-100 text-rose-600',
        },
        warning: {
            wrapper: 'border-amber-200 bg-amber-50 text-amber-900',
            icon: 'info',
            iconClass: 'bg-amber-100 text-amber-600',
        },
    };

    let toasts = $state([]);
    let counter = 0;
    let lastFlash;

    const remove = (id) => {
        toasts = toasts.filter((toast) => toast.id !== id);
    };

    const push = (type, message) => {
        const id = ++counter;

        toasts = [...toasts, { id, type, message }];

        // Pesan warning (misalnya hasil reset password) dibiarkan sampai ditutup manual.
        if (type !== 'warning') {
            setTimeout(() => remove(id), 5000);
        }
    };

    $effect(() => {
        const flash = $page.props?.flash;

        if (!flash || flash === lastFlash) {
            return;
        }

        lastFlash = flash;

        for (const type of ['success', 'error', 'warning']) {
            if (flash[type]) {
                push(type, flash[type]);
            }
        }
    });
</script>

<div class="pointer-events-none fixed inset-x-0 top-4 z-60 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6">
    {#each toasts as toast (toast.id)}
        <div
            class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border px-4 py-3 shadow-lg {styles[
                toast.type
            ].wrapper}"
            transition:fly={{ y: -8, duration: 180 }}
        >
            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {styles[toast.type].iconClass}">
                <Icon name={styles[toast.type].icon} size={14} />
            </span>

            <p class="flex-1 text-sm font-medium break-words">{toast.message}</p>

            <button
                type="button"
                aria-label={t('Tutup notifikasi')}
                class="shrink-0 rounded p-0.5 opacity-60 transition hover:opacity-100"
                onclick={() => remove(toast.id)}
            >
                <Icon name="close" size={15} />
            </button>
        </div>
    {/each}
</div>
