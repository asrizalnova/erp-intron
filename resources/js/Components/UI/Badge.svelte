<script>
    let { variant = 'slate', dot = false, children } = $props();

    const variants = {
        slate: 'bg-slate-100 text-slate-700 ring-slate-200',
        green: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        red: 'bg-rose-50 text-rose-700 ring-rose-200',
        amber: 'bg-amber-50 text-amber-700 ring-amber-200',
        brand: 'bg-brand-50 text-brand-700 ring-brand-200',
        sky: 'bg-sky-50 text-sky-700 ring-sky-200',
    };

    const dots = {
        slate: 'bg-slate-400',
        green: 'bg-emerald-500',
        red: 'bg-rose-500',
        amber: 'bg-amber-500',
        brand: 'bg-brand-500',
        sky: 'bg-sky-500',
    };

    const wrapperClass = $derived(variants[variant] ?? variants.slate);
    const dotClass = $derived(dots[variant] ?? dots.slate);
</script>

<span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {wrapperClass}">
    {#if dot}
        <span class="h-1.5 w-1.5 rounded-full {dotClass}"></span>
    {/if}
    {@render children?.()}
</span>
