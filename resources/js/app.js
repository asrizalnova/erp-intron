import '../css/app.css';

import { createInertiaApp } from '@inertiajs/svelte';
import { mount } from 'svelte';
import AppLayout from './Layouts/AppLayout.svelte';

// Halaman yang tidak memakai kerangka sidebar + topbar.
const standalonePages = ['Error'];

const usesAppLayout = (name) => !name.startsWith('Auth/') && !standalonePages.includes(name);

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.svelte', { eager: true });
        const page = pages[`./Pages/${name}.svelte`];

        if (!page) {
            throw new Error(`Halaman Inertia "${name}" tidak ditemukan di resources/js/Pages.`);
        }

        // Layout bisa ditimpa per halaman lewat: <script module> export const layout = ... </script>
        const layout = 'layout' in page ? page.layout : usesAppLayout(name) ? AppLayout : undefined;

        return { default: page.default, layout };
    },

    setup({ el, App, props }) {
        mount(App, { target: el, props });
    },

    progress: {
        color: '#e5484d',
        showSpinner: false,
    },
});
