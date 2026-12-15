<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import ToggleInput from '../UI/ToggleInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, role = null, onclose = undefined } = $props();

    const blankData = () => ({
        name: '',
        slug: '',
        description: '',
        is_active: true,
        sort_order: 0,
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(role));
    const isLocked = $derived(Boolean(role?.is_locked));

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = role
                ? {
                      name: role.name ?? '',
                      slug: role.slug ?? '',
                      description: role.description ?? '',
                      is_active: Boolean(role.is_active),
                      sort_order: role.sort_order ?? 0,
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
            router.put(`/master/role/${role.id}`, data, options);
        } else {
            router.post('/master/role', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Role' : 'Tambah Role'}
    subtitle={isEdit
        ? 'Hak akses diatur di halaman terpisah'
        : 'Setelah disimpan Anda akan diarahkan ke pengaturan hak akses'}
    maxWidth="lg"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <InputGroup label="Nama Role" error={errors.name} required>
            <TextInput
                value={data.name}
                oninput={(value) => (data.name = value)}
                placeholder="Contoh: Koordinator Kelas"
                invalid={Boolean(errors.name)}
            />
        </InputGroup>

        <InputGroup
            label="Slug"
            error={errors.slug}
            hint={isLocked ? 'Slug role sistem tidak bisa diubah.' : 'Kosongkan untuk dibuat otomatis dari nama role.'}
        >
            <TextInput
                value={data.slug}
                oninput={(value) => (data.slug = value)}
                disabled={isLocked}
                placeholder="koordinator-kelas"
                invalid={Boolean(errors.slug)}
            />
        </InputGroup>

        <InputGroup label="Keterangan" error={errors.description}>
            <TextInput
                value={data.description}
                oninput={(value) => (data.description = value)}
                placeholder="Ringkasan tugas role ini"
                invalid={Boolean(errors.description)}
            />
        </InputGroup>

        <InputGroup label="Urutan Tampil" error={errors.sort_order} hint="Angka kecil tampil lebih dulu">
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
                disabled={isLocked}
                label="Role aktif"
                description="Role non-aktif tidak bisa dipilih saat menambah pengguna."
            />
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan & Atur Hak Akses')}
        </AppButton>
    {/snippet}
</Modal>
