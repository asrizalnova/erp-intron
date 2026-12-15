<!--
    Sesi login 10 menit tanpa aktivitas. Di 1 menit terakhir muncul pop-up
    dengan hitung mundur: "Tetap di dalam ERP" atau "Logout". Kalau waktu
    habis tanpa tindakan, keluar otomatis.

    Aktivitas terakhir disimpan di localStorage supaya semua tab ERP berbagi
    waktu yang sama: kerja di satu tab tidak membuat tab lain ter-logout, dan
    logout di satu tab ikut menutup tab lain.
-->
<script>
    import { onMount } from 'svelte';
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    const SESI = 10 * 60 * 1000; // sesi berakhir setelah 10 menit tanpa aktivitas
    const HITUNG_MUNDUR = 60 * 1000; // pop-up muncul di 1 menit terakhir
    const BATAS_DIAM = SESI - HITUNG_MUNDUR;
    const KUNCI_AKTIF = 'erp:aktivitas-terakhir';
    const KUNCI_KELUAR = 'erp:logout';

    let tampil = $state(false);
    let sisa = $state(HITUNG_MUNDUR);
    let keluar = $state(false);

    const baca = () => Number(localStorage.getItem(KUNCI_AKTIF)) || Date.now();
    const catat = () => localStorage.setItem(KUNCI_AKTIF, String(Date.now()));

    const tokenCsrf = () => {
        const kuki = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
        return kuki ? decodeURIComponent(kuki.split('=')[1]) : '';
    };

    const logout = (otomatis) => {
        if (keluar) return;
        keluar = true;
        localStorage.setItem(KUNCI_KELUAR, String(Date.now()));
        router.post('/logout', otomatis ? { otomatis: 1 } : {});
    };

    const tetap = async () => {
        catat();
        tampil = false;
        try {
            const res = await fetch('/sesi/perpanjang', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-XSRF-TOKEN': tokenCsrf(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });
            // Sesi di server ternyata sudah habis (mis. laptop tertidur lama): ke halaman login.
            if (res.status === 401 || res.status === 419) window.location.href = '/login';
        } catch {
            // Jaringan putus: biarkan, permintaan berikutnya yang akan memperpanjang sesi.
        }
    };

    const formatSisa = (ms) => {
        const detik = Math.max(0, Math.ceil(ms / 1000));
        return `${Math.floor(detik / 60)}:${String(detik % 60).padStart(2, '0')}`;
    };

    onMount(() => {
        catat();

        // Gerakan mouse dll. sangat sering; cukup dicatat paling sering tiap 5 detik.
        let terakhirCatat = 0;
        const aktivitas = () => {
            if (tampil || keluar) return; // saat pop-up tampil, hanya tombol yang dihitung
            const kini = Date.now();
            if (kini - terakhirCatat > 5000) {
                terakhirCatat = kini;
                catat();
            }
        };
        const acara = ['mousemove', 'mousedown', 'keydown', 'wheel', 'scroll', 'touchstart'];
        acara.forEach((a) => window.addEventListener(a, aktivitas, { passive: true }));

        const detak = setInterval(() => {
            if (keluar) return;
            const diam = Date.now() - baca();

            if (diam < BATAS_DIAM) {
                tampil = false; // ada aktivitas (mungkin di tab lain)
                return;
            }

            sisa = BATAS_DIAM + HITUNG_MUNDUR - diam;
            if (sisa <= 0) logout(true);
            else tampil = true;
        }, 1000);

        // Tab lain logout: tab ini ikut ke halaman login.
        const dariTabLain = (e) => {
            if (e.key === KUNCI_KELUAR && !keluar) {
                keluar = true;
                window.location.href = '/login';
            }
        };
        window.addEventListener('storage', dariTabLain);

        return () => {
            acara.forEach((a) => window.removeEventListener(a, aktivitas));
            window.removeEventListener('storage', dariTabLain);
            clearInterval(detak);
        };
    });
</script>

<Modal show={tampil} closeable={false} maxWidth="md">
    <div class="px-6 pt-6 pb-2 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">
            <Icon name="clock" size={24} />
        </div>
        <h2 class="mt-4 text-base font-semibold text-slate-900">{t('Sesi Anda hampir berakhir')}</h2>
        <p class="mt-1 text-sm text-slate-500">{t('Tidak ada aktivitas di ERP. Apakah Anda ingin tetap di dalam ERP? Anda akan keluar otomatis dalam')}</p>
        <p class="mt-3 text-3xl font-semibold text-slate-900 tabular-nums">{formatSisa(sisa)}</p>
    </div>
    <div class="flex flex-col-reverse gap-2 px-6 pt-4 pb-6 sm:flex-row sm:justify-center">
        <AppButton variant="secondary" icon="logout" loading={keluar} onclick={() => logout(false)}>{t('Logout')}</AppButton>
        <AppButton icon="check" disabled={keluar} onclick={tetap}>{t('Tetap di dalam ERP')}</AppButton>
    </div>
</Modal>
