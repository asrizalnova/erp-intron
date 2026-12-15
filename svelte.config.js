import { vitePreprocess } from '@sveltejs/vite-plugin-svelte';

export default {
    preprocess: vitePreprocess(),

    compilerOptions: {
        // Svelte 5: komponen baru ditulis memakai runes ($props, $state, $derived).
        // AppLayout.svelte sengaja dibiarkan mode klasik karena memakai <slot />.
    },
};
