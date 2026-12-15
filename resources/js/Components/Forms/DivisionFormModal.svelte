<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import ToggleInput from '../UI/ToggleInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, division = null, onclose = undefined } = $props();

    const blankData = () => ({
        name: '',
        code: '',
        description: '',
        is_active: true,
        sort_order: 0,
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(division));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = division
                ? {
                      name: division.name ?? '',
                      code: division.code ?? '',
                      description: division.description ?? '',
                      is_active: Boolean(division.is_active),
                      sort_order: division.sort_order ?? 0,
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
            router.put(`/master/divisi/${division.id}`, data, options);
        } else {
            router.post('/master/divisi', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Divisi' : 'Tambah Divisi'}
    subtitle="Divisi dipakai untuk mengelompokkan pengguna berdasarkan departemen"
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Nama Divisi" error={errors.name} required>
            <TextInput
                value={data.name}
                oninput={(value) => (data.name = value)}
                placeholder="Contoh: Marketing"
                invalid={Boolean(errors.name)}
            />
        </InputGroup>

        <InputGroup label="Kode Divisi" error={errors.code} required hint="Huruf kapital, contoh: MKT">
            <TextInput
                value={data.code}
                oninput={(value) => (data.code = value.toUpperCase())}
                placeholder="MKT"
                invalid={Boolean(errors.code)}
            />
        </InputGroup>

        <InputGroup label="Keterangan" error={errors.description}>
            <TextInput
                value={data.description}
                oninput={(value) => (data.description = value)}
                placeholder="Contoh: Content creator, digital marketing, dan IT"
                invalid={Boolean(errors.description)}
            />
        </InputGroup>

        <InputGroup label="Urutan Tampil" error={errors.sort_order}>
            <TextInput
                type="number"
                value={data.sort_order}
                oninput={(value) => (data.sort_order = value)}
                invalid={Boolean(errors.sort_order)}
            />
        </InputGroup>

        <div class="rounded-xl border border-slate-200 p-4">
            <ToggleInput
                checked={data.is_active}
                onchange={(value) => (data.is_active = value)}
                label="Divisi aktif"
                description="Divisi non-aktif tidak muncul saat menambah pengguna."
            />
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Divisi')}
        </AppButton>
    {/snippet}
</Modal>
