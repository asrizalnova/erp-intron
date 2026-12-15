<script module>
    // Kumpulan ikon garis (24x24). Ikon baru cukup ditambahkan di sini;
    // pilihan ikon di form Menu Aplikasi otomatis ikut (ICON_NAMES).
    const paths = {
        dashboard: ['M3 13h8V3H3v10Z', 'M13 21h8V11h-8v10Z', 'M13 7h8V3h-8v4Z', 'M3 21h8v-4H3v4Z'],
        database: [
            'M12 3c4.97 0 9 1.34 9 3s-4.03 3-9 3-9-1.34-9-3 4.03-3 9-3Z',
            'M21 6v6c0 1.66-4.03 3-9 3s-9-1.34-9-3V6',
            'M21 12v6c0 1.66-4.03 3-9 3s-9-1.34-9-3v-6',
        ],
        users: [
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2',
            'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
            'M22 21v-2a4 4 0 0 0-3-3.87',
            'M16 3.13a4 4 0 0 1 0 7.75',
        ],
        user: ['M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
        shield: ['M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z', 'm9 12 2 2 4-4'],
        building: ['M3 21h18', 'M5 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16', 'M16 8h3a2 2 0 0 1 2 2v11', 'M9 7h3', 'M9 11h3', 'M9 15h3'],
        list: ['M8 6h13', 'M8 12h13', 'M8 18h13', 'M3 6h.01', 'M3 12h.01', 'M3 18h.01'],
        history: ['M3 12a9 9 0 1 0 9-9 9 9 0 0 0-6.36 2.64L3 8', 'M3 3v5h5', 'M12 7v5l4 2'],
        plus: ['M12 5v14', 'M5 12h14'],
        pencil: ['M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z'],
        trash: ['M3 6h18', 'M8 6V4h8v2', 'M19 6l-1 14H6L5 6', 'M10 11v6', 'M14 11v6'],
        search: ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z', 'm21 21-4.3-4.3'],
        close: ['M18 6 6 18', 'M6 6l12 12'],
        check: ['m20 6-11 11-5-5'],
        key: ['M15 7a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z', 'm11 11-8 8v3h3l8-8'],
        lock: ['M5 11h14v10H5V11Z', 'M8 11V7a4 4 0 0 1 8 0v4'],
        logout: ['M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4', 'm16 17 5-5-5-5', 'M21 12H9'],
        clock: ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'M12 7v5l3 2'],
        chevronDown: ['m6 9 6 6 6-6'],
        chevronRight: ['m9 6 6 6-6 6'],
        chevronLeft: ['m15 6-6 6 6 6'],
        menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'],
        settings: [
            'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
            'M19.4 15a7.6 7.6 0 0 0 .1-1 7.6 7.6 0 0 0-.1-1l2-1.6-2-3.4-2.3 1a7.7 7.7 0 0 0-1.7-1l-.3-2.5h-4l-.3 2.5a7.7 7.7 0 0 0-1.7 1l-2.3-1-2 3.4L4.6 13a7.6 7.6 0 0 0 0 2l-2 1.6 2 3.4 2.3-1a7.7 7.7 0 0 0 1.7 1l.3 2.5h4l.3-2.5a7.7 7.7 0 0 0 1.7-1l2.3 1 2-3.4Z',
        ],
        refresh: ['M21 12a9 9 0 1 1-3-6.7L21 8', 'M21 3v5h-5'],
        alert: ['M12 9v4', 'M12 17h.01', 'M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z'],
        info: ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'M12 11v5', 'M12 8h.01'],
        folder: ['M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z'],
        filter: ['M3 5h18', 'M7 12h10', 'M10 19h4'],
        upload: ['M12 15V3', 'm7 8 5-5 5 5', 'M5 15v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4'],
        paperclip: ['m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7'],
        calendar: ['M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6Z', 'M16 2v4', 'M8 2v4', 'M3 10h18'],
        eye: ['M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z'],
        power: ['M12 3v8', 'M18.4 6.6a9 9 0 1 1-12.8 0'],

        /* ------------------------------------------------------------------
         * Ikon tambahan untuk menu hasil konversi portal Apps Script.
         * Nama di sini dipakai oleh MenuIntronSeeder.
         * ----------------------------------------------------------------*/
        megaphone: ['M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1Z', 'M16 8a5 5 0 0 1 0 8', 'M19 5a9 9 0 0 1 0 14'],
        share: ['M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'M6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'M18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'm8.6 13.5 6.8 4', 'm15.4 6.5-6.8 4'],
        money: ['M2 7h20v10H2V7Z', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'M6 10h.01', 'M18 14h.01'],
        wallet: ['M3 7a2 2 0 0 1 2-2h12v4', 'M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H5a2 2 0 0 1-2-2Z', 'M17 13h.01'],
        handCoin: ['M12 7a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'M3 14h4l3 2h4a2 2 0 0 1 0 4H8', 'M3 12v10'],
        transfer: ['M3 8h15', 'm15 5 3 3-3 3', 'M21 16H6', 'm9 13-3 3 3 3'],
        bank: ['M3 21h18', 'm12 3 9 5H3l9-5Z', 'M5 10v8', 'M10 10v8', 'M14 10v8', 'M19 10v8'],
        invoice: ['M5 3h14v18l-3-2-2 2-2-2-2 2-3-2V3Z', 'M9 8h6', 'M9 12h6', 'M9 16h3'],
        receipt: ['M5 3h14v18l-2.5-2-2 2-2-2-2 2L5 21V3Z', 'M9 9h6', 'M9 13h4'],
        fileCheck: ['M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z', 'M14 3v5h5', 'm9 15 2 2 4-4'],
        filePdf: ['M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z', 'M14 3v5h5', 'M9 13h1.5a1.5 1.5 0 0 1 0 3H9v-3Z', 'M9 16v2'],
        signature: ['M3 18c3 0 4-10 7-10s2 8 5 8 3-4 6-4', 'M3 21h18'],
        certificate: ['M12 14a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z', 'm9 13-1 8 4-2 4 2-1-8'],
        graduation: ['m12 4 10 5-10 5L2 9l10-5Z', 'M6 11v5c0 1.66 2.7 3 6 3s6-1.34 6-3v-5', 'M22 9v6'],
        chalkboard: ['M3 4h18v12H3V4Z', 'M8 20h8', 'M12 16v4', 'M7 9h4', 'M7 12h7'],
        clipboard: ['M9 3h6v3H9V3Z', 'M9 4H6a1 1 0 0 0-1 1v15a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1h-3', 'm9 14 2 2 4-4'],
        checklist: ['m3 6 2 2 3-3', 'm3 14 2 2 3-3', 'M12 7h9', 'M12 15h9'],
        listOrdered: ['M10 6h11', 'M10 12h11', 'M10 18h11', 'M4 5h1v4', 'M4 9h2', 'M3.5 15.5A1.5 1.5 0 1 1 6 17l-2.5 2H6'],
        star: ['m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9L12 3Z'],
        language: ['M3 6h12', 'M9 4v2c0 4-2.5 7-6 8', 'M6 11c0 3 2.5 5 6 6', 'm13 21 4-10 4 10', 'M14.5 18h5'],
        book: ['M3 5a2 2 0 0 1 2-2h5v17H5a2 2 0 0 0-2 2V5Z', 'M21 5a2 2 0 0 0-2-2h-5v17h5a2 2 0 0 1 2 2V5Z'],
        layers: ['m12 3 9 5-9 5-9-5 9-5Z', 'm3 13 9 5 9-5', 'm3 17 9 5 9-5'],
        idCard: ['M3 5h18v14H3V5Z', 'M9 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z', 'M6 16c.6-1.6 1.8-2.4 3-2.4s2.4.8 3 2.4', 'M15 10h3', 'M15 13h3'],
        userCheck: ['M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'm16 11 2 2 4-4'],
        briefcase: ['M3 8h18v12H3V8Z', 'M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2', 'M3 13h18'],
        box: ['m12 3 9 4.5v9L12 21l-9-4.5v-9L12 3Z', 'm3 7.5 9 4.5 9-4.5', 'M12 12v9'],
        wrench: ['M15 3a5 5 0 0 0-4.6 7L3 17.4 6.6 21l7.4-7.4A5 5 0 1 0 15 3Z'],
        broom: ['m14 3-7 7', 'M3 21c3-1 5-3 6-6l4 4c-3 1-5 3-6 6l-4-4Z', 'm13 8 3 3'],
        tag: ['M3 12V5a2 2 0 0 1 2-2h7l9 9-9 9-9-9Z', 'M8 8h.01'],
        hash: ['M5 9h14', 'M5 15h14', 'M10 4 8 20', 'M16 4l-2 16'],
        bulb: ['M9 18h6', 'M10 21h4', 'M12 3a6 6 0 0 0-3.5 10.9c.6.5.9 1.2.9 1.9V16h5.2v-.2c0-.7.3-1.4.9-1.9A6 6 0 0 0 12 3Z'],
        sliders: ['M4 6h10', 'M18 6h2', 'M4 12h4', 'M12 12h8', 'M4 18h10', 'M18 18h2', 'M15 4v4', 'M9 10v4', 'M15 16v4'],
        chartPie: ['M12 3a9 9 0 1 0 9 9h-9V3Z', 'M15 3a6 6 0 0 1 6 6h-6V3Z'],
        chartLine: ['M3 3v18h18', 'm7 14 3-4 3 3 5-6'],
        chartColumn: ['M3 3v18h18', 'M8 17V11', 'M13 17V7', 'M18 17v-4'],
    };

    export const ICON_NAMES = Object.keys(paths);
</script>

<script>
    let { name = 'folder', size = 20, strokeWidth = 1.75, class: className = '' } = $props();

    const shapes = $derived(paths[name] ?? paths.folder);
</script>

<svg
    xmlns="http://www.w3.org/2000/svg"
    width={size}
    height={size}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width={strokeWidth}
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    class="shrink-0 {className}"
>
    {#each shapes as shape (shape)}
        <path d={shape} />
    {/each}
</svg>
