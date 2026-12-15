<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import ToggleInput from '../UI/ToggleInput.svelte';
    import Icon, { ICON_NAMES } from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { show = false, menu = null, parentOptions = [], routeOptions = [], onclose = undefined } = $props();

    // Semua ikon di Components/UI/Icon.svelte, dipilih lewat kisi bergambar.
    let cariIkon = $state('');
    const ikonTampil = $derived(ICON_NAMES.filter((n) => n.toLowerCase().includes(cariIkon.trim().toLowerCase())));

    const blankData = () => ({
        parent_id: '',
        name: '',
        slug: '',
        route: '',
        icon: '',
        sort_order: 0,
        is_active: true,
        description: '',
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(menu));

    const parentSelectOptions = $derived(
        parentOptions
            .filter((option) => !menu || option.id !== menu.id)
            .map((option) => ({ value: option.id, label: option.name })),
    );

    const routeSelectOptions = $derived(routeOptions.map((route) => ({ value: route, label: route })));

    const slugify = (value) =>
        value
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            cariIkon = '';

            data = menu
                ? {
                      parent_id: menu.parent_id ?? '',
                      name: menu.name ?? '',
                      slug: menu.slug ?? '',
                      route: menu.route ?? '',
                      icon: menu.icon ?? '',
                      sort_order: menu.sort_order ?? 0,
                      is_active: Boolean(menu.is_active),
                      description: menu.description ?? '',
                  }
                : blankData();
        }

        wasOpen = show;
    });

    // Saat menambah menu baru, slug mengikuti nama secara otomatis.
    const onNameInput = (value) => {
        data.name = value;

        if (!isEdit) {
            data.slug = slugify(value);
        }
    };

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
            router.put(`/master/menu/${menu.id}`, data, options);
        } else {
            router.post('/master/menu', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Menu' : 'Tambah Menu'}
    subtitle="Slug menu dipakai sebagai identitas hak akses pada role"
    maxWidth="2xl"
    {onclose}
>
    <form class="space-y-4" onsubmit={submit}>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Nama Menu" error={errors.name} required>
                <TextInput
                    value={data.name}
                    oninput={onNameInput}
                    placeholder="Contoh: Data Siswa"
                    invalid={Boolean(errors.name)}
                />
            </InputGroup>

            <InputGroup
                label="Slug"
                error={errors.slug}
                required
                hint={t('Dipakai di middleware permission:{slug},{aksi}')}
            >
                <TextInput
                    value={data.slug}
                    oninput={(value) => (data.slug = value)}
                    placeholder="data-siswa"
                    invalid={Boolean(errors.slug)}
                />
            </InputGroup>

            <InputGroup label="Menu Induk" error={errors.parent_id} hint="Kosongkan untuk menu utama">
                <SelectInput
                    value={data.parent_id}
                    options={parentSelectOptions}
                    placeholder="Tanpa induk (menu utama)"
                    onchange={(value) => (data.parent_id = value)}
                    invalid={Boolean(errors.parent_id)}
                />
            </InputGroup>

            <InputGroup
                label="Route Halaman"
                error={errors.route}
                hint="Kosongkan bila menu ini hanya grup pembungkus"
            >
                <SelectInput
                    value={data.route}
                    options={routeSelectOptions}
                    placeholder="Menu grup (tanpa halaman)"
                    onchange={(value) => (data.route = value)}
                    invalid={Boolean(errors.route)}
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
        </div>

        <InputGroup label="Keterangan" error={errors.description}>
            <TextInput
                value={data.description}
                oninput={(value) => (data.description = value)}
                placeholder="Penjelasan singkat fungsi menu"
            />
        </InputGroup>

        <InputGroup label="Ikon" error={errors.icon}>
            <div class="rounded-xl border border-slate-200 p-3">
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-1.5 text-sm">
                        {#if data.icon}
                            <Icon name={data.icon} size={18} class="text-brand-600" />
                            <span class="font-medium text-slate-700">{data.icon}</span>
                        {:else}
                            <span class="text-slate-500">{t('Tanpa ikon')}</span>
                        {/if}
                    </div>
                    <div class="relative min-w-40 flex-1">
                        <Icon name="search" size={14} class="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
                        <TextInput value={cariIkon} oninput={(v) => (cariIkon = v)} placeholder="Cari ikon..." class="pl-8" />
                    </div>
                    {#if data.icon}
                        <AppButton variant="ghost" icon="close" onclick={() => (data.icon = '')}>{t('Tanpa ikon')}</AppButton>
                    {/if}
                </div>

                <div class="grid max-h-48 grid-cols-6 gap-1.5 overflow-y-auto sm:grid-cols-10">
                    {#each ikonTampil as nama (nama)}
                        <button
                            type="button"
                            title={nama}
                            class="flex aspect-square items-center justify-center rounded-lg border transition {data.icon === nama
                                ? 'border-brand-500 bg-brand-50 text-brand-600'
                                : 'border-transparent text-slate-500 hover:border-slate-200 hover:bg-slate-50 hover:text-slate-800'}"
                            onclick={() => (data.icon = nama)}
                        >
                            <Icon name={nama} size={18} />
                        </button>
                    {:else}
                        <p class="col-span-full py-3 text-center text-xs text-slate-500">{t('Ikon tidak ditemukan.')}</p>
                    {/each}
                </div>
                <p class="mt-2 text-xs text-slate-400">{t(':n ikon tersedia', { n: ICON_NAMES.length })}</p>
            </div>
        </InputGroup>

        <div class="rounded-xl border border-slate-200 p-4">
            <ToggleInput
                checked={data.is_active}
                onchange={(value) => (data.is_active = value)}
                label="Menu aktif"
                description="Menu non-aktif disembunyikan dari sidebar semua pengguna."
            />
        </div>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Menu')}
        </AppButton>
    {/snippet}
</Modal>
