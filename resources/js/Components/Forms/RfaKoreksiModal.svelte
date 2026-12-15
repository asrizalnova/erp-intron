<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, opsi = {}, onclose = undefined } = $props();

    let data = $state({ form_no: '', kategori_biaya: '' });
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = {
                form_no: item?.form_no ?? '',
                kategori_biaya: item?.kategori_biaya ?? '',
            };
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        router.patch(`/rfa/review/${item.id}/koreksi`, data, {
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

<Modal {show} title="Koreksi Nomor & Kategori" subtitle={item?.nama_proyek} maxWidth="lg" {onclose}>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup
            label="Nomor RFA"
            error={errors.form_no}
            hint="Dibuat otomatis saat diajukan. Ubah hanya kalau salah ketik atau bentrok."
            required
        >
            <TextInput
                value={data.form_no}
                oninput={(value) => (data.form_no = value)}
                invalid={Boolean(errors.form_no)}
            />
        </InputGroup>

        <InputGroup
            label="Kategori Biaya"
            error={errors.kategori_biaya}
            hint="Menentukan OPEX atau CAPEX di laporan, dan apakah wajib LPJ."
            required
        >
            <SelectInput
                value={data.kategori_biaya}
                options={(opsi.kategori ?? []).map((k) => ({ value: k, label: k }))}
                placeholder="Pilih kategori"
                onchange={(value) => (data.kategori_biaya = value)}
                invalid={Boolean(errors.kategori_biaya)}
            />
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>{t('Simpan Koreksi')}</AppButton>
    {/snippet}
</Modal>