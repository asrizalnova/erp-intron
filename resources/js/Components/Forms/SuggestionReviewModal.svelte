<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, opsi = {}, onclose = undefined } = $props();

    const blankData = () => ({
        status_reward: '',
        catatan_hr: '',
        no_registrasi_ss: '',
        tgl_efektif: '',
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const wajibCatatan = $derived(data.status_reward === 'Tidak Terpilih');

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = item
                ? {
                      status_reward: item.status_reward ?? '',
                      catatan_hr: item.catatan_hr ?? '',
                      no_registrasi_ss: item.no_registrasi_ss ?? '',
                      tgl_efektif: item.tgl_efektif ?? '',
                  }
                : blankData();
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        router.patch(`/kaizen/${item.id}/tinjau`, data, {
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

<Modal {show} title="Tinjau Usulan Kaizen" subtitle={item?.judul_ss} maxWidth="2xl" {onclose}>
    <form class="space-y-4" onsubmit={submit}>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
            <p class="text-xs text-slate-500">{t('Pengaju')}</p>
            <p class="font-medium text-slate-800">{item?.nama_pengaju} ({item?.jabatan_pengaju || 'tanpa jabatan'})</p>

            <p class="mt-3 text-xs text-slate-500">{t('Keterangan')}</p>
            <p class="whitespace-pre-line text-slate-700">{item?.keterangan_hasil}</p>
        </div>

        <InputGroup label="Status Reward" error={errors.status_reward} required>
            <SelectInput
                value={data.status_reward}
                options={(opsi.status ?? []).map((s) => ({ value: s, label: s }))}
                placeholder="Pilih status"
                onchange={(value) => (data.status_reward = value)}
                invalid={Boolean(errors.status_reward)}
            />
        </InputGroup>

        <InputGroup
            label="Catatan HR"
            error={errors.catatan_hr}
            hint={wajibCatatan
                ? 'Wajib diisi kalau usulan tidak terpilih, supaya pengaju tahu apa yang kurang.'
                : 'Opsional.'}
            required={wajibCatatan}
        >
            <textarea
                rows="3"
                maxlength="2000"
                class="form-input-base {errors.catatan_hr ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                value={data.catatan_hr}
                oninput={(event) => (data.catatan_hr = event.currentTarget.value)}
            ></textarea>
        </InputGroup>

        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup
                label="Nomor Registrasi"
                error={errors.no_registrasi_ss}
                hint="Dibuat otomatis saat diajukan. Diubah hanya kalau perlu dikoreksi."
            >
                <TextInput
                    value={data.no_registrasi_ss}
                    oninput={(value) => (data.no_registrasi_ss = value)}
                    invalid={Boolean(errors.no_registrasi_ss)}
                />
            </InputGroup>

            <InputGroup
                label="Tanggal Efektif"
                error={errors.tgl_efektif}
                hint="Kapan usulan ini mulai diterapkan."
            >
                <TextInput
                    type="date"
                    value={data.tgl_efektif}
                    oninput={(value) => (data.tgl_efektif = value)}
                    invalid={Boolean(errors.tgl_efektif)}
                />
            </InputGroup>
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>{t('Simpan Penilaian')}</AppButton>
    {/snippet}
</Modal>