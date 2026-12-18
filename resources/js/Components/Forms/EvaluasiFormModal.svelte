<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, opsi = {}, onclose = undefined } = $props();

    const NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    const namaPeriode = (d) => `${NAMA_BULAN[d.getMonth()]} ${d.getFullYear()}`;

    const periodeDefault = () => namaPeriode(new Date());

    const keInputTanggal = (d) => {
        const dua = (n) => String(n).padStart(2, '0');

        return `${d.getFullYear()}-${dua(d.getMonth() + 1)}-${dua(d.getDate())}T${dua(d.getHours())}:${dua(d.getMinutes())}`;
    };

    // Bawaan: akhir bulan periode jam 23:59. Kalau itu sudah lewat
    // (periode mundur), 7 hari dari sekarang.
    const batasDefault = (periode) => {
        const [nama, tahun] = String(periode).split(' ');
        const bulan = NAMA_BULAN.indexOf(nama);
        let batas = new Date(Number(tahun), bulan + 1, 0, 23, 59);

        if (bulan < 0 || Number.isNaN(batas.getTime()) || batas <= new Date()) {
            batas = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000);
        }

        return keInputTanggal(batas);
    };

    // 12 bulan ke belakang sampai 3 bulan ke depan, terbaru di atas.
    const opsiPeriode = (() => {
        const sekarang = new Date();
        const hasil = [];

        for (let geser = 3; geser >= -12; geser--) {
            const label = namaPeriode(new Date(sekarang.getFullYear(), sekarang.getMonth() + geser, 1));
            hasil.push({ value: label, label });
        }

        return hasil;
    })();

    const blankData = () => ({
        username: '',
        atasan_username: '',
        periode: periodeDefault(),
        batas_mandiri: batasDefault(periodeDefault()),
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const karyawan = $derived(opsi.karyawan ?? []);
    const terpilih = $derived(karyawan.find((k) => k.username === data.username) ?? null);

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            data = blankData();
        }

        wasOpen = show;
    });

    // Atasan diisi otomatis dari data karyawan, tapi tetap bisa diganti HR.
    const pilihKaryawan = (username) => {
        data.username = username;

        const k = karyawan.find((x) => x.username === username);
        data.atasan_username = k?.atasan_username ?? '';
    };

    const submit = (event) => {
        event?.preventDefault();

        router.post('/kpi/evaluasi', data, {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => (errors = received),
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        });
    };
</script>

<Modal {show} title="Buat Evaluasi KPI" subtitle="Satu periode untuk satu karyawan" maxWidth="2xl" {onclose}>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Karyawan" error={errors.username} required>
            <SelectInput
                value={data.username}
                options={karyawan.filter((k) => !k.tanpa_kpi).map((k) => ({
                    value: k.username,
                    label: k.jabatan ? `${k.nama} (${k.jabatan})` : `${k.nama} (${t('belum ada jabatan')})`,
                }))}
                placeholder="Pilih karyawan"
                onchange={pilihKaryawan}
                invalid={Boolean(errors.username)}
            />
        </InputGroup>

        {#if terpilih && !terpilih.jabatan}
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
                {t(':nama belum punya jabatan. Indikator KPI disusun per jabatan, jadi isi dulu jabatannya di menu Pengguna sebelum evaluasi bisa dibuat.', { nama: terpilih.nama })}
            </p>
        {/if}

        <InputGroup
            label="Atasan Penilai"
            error={errors.atasan_username}
            hint="Terisi otomatis dari atasan karyawan, dan dikunci ke evaluasi ini saat disimpan."
            required
        >
            <SelectInput
                value={data.atasan_username}
                options={karyawan
                    .filter((k) => k.username !== data.username)
                    .map((k) => ({ value: k.username, label: k.nama }))}
                placeholder="Pilih atasan penilai"
                onchange={(value) => (data.atasan_username = value)}
                invalid={Boolean(errors.atasan_username)}
            />
        </InputGroup>

        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Periode" error={errors.periode} required>
                <SelectInput
                    value={data.periode}
                    options={opsiPeriode}
                    placeholder="Pilih periode"
                    onchange={(value) => {
                        data.periode = value;
                        data.batas_mandiri = batasDefault(value);
                    }}
                    invalid={Boolean(errors.periode)}
                />
            </InputGroup>

            <InputGroup
                label="Batas Isi Evaluasi Mandiri"
                error={errors.batas_mandiri}
                hint="Lewat dari waktu ini, karyawan tidak bisa mengisi lagi sampai HR memperpanjang."
                required
            >
                <TextInput
                    type="datetime-local"
                    value={data.batas_mandiri}
                    oninput={(value) => (data.batas_mandiri = value)}
                    invalid={Boolean(errors.batas_mandiri)}
                />
            </InputGroup>

            <InputGroup label="Nomor Dokumen" hint="Otomatis: KPI-kode jabatan-inisial nama/bulan/tahun periode/nomor urut karyawan.">
                <TextInput value="" disabled placeholder="Dibuat otomatis saat disimpan" />
            </InputGroup>
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>{t('Buat Evaluasi')}</AppButton>
    {/snippet}
</Modal>