<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, jabatan = '', opsi = {}, onclose = undefined } = $props();

    const blankData = () => ({
        jabatan: jabatan ?? '',
        jenis: '',
        area_fokus: '',
        kpi_target: '',
        bobot: '',
        urutan: 1,
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(item));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = item
                ? {
                      jabatan: item.jabatan,
                      jenis: item.jenis,
                      area_fokus: item.area_fokus,
                      kpi_target: item.kpi_target,
                      bobot: item.bobot,
                      urutan: item.urutan,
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
            router.put(`/kpi/indikator/${item.id}`, data, options);
        } else {
            router.post('/kpi/indikator', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Indikator KPI' : 'Tambah Indikator KPI'}
    subtitle={data.jabatan}
    maxWidth="2xl"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup
                label="Jenis"
                error={errors.jenis}
                hint="Teknis dan Personaliti punya jatah bobot sendiri."
                required
            >
                <SelectInput
                    value={data.jenis}
                    options={(opsi.jenis ?? []).map((j) => ({ value: j, label: j }))}
                    placeholder="Pilih jenis"
                    onchange={(value) => (data.jenis = value)}
                    invalid={Boolean(errors.jenis)}
                />
            </InputGroup>

            <InputGroup label="Area Fokus" error={errors.area_fokus} required>
                <TextInput
                    value={data.area_fokus}
                    oninput={(value) => (data.area_fokus = value)}
                    placeholder="Contoh: Ketepatan Waktu Laporan"
                    invalid={Boolean(errors.area_fokus)}
                />
            </InputGroup>

            <InputGroup label="Bobot (%)" error={errors.bobot} required>
                <TextInput
                    type="number"
                    value={data.bobot}
                    oninput={(value) => (data.bobot = value)}
                    placeholder="Contoh: 10"
                    invalid={Boolean(errors.bobot)}
                />
            </InputGroup>

            <InputGroup label="Urutan Tampil" error={errors.urutan} required>
                <TextInput
                    type="number"
                    value={data.urutan}
                    oninput={(value) => (data.urutan = value)}
                    invalid={Boolean(errors.urutan)}
                />
            </InputGroup>
        </div>

        <InputGroup
            label="Target KPI"
            error={errors.kpi_target}
            hint="Tulis sekonkret mungkin, karena ini yang dibaca saat menilai."
            required
        >
            <textarea
                rows="3"
                class="form-input-base {errors.kpi_target ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                placeholder="Contoh: Laporan bulanan terkirim maksimal tanggal 5 setiap bulan."
                value={data.kpi_target}
                oninput={(event) => (data.kpi_target = event.currentTarget.value)}
            ></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Indikator')}
        </AppButton>
    {/snippet}
</Modal>