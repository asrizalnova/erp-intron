<script>
    /*
     * Input tanggal berformat dd/mm/yyyy (atau dd/mm/yyyy hh:mm untuk
     * datetime-local), apa pun bahasa browser-nya. Input bawaan browser
     * mengikuti locale perangkat (sering mm/dd/yyyy), jadi di sini teksnya
     * diketik sendiri; tombol kalender tetap membuka pemilih tanggal bawaan.
     *
     * Nilai yang keluar-masuk tetap format mesin: YYYY-MM-DD / YYYY-MM-DDTHH:mm,
     * jadi pemakai komponen ini tidak perlu berubah.
     */
    import { untrack } from 'svelte';
    import Icon from './Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let {
        value = '',
        type = 'date',
        placeholder = null,
        disabled = false,
        invalid = false,
        id = null,
        oninput = undefined,
        class: className = '',
    } = $props();

    const pakaiJam = $derived(type === 'datetime-local');
    const panjang = $derived(pakaiJam ? 16 : 10);

    /** YYYY-MM-DD[THH:mm] -> dd/mm/yyyy[ hh:mm] */
    const keTeks = (iso) => {
        const m = String(iso ?? '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
        if (!m) return '';
        return `${m[3]}/${m[2]}/${m[1]}${pakaiJam ? ` ${m[4] ?? '00'}:${m[5] ?? '00'}` : ''}`;
    };

    /** dd/mm/yyyy[ hh:mm] -> ISO, atau null kalau belum lengkap/tidak valid. */
    const keIso = (teks) => {
        const m = teks.match(/^(\d{2})\/(\d{2})\/(\d{4})(?: (\d{2}):(\d{2}))?$/);
        if (!m || (pakaiJam && m[4] === undefined)) return null;
        const [, d, mo, y, h = '00', mi = '00'] = m;
        const tgl = new Date(Number(y), Number(mo) - 1, Number(d));
        if (tgl.getFullYear() !== Number(y) || tgl.getMonth() !== Number(mo) - 1 || tgl.getDate() !== Number(d)) return null;
        if (Number(h) > 23 || Number(mi) > 59) return null;
        return pakaiJam ? `${y}-${mo}-${d}T${h}:${mi}` : `${y}-${mo}-${d}`;
    };

    /** Sisipkan "/", spasi, dan ":" otomatis sambil mengetik angka. */
    const topeng = (mentah) => {
        const a = mentah.replace(/\D/g, '').slice(0, pakaiJam ? 12 : 8);
        let s = a.slice(0, 2);
        if (a.length > 2) s += `/${a.slice(2, 4)}`;
        if (a.length > 4) s += `/${a.slice(4, 8)}`;
        if (a.length > 8) s += ` ${a.slice(8, 10)}`;
        if (a.length > 10) s += `:${a.slice(10, 12)}`;
        return s;
    };

    let teks = $state('');
    let salah = $state(false);
    let pemilih = $state(null);

    // Ikuti nilai dari luar (mis. form dibuka ulang atau diisi otomatis).
    // Hanya bereaksi saat `value` berubah, bukan setiap ketukan.
    $effect(() => {
        const v = value || null;
        untrack(() => {
            if (keIso(teks) !== v) {
                teks = keTeks(v);
                salah = false;
            }
        });
    });

    const ketik = (e) => {
        const baru = topeng(e.currentTarget.value);
        teks = baru;
        e.currentTarget.value = baru;

        if (baru === '') {
            salah = false;
            if (value) oninput?.('');
            return;
        }

        const iso = keIso(baru);
        salah = baru.length === panjang && !iso;
        if (iso && iso !== value) oninput?.(iso);
    };

    // Teks setengah jadi saat keluar dari kotak: kembalikan ke nilai terakhir yang sah.
    const keluar = () => {
        if (teks && !keIso(teks)) {
            teks = keTeks(value);
            salah = false;
        }
    };

    const bukaKalender = () => {
        if (disabled || !pemilih) return;
        try {
            pemilih.showPicker();
        } catch {
            pemilih.focus();
            pemilih.click();
        }
    };
</script>

<div class="relative {className}">
    <input
        {id}
        type="text"
        inputmode="numeric"
        autocomplete="off"
        value={teks}
        placeholder={placeholder ? t(placeholder) : pakaiJam ? 'dd/mm/yyyy hh:mm' : 'dd/mm/yyyy'}
        maxlength={panjang}
        {disabled}
        class="form-input-base w-full pr-9 tabular-nums {invalid || salah ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
        oninput={ketik}
        onblur={keluar}
        title={salah ? t('Tanggal tidak valid') : undefined}
    />

    <button
        type="button"
        tabindex="-1"
        {disabled}
        class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:opacity-50"
        title={t('Pilih dari kalender')}
        aria-label={t('Pilih dari kalender')}
        onclick={bukaKalender}
    >
        <Icon name="calendar" size={15} />
    </button>

    <!-- Pemilih tanggal bawaan, tak terlihat; hanya dipakai lewat tombol kalender. -->
    <input
        bind:this={pemilih}
        {type}
        tabindex="-1"
        aria-hidden="true"
        class="pointer-events-none absolute right-0 bottom-0 h-0 w-0 opacity-0"
        value={value ?? ''}
        onchange={(e) => e.currentTarget.value && oninput?.(e.currentTarget.value)}
    />
</div>
