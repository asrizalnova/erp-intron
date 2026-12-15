<script>
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    /**
     * Pembungkus tabel lebar dengan tombol geser kiri/kanan yang mengambang.
     *
     * Tombolnya memakai position fixed, bukan sticky. Alasannya: sticky mati
     * total kalau ada induk yang punya overflow hidden, dan di project ini
     * tabel hampir selalu dibungkus `card overflow-hidden`. Dengan fixed,
     * posisinya dihitung sendiri dari letak tabel di layar, jadi tidak
     * peduli induknya seperti apa.
     *
     * Tombol hanya muncul kalau tabelnya memang masih bisa digeser ke arah
     * itu, dan hanya selama tabelnya kelihatan di layar.
     */
    let { children, step = 320, class: className = '' } = $props();

    let wadah = $state(null);
    let bisaKiri = $state(false);
    let bisaKanan = $state(false);
    let tampil = $state(false);
    let posAtas = $state(0);
    let posKiri = $state(0);
    let posKanan = $state(0);

    const hitung = () => {
        if (!wadah) return;

        const { scrollLeft, scrollWidth, clientWidth } = wadah;

        // Toleransi 1px: lebar sub-pixel bisa menyisakan 0.5px scroll, dan
        // tanpa toleransi tombolnya kedip-kedip di posisi mentok.
        bisaKiri = scrollLeft > 1;
        bisaKanan = scrollLeft + clientWidth < scrollWidth - 1;

        const kotak = wadah.getBoundingClientRect();
        const atas = Math.max(kotak.top, 0);
        const bawah = Math.min(kotak.bottom, window.innerHeight);

        // Sembunyikan kalau tabelnya sudah lewat dari layar, supaya tidak ada
        // tombol menggantung di area kosong.
        tampil = bawah - atas > 80;

        // Titik tengah bagian tabel yang sedang kelihatan. Inilah yang bikin
        // tombolnya terasa "ikut" saat halaman di-scroll.
        posAtas = (atas + bawah) / 2;
        posKiri = kotak.left + 10;
        posKanan = window.innerWidth - kotak.right + 10;
    };

    const geser = (arah) => {
        wadah?.scrollBy({ left: arah * step, behavior: 'smooth' });
    };

    $effect(() => {
        if (!wadah) return;

        hitung();

        // capture: true supaya scroll di elemen mana pun ikut terpantau.
        window.addEventListener('scroll', hitung, { capture: true, passive: true });
        window.addEventListener('resize', hitung);

        // Lebar tabel berubah setelah data dimuat atau kolom berubah, jadi
        // dipantau terus, bukan dihitung sekali saat mount.
        const pengamat = new ResizeObserver(hitung);
        pengamat.observe(wadah);

        for (const anak of wadah.children) {
            pengamat.observe(anak);
        }

        return () => {
            window.removeEventListener('scroll', hitung, { capture: true });
            window.removeEventListener('resize', hitung);
            pengamat.disconnect();
        };
    });
</script>

<div class="relative {className}">
    <div bind:this={wadah} onscroll={hitung} class="overflow-x-auto">
        {@render children?.()}
    </div>

    {#if bisaKiri}
        <div
            class="pointer-events-none absolute inset-y-0 left-0 w-12 bg-gradient-to-r from-white to-transparent"
            aria-hidden="true"
        ></div>
    {/if}

    {#if bisaKanan}
        <div
            class="pointer-events-none absolute inset-y-0 right-0 w-12 bg-gradient-to-l from-white to-transparent"
            aria-hidden="true"
        ></div>
    {/if}
</div>

{#if tampil && bisaKiri}
    <button
        type="button"
        class="fixed z-30 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-lg transition hover:bg-slate-50 hover:text-brand-600"
        style="top: {posAtas}px; left: {posKiri}px;"
        title={t('Geser ke kiri')}
        aria-label={t('Geser tabel ke kiri')}
        onclick={() => geser(-1)}
    >
        <Icon name="chevronLeft" size={18} />
    </button>
{/if}

{#if tampil && bisaKanan}
    <button
        type="button"
        class="fixed z-30 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-lg transition hover:bg-slate-50 hover:text-brand-600"
        style="top: {posAtas}px; right: {posKanan}px;"
        title={t('Geser ke kanan')}
        aria-label={t('Geser tabel ke kanan')}
        onclick={() => geser(1)}
    >
        <Icon name="chevronRight" size={18} />
    </button>
{/if}