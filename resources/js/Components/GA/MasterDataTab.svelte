<script>
    import { inertia } from '@inertiajs/svelte';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    /** Tab Master Data GA: Area + data sumber dropdown inventaris. */
    let { aktif = 'area' } = $props();

    const TAB = [
        { kunci: 'area', label: 'Area', href: '/ga/area', icon: 'building' },
        { kunci: 'kategori', label: 'Kategori Barang', href: '/ga/master/kategori', icon: 'tag' },
        { kunci: 'satuan', label: 'Satuan', href: '/ga/master/satuan', icon: 'hash' },
        { kunci: 'lokasi', label: 'Lokasi Simpan', href: '/ga/master/lokasi', icon: 'box' },
    ];
</script>

<div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200">
    {#each TAB as tb (tb.kunci)}
        <a
            href={tb.href}
            use:inertia
            class="-mb-px flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap transition {aktif === tb.kunci ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-700'}"
        >
            <Icon name={tb.icon} size={16} />{t(tb.label)}
        </a>
    {/each}
</div>
