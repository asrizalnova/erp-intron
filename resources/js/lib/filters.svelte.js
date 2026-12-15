import { router } from '@inertiajs/svelte';

/**
 * Filter tabel dengan debounce. State filter disimpan di query string
 * sehingga halaman bisa dibagikan atau di-refresh tanpa kehilangan filter.
 *
 *   const filters = createFilters('/master/pengguna', { search: '' }, ['users']);
 *
 *   <TextInput value={filters.values.search} oninput={(v) => filters.set('search', v)} />
 */
export function createFilters(url, initial = {}, only = []) {
    const defaults = { ...initial };
    const values = $state({ ...initial });

    let timeout;

    const submit = () => {
        const query = {};

        for (const [key, value] of Object.entries(values)) {
            if (value !== null && value !== undefined && value !== '') {
                query[key] = value;
            }
        }

        router.get(url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: only.length ? [...only, 'filters'] : undefined,
        });
    };

    const schedule = (delay = 350) => {
        clearTimeout(timeout);
        timeout = setTimeout(submit, delay);
    };

    return {
        get values() {
            return values;
        },

        get hasActive() {
            return Object.values(values).some((value) => value !== '' && value !== null && value !== undefined);
        },

        set(key, value) {
            values[key] = value;
            schedule();
        },

        reset() {
            for (const key of Object.keys(values)) {
                values[key] = defaults[key] ?? '';
            }

            schedule(0);
        },
    };
}
