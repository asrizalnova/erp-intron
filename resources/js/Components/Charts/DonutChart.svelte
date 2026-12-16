<script>
    import { colorAt, NEUTRAL, SERIES, percent } from './palette.js';
    import { t } from '../../lib/i18n.js';

    /**
     * Donut + legenda bernilai.
     * items: [{ label, jumlah }]
     * Lebih dari 8 kategori digabung jadi "Lainnya (gabungan)" supaya warna tidak berulang.
     */
    let { items = [], centerLabel = 'Total', emptyText = 'Belum ada data untuk ditampilkan.', format = (v) => v, centerFormat = null } = $props();

    const fmtTengah = $derived(centerFormat ?? format);

    const SIZE = 132;
    const STROKE = 18;
    const R = (SIZE - STROKE) / 2;
    const C = 2 * Math.PI * R;
    const GAP = 2;

    const rows = $derived.by(() => {
        if (items.length <= SERIES.length) {
            return items.map((item, i) => ({ ...item, color: colorAt(i, item.label) }));
        }

        const head = items.slice(0, SERIES.length - 1).map((item, i) => ({ ...item, color: colorAt(i, item.label) }));
        const rest = items.slice(SERIES.length - 1).reduce((sum, item) => sum + item.jumlah, 0);

        return [...head, { label: 'Lainnya (gabungan)', jumlah: rest, color: NEUTRAL }];
    });

    const total = $derived(rows.reduce((sum, row) => sum + row.jumlah, 0));

    const segments = $derived.by(() => {
        let offset = 0;
        const visible = rows.filter((row) => row.jumlah > 0);
        const gap = visible.length > 1 ? GAP : 0;

        return rows.map((row) => {
            const length = total > 0 ? (row.jumlah / total) * C : 0;
            const seg = {
                ...row,
                dash: Math.max(0, length - gap),
                offset: -offset,
            };
            offset += length;
            return seg;
        });
    });

    let active = $state(null);
</script>

{#if total === 0}
    <div class="flex items-center gap-6">
        <svg width={SIZE} height={SIZE} viewBox="0 0 {SIZE} {SIZE}" class="shrink-0" aria-hidden="true">
            <circle cx={SIZE / 2} cy={SIZE / 2} r={R} fill="none" stroke="#e5e5e5" stroke-width={STROKE} />
        </svg>
        <p class="text-sm text-slate-500">{t(emptyText)}</p>
    </div>
{:else}
    <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-center">
        <div class="relative shrink-0">
            <svg width={SIZE} height={SIZE} viewBox="0 0 {SIZE} {SIZE}" role="img" aria-label={t('Grafik donat')}>
                <g transform="rotate(-90 {SIZE / 2} {SIZE / 2})">
                    <circle cx={SIZE / 2} cy={SIZE / 2} r={R} fill="none" stroke="#f5f5f5" stroke-width={STROKE} />
                    {#each segments as seg (seg.label)}
                        {#if seg.dash > 0}
                            <!-- svelte-ignore a11y_no_static_element_interactions -->
                            <circle
                                cx={SIZE / 2}
                                cy={SIZE / 2}
                                r={R}
                                fill="none"
                                stroke={seg.color}
                                stroke-width={active === seg.label ? STROKE + 4 : STROKE}
                                stroke-dasharray="{seg.dash} {C}"
                                stroke-dashoffset={seg.offset}
                                opacity={active && active !== seg.label ? 0.35 : 1}
                                class="cursor-pointer transition-all duration-150"
                                onmouseenter={() => (active = seg.label)}
                                onmouseleave={() => (active = null)}
                            />
                        {/if}
                    {/each}
                </g>
            </svg>

            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                {#if active}
                    {@const row = rows.find((r) => r.label === active)}
                    <span class="text-xl font-semibold text-slate-900">{fmtTengah(row?.jumlah)}</span>
                    <span class="max-w-20 truncate text-[10px] text-slate-500">{percent(row?.jumlah, total)}% · {t(active)}</span>
                {:else}
                    <span class="text-xl font-semibold text-slate-900">{fmtTengah(total)}</span>
                    <span class="text-[10px] tracking-wide text-slate-500 uppercase">{t(centerLabel)}</span>
                {/if}
            </div>
        </div>

        <ul class="w-full min-w-0 flex-1 space-y-1">
            {#each rows as row (row.label)}
                <li
                    class="flex items-center gap-2 rounded-md px-1.5 py-0.5 text-sm transition {active === row.label ? 'bg-slate-100' : ''}"
                    onmouseenter={() => (active = row.label)}
                    onmouseleave={() => (active = null)}
                >
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background:{row.color}"></span>
                    <span class="min-w-0 flex-1 truncate text-slate-700">{t(row.label)}</span>
                    <span class="min-w-10 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums">{format(row.jumlah)}</span>
                    <span class="w-10 text-right text-xs text-slate-500 tabular-nums">{percent(row.jumlah, total)}%</span>
                </li>
            {/each}
        </ul>
    </div>
{/if}
