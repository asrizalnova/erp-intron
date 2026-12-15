<script>
    import { inertia } from '@inertiajs/svelte';
    import Icon from '../Components/UI/Icon.svelte';
    import { t } from '../lib/i18n.js';

    let { status, detail = null } = $props();

    const map = {
        403: {
            title: t('Akses ditolak'),
            description: t('Anda tidak memiliki hak akses untuk membuka halaman ini.'),
        },
        404: {
            title: t('Halaman tidak ditemukan'),
            description: t('Halaman yang Anda cari sudah dipindahkan atau tidak pernah ada.'),
        },
        500: {
            title: t('Terjadi kesalahan'),
            description: t('Sistem mengalami gangguan. Silakan coba lagi atau hubungi tim IT.'),
        },
        503: {
            title: t('Sedang dalam pemeliharaan'),
            description: t('Aplikasi sedang dalam perbaikan. Silakan coba beberapa saat lagi.'),
        },
    };

    const content = $derived(map[status] ?? map[500]);
    const description = $derived(status === 403 && detail ? detail : content.description);
</script>

<svelte:head>
    <title>{status} - {content.title}</title>
</svelte:head>

<div class="flex min-h-screen items-center justify-center bg-slate-100 px-4">
    <div class="w-full max-w-md text-center">
        <span class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm">
            <Icon name="lock" size={24} />
        </span>

        <p class="text-sm font-semibold text-brand-600">Error {status}</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{content.title}</h1>
        <p class="mt-2 text-sm text-slate-600">{description}</p>

        <a
            href="/dashboard"
            use:inertia
            class="mt-6 inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-brand-700"
        >
            {t('Kembali ke Dashboard')}
        </a>
    </div>
</div>
