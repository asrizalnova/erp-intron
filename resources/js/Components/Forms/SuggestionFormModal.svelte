<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, opsi = {}, onclose = undefined } = $props();

    const blankData = () => ({
        kriteria_ss: '',
        judul_ss: '',
        keterangan_hasil: '',
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(item));
    const penjelasan = $derived(opsi.penjelasan_kriteria?.[data.kriteria_ss] ?? '');

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = item
                ? {
                      kriteria_ss: item.kriteria_ss,
                      judul_ss: item.judul_ss,
                      keterangan_hasil: item.keterangan_hasil,
                  }
                : blankData();
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        const options = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => (errors = received),
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        };

        if (isEdit) {
            router.put(`/kaizen/${item.id}`, data, options);
        } else {
            router.post('/kaizen', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Usulan Kaizen' : 'Ajukan Usulan Kaizen'}
    subtitle={isEdit ? item?.no_registrasi_ss : 'Nomor registrasi dibuat otomatis setelah disimpan'}
    maxWidth="2xl"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Kriteria" error={errors.kriteria_ss} hint={penjelasan} required>
            <div class="flex flex-wrap gap-2">
                {#each opsi.kriteria ?? [] as k (k)}
                    <button
                        type="button"
                        class="rounded-lg border px-3 py-1.5 text-sm transition {data.kriteria_ss === k
                            ? 'border-brand-600 bg-brand-50 font-medium text-brand-700'
                            : 'border-slate-200 text-slate-600 hover:border-brand-300'}"
                        onclick={() => (data.kriteria_ss = k)}
                    >
                        {k}
                    </button>
                {/each}
            </div>
        </InputGroup>

        <InputGroup label="Judul Usulan" error={errors.judul_ss} required>
            <TextInput
                value={data.judul_ss}
                oninput={(value) => (data.judul_ss = value)}
                placeholder="Contoh: Rak berkas siswa dipisah per angkatan"
                invalid={Boolean(errors.judul_ss)}
            />
        </InputGroup>

        <InputGroup
            label="Keterangan Hasil"
            error={errors.keterangan_hasil}
            hint="Jelaskan kondisi sekarang, usulan perbaikannya, dan hasil yang diharapkan."
            required
        >
            <textarea
                rows="6"
                maxlength="5000"
                class="form-input-base {errors.keterangan_hasil ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                placeholder={t('Sekarang berkas siswa dicampur satu rak, jadi mencari satu berkas bisa sepuluh menit. Kalau dipisah per angkatan dan diberi label, pencarian jadi di bawah satu menit.')}
                value={data.keterangan_hasil}
                oninput={(event) => (data.keterangan_hasil = event.currentTarget.value)}
            ></textarea>
        </InputGroup>

        <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            {t('Foto kondisi sebelum dan setelah diunggah di kartu usulan, setelah usulan ini tersimpan.')}
        </p>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Ajukan Usulan')}
        </AppButton>
    {/snippet}
</Modal>