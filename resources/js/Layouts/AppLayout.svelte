
<!--
    Kerangka halaman: sidebar + topbar + area konten.

    Sidebar menggunakan mode klasik Svelte karena layout
    menggunakan slot dari adapter Inertia.
-->
<script>
    import Sidebar from '../Components/Partials/Sidebar.svelte';
    import Topbar from '../Components/Partials/Topbar.svelte';
    import FlashMessages from '../Components/UI/FlashMessages.svelte';
    import SesiIdle from '../Components/Partials/SesiIdle.svelte';

    let sidebarOpen = false;
    let sidebarCollapsed = false;
</script>

<div class="min-h-screen bg-slate-100">
    <Sidebar
        open={sidebarOpen}
        onclose={() => (sidebarOpen = false)}
        collapsed={sidebarCollapsed}
        ontogglecollapse={() => (sidebarCollapsed = !sidebarCollapsed)}
    />

    <div
        class="min-h-screen transition-[padding] duration-200 {sidebarCollapsed
            ? 'lg:pl-20'
            : 'lg:pl-64'}"
    >
        <Topbar ontoggle={() => (sidebarOpen = !sidebarOpen)} />

        <main class="px-4 py-6 sm:px-6 lg:px-8">
            <slot />
        </main>
    </div>

    <FlashMessages />
    <SesiIdle />
</div>
