<script>
    import PageHeader from '../../../Components/UI/PageHeader.svelte';
    import AppButton from '../../../Components/UI/AppButton.svelte';
    import Badge from '../../../Components/UI/Badge.svelte';
    import Icon from '../../../Components/UI/Icon.svelte';
    import TextInput from '../../../Components/UI/TextInput.svelte';
    import SelectInput from '../../../Components/UI/SelectInput.svelte';
    import Pagination from '../../../Components/UI/Pagination.svelte';
    import EmptyState from '../../../Components/UI/EmptyState.svelte';
    import { createFilters } from '../../../lib/filters.svelte.js';
    import { t } from '../../../lib/i18n.js';

    let { logs, filters: initialFilters = {}, eventOptions = [], moduleOptions = [] } = $props();

    const filters = createFilters(
        '/master/log-aktivitas',
        {
            search: initialFilters.search ?? '',
            event: initialFilters.event ?? '',
            module: initialFilters.module ?? '',
            from: initialFilters.from ?? '',
            to: initialFilters.to ?? '',
        },
        ['logs'],
    );

    const eventSelect = $derived(eventOptions.map((event) => ({ value: event, label: event })));
    const moduleSelect = $derived(moduleOptions.map((module) => ({ value: module, label: module })));

    const eventTone = (event) =>
        ({
            created: 'green',
            updated: 'sky',
            deleted: 'red',
            login: 'brand',
            logout: 'slate',
        })[event] ?? 'slate';
</script>

<svelte:head>
    <title>{t('Log Aktivitas')} - ERP Intron</title>
</svelte:head>

<PageHeader title={t('Log Aktivitas')} description="Rekam jejak perubahan data dan aktivitas login pengguna." />

<div class="card overflow-hidden">
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="relative lg:col-span-2">
            <Icon name="search" size={16} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
            <TextInput
                value={filters.values.search}
                oninput={(value) => filters.set('search', value)}
                placeholder="Cari keterangan atau nama..."
                class="pl-9"
            />
        </div>

        <SelectInput
            value={filters.values.event}
            options={eventSelect}
            placeholder="Semua event"
            onchange={(value) => filters.set('event', value)}
        />

        <SelectInput
            value={filters.values.module}
            options={moduleSelect}
            placeholder="Semua modul"
            onchange={(value) => filters.set('module', value)}
        />

        <TextInput type="date" value={filters.values.from} oninput={(value) => filters.set('from', value)} />

        <div class="flex gap-2">
            <TextInput type="date" value={filters.values.to} oninput={(value) => filters.set('to', value)} />

            {#if filters.hasActive}
                <AppButton variant="ghost" icon="close" title="Reset filter" onclick={() => filters.reset()} />
            {/if}
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{t('Waktu')}</th>
                    <th class="px-4 py-3">{t('Pengguna')}</th>
                    <th class="px-4 py-3">{t('Event')}</th>
                    <th class="px-4 py-3">{t('Modul')}</th>
                    <th class="px-4 py-3">{t('Keterangan')}</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                {#each logs.data as log (log.id)}
                    <tr class="transition hover:bg-slate-50/60">
                        <td class="px-4 py-3 text-xs whitespace-nowrap text-slate-500">{log.created_at}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{log.user_name}</td>

                        <td class="px-4 py-3">
                            <Badge variant={eventTone(log.event)}>{t(log.event)}</Badge>
                        </td>

                        <td class="px-4 py-3">
                            {#if log.module}
                                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">{log.module}</code>
                            {:else}
                                <span class="text-slate-400">-</span>
                            {/if}
                        </td>

                        <td class="max-w-md px-4 py-3 text-slate-600">{log.description}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{log.ip_address ?? '-'}</td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if logs.data.length === 0}
        <EmptyState
            icon="history"
            title="Belum ada aktivitas"
            description={filters.hasActive
                ? 'Tidak ada log yang cocok dengan filter.'
                : 'Aktivitas pengguna akan tercatat di sini.'}
        />
    {/if}

    <Pagination paginator={logs} />
</div>
