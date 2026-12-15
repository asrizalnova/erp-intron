<script>
    import { t } from '../../lib/i18n.js';

    /**
     * Dropdown yang bisa diketik: ketikan jadi kata kunci untuk menyaring pilihan,
     * jadi tidak perlu menggulir daftar panjang (mis. provinsi, kabupaten/kota).
     * Nilai tetap harus dari daftar; ketikan yang tidak dipilih dikembalikan.
     * Props sama dengan SelectInput.
     */
    let {
        value = '',
        options = [],
        placeholder = null,
        disabled = false,
        invalid = false,
        id = null,
        onchange = undefined,
        class: className = '',
    } = $props();

    let teks = $state('');
    let buka = $state(false);
    let sorot = $state(0);
    let daftarEl = $state(null);
    const idDaftar = `pilihan-${Math.random().toString(36).slice(2, 9)}`;

    const labelDari = (v) => options.find((o) => String(o.value) === String(v))?.label ?? '';

    // Saat tertutup, kotak menampilkan label pilihan terpilih.
    $effect(() => {
        if (!buka) teks = value ? labelDari(value) : '';
    });

    // Cocokkan per kata, tanpa peduli huruf besar/kecil: "kab bdg" cocok "KABUPATEN BANDUNG".
    const tersaring = $derived.by(() => {
        const kata = teks.trim().toLowerCase().split(/\s+/).filter(Boolean);
        if (!buka || kata.length === 0 || teks === labelDari(value)) return options;
        return options.filter((o) => {
            const label = String(o.label).toLowerCase();
            return kata.every((k) => label.includes(k));
        });
    });

    const pilih = (o) => {
        onchange?.(String(o.value));
        teks = o.label;
        buka = false;
    };

    const tutup = () => {
        buka = false; // efek di atas mengembalikan teks ke pilihan terpilih
    };

    const gulirKeSorotan = () => queueMicrotask(() => daftarEl?.querySelector('[data-sorot="true"]')?.scrollIntoView({ block: 'nearest' }));

    const tombol = (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!buka) {
                buka = true;
                return;
            }
            const n = tersaring.length;
            if (n) sorot = (sorot + (e.key === 'ArrowDown' ? 1 : -1) + n) % n;
            gulirKeSorotan();
        } else if (e.key === 'Enter') {
            if (buka && tersaring[sorot]) {
                e.preventDefault();
                pilih(tersaring[sorot]);
            }
        } else if (e.key === 'Escape') {
            if (buka) {
                e.preventDefault();
                e.stopPropagation(); // jangan ikut menutup modal
                tutup();
            }
        }
    };
</script>

<div class="relative {className}">
    <input
        {id}
        type="text"
        autocomplete="off"
        role="combobox"
        aria-expanded={buka}
        aria-controls={idDaftar}
        {disabled}
        value={teks}
        placeholder={placeholder ? t(placeholder) : ''}
        class="form-input-base pr-8 {invalid ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
        onfocus={(e) => {
            buka = true;
            sorot = 0;
            e.currentTarget.select();
        }}
        oninput={(e) => {
            teks = e.currentTarget.value;
            buka = true;
            sorot = 0;
        }}
        onkeydown={tombol}
        onblur={() => setTimeout(tutup, 150)}
    />
    <svg class="pointer-events-none absolute top-1/2 right-2.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6" /></svg>

    {#if buka && !disabled}
        <ul id={idDaftar} bind:this={daftarEl} class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg" role="listbox">
            {#each tersaring as o, i (o.value)}
                <li
                    role="option"
                    aria-selected={String(o.value) === String(value)}
                    data-sorot={i === sorot}
                    class="cursor-pointer px-3 py-1.5 {i === sorot ? 'bg-brand-50 text-brand-700' : 'text-slate-700'} {String(o.value) === String(value) ? 'font-medium' : ''}"
                    onmousedown={(e) => {
                        e.preventDefault(); // pilih sebelum input kehilangan fokus
                        pilih(o);
                    }}
                    onmouseenter={() => (sorot = i)}
                >
                    {o.label}
                </li>
            {:else}
                <li class="px-3 py-2 text-slate-400">{t('Tidak ada yang cocok')}</li>
            {/each}
        </ul>
    {/if}
</div>
