<script>
    import { t } from '../../lib/i18n.js';
    /**
     * Tren bulanan: kolom (barKey) + garis opsional (lineKey) pada satu sumbu,
     * jadi keduanya harus satuan yang sama (orang, rupiah, ...).
     * items: [{ bulan, label, [barKey], [lineKey] }]
     * Bawaan: kolom = calon siswa masuk, garis = lulus psikotes.
     */
    let {
        items = [],
        barColor = '#e5484d',
        lineColor = '#eb6834',
        barKey = 'jumlah',
        lineKey = 'lulus',
        barLabel = 'Masuk',
        lineLabel = 'Lulus psikotes',
        format = (v) => v,
        axisFormat = null,
        ariaLabel = 'Tren calon siswa per bulan',
    } = $props();

    const fmtAxis = $derived(axisFormat ?? format);
    const val = (item, key) => Number(item?.[key] ?? 0);

    const W = 720;
    const H = 220;
    const PAD = { top: 16, right: 12, bottom: 28, left: 32 };
    const innerW = W - PAD.left - PAD.right;
    const innerH = H - PAD.top - PAD.bottom;

    const niceMax = (value) => {
        if (value <= 5) return 5;
        const pow = 10 ** Math.floor(Math.log10(value));
        const step = [1, 2, 2.5, 5, 10].find((s) => s * pow * 4 >= value) * pow;
        return Math.ceil(value / step) * step;
    };

    const max = $derived(niceMax(Math.max(0, ...items.map((i) => Math.max(val(i, barKey), lineKey ? val(i, lineKey) : 0)))));
    const ticks = $derived([0, 0.25, 0.5, 0.75, 1].map((f) => Math.round(max * f)));
    const band = $derived(items.length ? innerW / items.length : innerW);
    const barW = $derived(Math.min(36, band * 0.55));

    const y = (v) => PAD.top + innerH - (v / max) * innerH;
    const cx = (i) => PAD.left + band * i + band / 2;

    const linePath = $derived(lineKey ? items.map((item, i) => `${i === 0 ? 'M' : 'L'}${cx(i)},${y(val(item, lineKey))}`).join(' ') : '');

    let hover = $state(null);
</script>

<div class="relative">
    <svg viewBox="0 0 {W} {H}" class="h-auto w-full" role="img" aria-label={t(ariaLabel)}>
        <!-- grid -->
        {#each ticks as tick (tick)}
            <line x1={PAD.left} x2={W - PAD.right} y1={y(tick)} y2={y(tick)} stroke="#e2e8f0" stroke-dasharray={tick === 0 ? '' : '3 3'} />
            <text x={PAD.left - 6} y={y(tick) + 3} text-anchor="end" class="fill-slate-400" font-size="10">{fmtAxis(tick)}</text>
        {/each}

        {#each items as item, i (item.bulan)}
            <!-- kolom, ujung atas membulat & menempel di garis dasar -->
            {@const nilai = val(item, barKey)}
            {@const h = (nilai / max) * innerH}
            {#if hover === i}
                <rect x={PAD.left + band * i} y={PAD.top} width={band} height={innerH} fill="#f1f5f9" />
            {/if}
            {#if h > 0}
                <path
                    d="M{cx(i) - barW / 2},{y(0)} V{y(nilai) + Math.min(4, h)} Q{cx(i) - barW / 2},{y(nilai)} {cx(i) - barW / 2 + Math.min(4, h)},{y(nilai)} H{cx(i) + barW / 2 - Math.min(4, h)} Q{cx(i) + barW / 2},{y(nilai)} {cx(i) + barW / 2},{y(nilai) + Math.min(4, h)} V{y(0)} Z"
                    fill={barColor}
                    opacity={hover === null || hover === i ? 1 : 0.55}
                />
            {/if}
            <text x={cx(i)} y={H - 8} text-anchor="middle" font-size="10" class="fill-slate-500">{item.label}</text>
        {/each}

        {#if lineKey}
            <path d={linePath} fill="none" stroke={lineColor} stroke-width="2" stroke-linejoin="round" />
            {#each items as item, i (item.bulan)}
                <circle cx={cx(i)} cy={y(val(item, lineKey))} r={hover === i ? 5 : 3.5} fill={lineColor} stroke="#fff" stroke-width="2" />
            {/each}
        {/if}

        <!-- area hover, lebih lebar dari kolomnya -->
        {#each items as item, i (item.bulan)}
            <!-- svelte-ignore a11y_no_static_element_interactions -->
            <rect
                x={PAD.left + band * i}
                y={PAD.top}
                width={band}
                height={innerH}
                fill="transparent"
                onmouseenter={() => (hover = i)}
                onmouseleave={() => (hover = null)}
            />
        {/each}
    </svg>

    {#if hover !== null && items[hover]}
        {@const item = items[hover]}
        <div
            class="pointer-events-none absolute top-1 z-10 -translate-x-1/2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-md"
            style="left: clamp(70px, {(cx(hover) / W) * 100}%, calc(100% - 70px))"
        >
            <p class="mb-1 font-semibold text-slate-900">{item.label}</p>
            <p class="flex items-center gap-2 text-slate-600">
                <span class="h-2 w-2 rounded-sm" style="background:{barColor}"></span>{t(barLabel)}
                <span class="ml-auto pl-3 font-semibold whitespace-nowrap text-slate-900 tabular-nums">{format(val(item, barKey))}</span>
            </p>
            {#if lineKey}
                <p class="flex items-center gap-2 text-slate-600">
                    <span class="h-2 w-2 rounded-full" style="background:{lineColor}"></span>{t(lineLabel)}
                    <span class="ml-auto pl-3 font-semibold whitespace-nowrap text-slate-900 tabular-nums">{format(val(item, lineKey))}</span>
                </p>
            {/if}
        </div>
    {/if}
</div>
