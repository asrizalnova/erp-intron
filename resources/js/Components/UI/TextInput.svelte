<script>
    import { t } from '../../lib/i18n.js';
    import DateInput from './DateInput.svelte';
    let {
        value = '',
        type = 'text',
        placeholder = null,
        disabled = false,
        invalid = false,
        autocomplete = null,
        id = null,
        oninput = undefined,
        class: className = '',
    } = $props();

    const handleInput = (event) => oninput?.(event.currentTarget.value);

    /*
     * type="rupiah": tampil dengan pemisah ribuan (1.500.000) saat diketik,
     * tapi nilai yang dikirim ke form tetap angka polos ("1500000"), jadi
     * validasi numeric di server tidak berubah.
     */
    const ribuan = (digit) => (digit ? digit.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');

    // Nilai dari server bisa "150000.00" (kolom decimal): bulatkan, jangan buang titiknya mentah-mentah.
    const tampilRupiah = (v) => {
        if (v === null || v === undefined || v === '') return '';
        const n = Number(v);
        return Number.isFinite(n) ? ribuan(String(Math.round(n))) : ribuan(String(v).replace(/\D/g, ''));
    };

    const handleRupiah = (event) => {
        const el = event.currentTarget;
        // Jumlah digit di kanan kursor, supaya kursor tidak lompat ke ujung saat titik ditambahkan.
        const kananKursor = el.value.slice(el.selectionStart ?? el.value.length).replace(/\D/g, '').length;
        const digit = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        const teks = ribuan(digit);

        el.value = teks;
        let pos = teks.length;
        for (let sisa = kananKursor; sisa > 0 && pos > 0; pos--) {
            if (/\d/.test(teks[pos - 1])) sisa--;
        }
        el.setSelectionRange(pos, pos);

        oninput?.(digit);
    };
</script>

{#if type === 'date' || type === 'datetime-local'}
    <!-- Tanggal selalu tampil dd/mm/yyyy, tidak mengikuti locale browser. -->
    <DateInput {id} {type} {value} {placeholder} {disabled} {invalid} {oninput} class={className} />
{:else if type === 'rupiah'}
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-400">Rp</span>
        <input
            {id}
            type="text"
            inputmode="numeric"
            value={tampilRupiah(value)}
            placeholder={placeholder ? tampilRupiah(placeholder) || t(placeholder) : placeholder}
            {disabled}
            {autocomplete}
            class="form-input-base pl-9 tabular-nums {invalid
                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                : ''} {className}"
            oninput={handleRupiah}
        />
    </div>
{:else}
<input
    {id}
    {type}
    {value}
    placeholder={placeholder ? t(placeholder) : placeholder}
    {disabled}
    {autocomplete}
    class="form-input-base {invalid
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
        : ''} {className}"
    oninput={handleInput}
/>
{/if}
