<script>
    import { router } from '@inertiajs/svelte';
    import PageHeader from '../../Components/UI/PageHeader.svelte';
    import AppButton from '../../Components/UI/AppButton.svelte';
    import InputGroup from '../../Components/UI/InputGroup.svelte';
    import TextInput from '../../Components/UI/TextInput.svelte';
    import { t } from '../../lib/i18n.js';

    let { profile } = $props();

    let profileData = $state({
        name: profile.name ?? '',
        email: profile.email ?? '',
        phone: profile.phone ?? '',
    });

    let passwordData = $state({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    let profileErrors = $state({});
    let passwordErrors = $state({});
    let savingProfile = $state(false);
    let savingPassword = $state(false);

    const updateProfile = (event) => {
        event?.preventDefault();

        router.put('/profil', profileData, {
            preserveScroll: true,
            onStart: () => (savingProfile = true),
            onFinish: () => (savingProfile = false),
            onError: (errors) => (profileErrors = errors),
            onSuccess: () => (profileErrors = {}),
        });
    };

    const updatePassword = (event) => {
        event?.preventDefault();

        router.put('/profil/password', passwordData, {
            preserveScroll: true,
            onStart: () => (savingPassword = true),
            onFinish: () => (savingPassword = false),
            onError: (errors) => (passwordErrors = errors),
            onSuccess: () => {
                passwordErrors = {};
                passwordData = {
                    current_password: '',
                    password: '',
                    password_confirmation: '',
                };
            },
        });
    };
</script>

<svelte:head>
    <title>{t('Profil Saya')} - ERP Intron</title>
</svelte:head>

<PageHeader
    title={t('Profil Saya')}
    description={t('Perbarui data pribadi dan password akun Anda.')}
/>

<div class="grid gap-5 lg:grid-cols-3">
    <!-- Informasi kepegawaian -->
    <div class="card h-fit p-5">
        <h2 class="text-sm font-semibold text-slate-900">
            {t('Informasi Kepegawaian')}
        </h2>
        <p class="mt-0.5 text-xs text-slate-500">
            {t('Data ini hanya bisa diubah oleh HRD atau administrator.')}
        </p>

        <dl class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{t('Nomor Induk')}</dt>
                <dd class="font-medium text-slate-800">
                    {profile.employee_number ?? '-'}
                </dd>
            </div>

            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{t('Jabatan')}</dt>
                <dd class="font-medium text-slate-800">
                    {profile.position ?? '-'}
                </dd>
            </div>

            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{t('Role')}</dt>
                <dd class="font-medium text-slate-800">
                    {profile.role ?? '-'}
                </dd>
            </div>

            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{t('Divisi')}</dt>
                <dd class="font-medium text-slate-800">
                    {profile.division ?? '-'}
                </dd>
            </div>

            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{t('Tanggal Masuk')}</dt>
                <dd class="font-medium text-slate-800">
                    {profile.joined_at ?? '-'}
                </dd>
            </div>

            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{t('Login Terakhir')}</dt>
                <dd class="font-medium text-slate-800">
                    {profile.last_login_at ?? '-'}
                </dd>
            </div>
        </dl>
    </div>

    <div class="space-y-5 lg:col-span-2">
        <!-- Data pribadi -->
        <form class="card p-5" onsubmit={updateProfile}>
            <h2 class="text-sm font-semibold text-slate-900">
                {t('Data Pribadi')}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {t('Perbarui informasi pribadi Anda. Username hanya dapat diubah oleh administrator.')}
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <InputGroup label="Nama Lengkap" error={profileErrors.name} required>
                    <TextInput
                        value={profileData.name}
                        oninput={(value) => (profileData.name = value)}
                        invalid={Boolean(profileErrors.name)}
                    />
                </InputGroup>

                <InputGroup label="Username">
                    <TextInput
                        type="text"
                        value={profile.username ?? ''}
                        disabled
                        autocomplete="off"
                    />
                </InputGroup>

                <InputGroup label="Email" error={profileErrors.email}>
                    <TextInput
                        type="email"
                        value={profileData.email}
                        oninput={(value) => (profileData.email = value)}
                        invalid={Boolean(profileErrors.email)}
                        placeholder="pegawai@intronglobal.com"
                    />
                </InputGroup>

                <InputGroup label="Nomor Telepon" error={profileErrors.phone}>
                    <TextInput
                        value={profileData.phone}
                        oninput={(value) => (profileData.phone = value)}
                        placeholder="08xxxxxxxxxx"
                    />
                </InputGroup>
            </div>

            <div class="mt-5 flex justify-end">
                <AppButton type="submit" loading={savingProfile}>
                    {t('Simpan Perubahan')}
                </AppButton>
            </div>
        </form>

        <!-- Ganti password -->
        <form class="card p-5" onsubmit={updatePassword}>
            <h2 class="text-sm font-semibold text-slate-900">
                {t('Ganti Password')}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {t('Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.')}
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <InputGroup
                    label="Password Saat Ini"
                    error={passwordErrors.current_password}
                    required
                >
                    <TextInput
                        type="password"
                        autocomplete="current-password"
                        value={passwordData.current_password}
                        oninput={(value) => (passwordData.current_password = value)}
                        invalid={Boolean(passwordErrors.current_password)}
                    />
                </InputGroup>

                <div class="hidden sm:block"></div>

                <InputGroup
                    label="Password Baru"
                    error={passwordErrors.password}
                    required
                >
                    <TextInput
                        type="password"
                        autocomplete="new-password"
                        value={passwordData.password}
                        oninput={(value) => (passwordData.password = value)}
                        invalid={Boolean(passwordErrors.password)}
                    />
                </InputGroup>

                <InputGroup label="Konfirmasi Password Baru" required>
                    <TextInput
                        type="password"
                        autocomplete="new-password"
                        value={passwordData.password_confirmation}
                        oninput={(value) => (passwordData.password_confirmation = value)}
                    />
                </InputGroup>
            </div>

            <div class="mt-5 flex justify-end">
                <AppButton type="submit" loading={savingPassword}>
                    {t('Ubah Password')}
                </AppButton>
            </div>
        </form>
    </div>
</div>
```