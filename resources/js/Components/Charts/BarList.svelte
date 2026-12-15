<script>
    import { percent } from './palette.js';
    import { t } from '../../lib/i18n.js';

    /**
     * Daftar batang horizontal (besaran), satu warna.
     * items: [{ label, jumlah }]
     */
    let { items = [], color = '#2a78d6', emptyText = 'Belum ada data untuk ditampilkan.', format = (v) => v } = $props();

    const max = $derived(Math.max(1, ...items.map((item) => item.jumlah)));
    const total = $derived(items.reduce((sum, item) => sum + item.jumlah, 0));
</script>

{#if items.length === 0 || total === 0}
    <p class="py-6 text-center text-sm text-slate-500">{t(emptyText)}</p>
{:else}
    <ul class="space-y-3">
        {#each items as item (item.label)}
            <li class="group" title="{t(item.label)}: {format(item.jumlah)} ({percent(item.jumlah, total)}%)">
                <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                    <span class="truncate text-slate-700">{t(item.label)}</span>
                    <span class="shrink-0 tabular-nums">
                        <span class="font-semibold text-slate-900">{format(item.jumlah)}</span>
                        <span class="ml-1 text-slate-400">{percent(item.jumlah, total)}%</span>
                    </span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div
                        class="h-full rounded-full transition-[width,opacity] duration-300 group-hover:opacity-80"
                        style="width:{(item.jumlah / max) * 100}%; background:{color}; min-width:{item.jumlah > 0 ? '4px' : '0'}"
                    ></div>
                </div>
            </li>
        {/each}
    </ul>
{/if}
