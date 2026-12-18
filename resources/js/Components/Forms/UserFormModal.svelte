<script>
    import { page, router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import ToggleInput from '../UI/ToggleInput.svelte';
    import { isSuperAdmin } from '../../lib/permissions.js';
    import { t } from '../../lib/i18n.js';

    let { show = false, user = null, roles = [], divisions = [], jabatan = [], atasan = [], onclose = undefined } = $props();

    const blankData = () => ({
        name: '',
        username: '',
        email: '',
        employee_number: '',
        password: '',
        password_confirmation: '',
        phone: '',
        jabatan_id: '',
        atasan_id: '',
        role_id: '',
        division_id: '',
        is_active: true,
        tanpa_kpi: false,
        joined_at: '',
    });

    let data = $state(blankData());
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const isEdit = $derived(Boolean(user));

    const roleOptions = $derived(
        roles
            .filter((role) => !role.is_superadmin || isSuperAdmin($page))
            .map((role) => ({ value: role.id, label: role.name })),
    );

    const divisionOptions = $derived(
        divisions.map((division) => ({ value: division.id, label: `${division.name} (${division.code})` })),
    );

    const jabatanOptions = $derived(jabatan.map((j) => ({ value: j.id, label: j.nama })));

    // Diri sendiri dikeluarkan dari daftar, supaya tidak bisa jadi atasan
    // bagi dirinya sendiri.
    const atasanOptions = $derived(
        atasan
            .filter((a) => !user || a.id !== user.id)
            .map((a) => ({ value: a.id, label: `${a.name} (${a.username})` })),
    );

    // Isi ulang form setiap kali modal dibuka.
    $effect(() => {
        if (show && !wasOpen) {
            errors = {};

            data = user
                ? {
                      ...blankData(),
                      name: user.name ?? '',
                      username: user.username ?? '',
                      email: user.email ?? '',
                      employee_number: user.employee_number ?? '',
                      phone: user.phone ?? '',
                      jabatan_id: user.jabatan_id ?? '',
                      atasan_id: user.atasan_id ?? '',
                      role_id: user.role_id ?? '',
                      division_id: user.division_id ?? '',
                      is_active: Boolean(user.is_active),
                      tanpa_kpi: Boolean(user.tanpa_kpi),
                      joined_at: user.joined_at ?? '',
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
            router.put(`/master/pengguna/${user.id}`, data, options);
        } else {
            router.post('/master/pengguna', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna'}
    subtitle={isEdit ? t('Memperbarui data :nama', { nama: user?.name ?? '' }) : 'Buat akun baru beserta role dan divisinya'}
    maxWidth="2xl"
    {onclose}
>
    <form id="user-form" class="space-y-5" onsubmit={submit}>
        <div class="grid gap-4 sm:grid-cols-2">
            <InputGroup label="Nama Lengkap" error={errors.name} required>
                <TextInput
                    value={data.name}
                    oninput={(value) => (data.name = value)}
                    placeholder="Contoh: Budi Santoso"
                    invalid={Boolean(errors.name)}
                />
            </InputGroup>

            <InputGroup label="Username" error={errors.username} required>
                <TextInput
                    value={data.username}
                    oninput={(value) => (data.username = value)}
                    placeholder="Contoh: andi.syahputra"
                    invalid={Boolean(errors.username)}
                />
            </InputGroup>

            <InputGroup label="Email" error={errors.email} hint="Opsional">
                <TextInput
                    type="email"
                    value={data.email}
                    oninput={(value) => (data.email = value)}
                    placeholder="nama@intronglobal.co.id"
                    invalid={Boolean(errors.email)}
                />
            </InputGroup>

            <InputGroup label="Nomor Induk" error={errors.employee_number} hint="Opsional, contoh: IGI-0021">
                <TextInput
                    value={data.employee_number}
                    oninput={(value) => (data.employee_number = value)}
                    invalid={Boolean(errors.employee_number)}
                />
            </InputGroup>

            <InputGroup label="Nomor Telepon" error={errors.phone}>
                <TextInput
                    value={data.phone}
                    oninput={(value) => (data.phone = value)}
                    placeholder="08xxxxxxxxxx"
                    invalid={Boolean(errors.phone)}
                />
            </InputGroup>

            <InputGroup label="Role" error={errors.role_id} required>
                <SelectInput
                    value={data.role_id}
                    options={roleOptions}
                    placeholder="Pilih role"
                    onchange={(value) => (data.role_id = value)}
                    invalid={Boolean(errors.role_id)}
                />
            </InputGroup>

            <InputGroup label="Divisi" error={errors.division_id}>
                <SelectInput
                    value={data.division_id}
                    options={divisionOptions}
                    placeholder="Pilih divisi"
                    onchange={(value) => (data.division_id = value)}
                    invalid={Boolean(errors.division_id)}
                />
            </InputGroup>

            <InputGroup
                label="Jabatan"
                error={errors.jabatan_id}
                hint="Diambil dari Master Jabatan. Menentukan indikator KPI orang ini."
            >
                <SelectInput
                    value={data.jabatan_id}
                    options={jabatanOptions}
                    placeholder="Pilih jabatan"
                    onchange={(value) => (data.jabatan_id = value)}
                    invalid={Boolean(errors.jabatan_id)}
                />
            </InputGroup>

            <InputGroup label="Atasan" error={errors.atasan_id} hint="Penilai tahap kedua di KPI.">
                <SelectInput
                    value={data.atasan_id}
                    options={atasanOptions}
                    placeholder="Pilih atasan"
                    onchange={(value) => (data.atasan_id = value)}
                    invalid={Boolean(errors.atasan_id)}
                />
            </InputGroup>

            <InputGroup label="Tanggal Masuk" error={errors.joined_at}>
                <TextInput
                    type="date"
                    value={data.joined_at}
                    oninput={(value) => (data.joined_at = value)}
                    invalid={Boolean(errors.joined_at)}
                />
            </InputGroup>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="mb-3 text-sm font-medium text-slate-700">
                {isEdit ? t('Ganti Password (opsional)') : t('Password Akun')}
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <InputGroup
                    label="Password"
                    error={errors.password}
                    required={!isEdit}
                    hint="Minimal 8 karakter, kombinasi huruf dan angka"
                >
                    <TextInput
                        type="password"
                        autocomplete="new-password"
                        value={data.password}
                        oninput={(value) => (data.password = value)}
                        invalid={Boolean(errors.password)}
                    />
                </InputGroup>

                <InputGroup label="Konfirmasi Password" required={!isEdit}>
                    <TextInput
                        type="password"
                        autocomplete="new-password"
                        value={data.password_confirmation}
                        oninput={(value) => (data.password_confirmation = value)}
                    />
                </InputGroup>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 p-4">
            <ToggleInput
                checked={data.is_active}
                onchange={(value) => (data.is_active = value)}
                label="Akun aktif"
                description="Akun non-aktif tidak bisa login ke sistem."
            />
        </div>

        {#if isSuperAdmin($page)}
            <div class="rounded-xl border border-slate-200 p-4">
                <ToggleInput
                    checked={data.tanpa_kpi}
                    onchange={(value) => (data.tanpa_kpi = value)}
                    label="Sembunyikan dari KPI"
                    description="Pengguna ini tidak dinilai KPI (mis. Manajer): tidak muncul di daftar Tim Saya atasan dan tidak bisa dibuatkan evaluasi KPI."
                />
            </div>
        {/if}
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? t('Simpan Perubahan') : t('Simpan Pengguna')}
        </AppButton>
    {/snippet}
</Modal>