<script>
    import { router } from '@inertiajs/svelte';
    import AppButton from '../../Components/UI/AppButton.svelte';
    import Icon from '../../Components/UI/Icon.svelte';
    import FlashMessages from '../../Components/UI/FlashMessages.svelte';
    import { t, locale, gantiBahasa } from '../../lib/i18n.js';

    let data = $state({ username: '', password: '', remember: false });
    let errors = $state({});
    let processing = $state(false);
    let lihatPassword = $state(false);
    let capsLock = $state(false);

    const year = new Date().getFullYear();
    const bahasaAktif = locale();

    // Username & password peka huruf besar/kecil, jadi ingatkan bila Caps Lock menyala.
    const cekCaps = (event) => (capsLock = Boolean(event.getModifierState?.('CapsLock')));

    const submit = (event) => {
        event?.preventDefault();

        router.post('/login', data, {
            onStart: () => (processing = true),
            onFinish: () => {
                processing = false;
                data.password = '';
            },
            onError: (received) => (errors = received),
        });
    };

    const kelasInput = (salah) =>
        `w-full rounded-xl border bg-white py-2.5 pr-3 pl-10 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-4 ${
            salah ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/15'
        }`;
</script>

<svelte:head>
    <title>{t('Masuk')} - ERP Intron</title>
</svelte:head>

<div class="relative flex min-h-screen flex-col overflow-hidden bg-gradient-to-br from-sidebar-900 via-sidebar-900 to-brand-900">
    <!-- Ornamen latar -->
    <div class="pointer-events-none absolute -top-32 -left-32 h-[28rem] w-[28rem] rounded-full bg-brand-500/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 -bottom-40 h-[30rem] w-[30rem] rounded-full bg-brand-700/20 blur-3xl"></div>
    <div
        class="pointer-events-none absolute inset-0 opacity-[0.07]"
        style="background-image: radial-gradient(circle, #fff 1px, transparent 1px); background-size: 24px 24px;"
    ></div>

    <!-- Bahasa -->
    <div class="relative flex justify-end p-4 sm:p-6">
        <div class="flex gap-1 rounded-lg border border-white/15 bg-white/10 p-1 backdrop-blur">
            {#each [{ kode: 'id', label: 'ID', judul: 'Bahasa Indonesia' }, { kode: 'ja', label: 'JP', judul: '日本語' }] as b (b.kode)}
                <button
                    type="button"
                    title={b.judul}
                    class="rounded-md px-2.5 py-1 text-xs font-semibold transition {bahasaAktif === b.kode ? 'bg-white text-brand-700' : 'text-slate-200 hover:bg-white/10'}"
                    onclick={() => bahasaAktif !== b.kode && gantiBahasa(b.kode)}
                >
                    {b.label}
                </button>
            {/each}
        </div>
    </div>

    <!-- Kartu login di tengah -->
    <main class="relative flex flex-1 items-center justify-center px-4 pb-10">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white p-2.5 shadow-xl shadow-brand-950/40">
                    <img src="/images/logo-iga.png" alt="Logo Intron Global Academy" class="h-full w-full object-contain" />
                </span>
                <p class="mt-3 text-sm font-semibold text-white">PT Intron Global Indonesia</p>
                <p class="text-xs text-slate-300">LPK Intron Global Academy · {t('Sistem ERP Internal')}</p>
            </div>

            <div class="rounded-2xl bg-white p-7 shadow-2xl shadow-brand-950/50 ring-1 ring-white/10 sm:p-8">
                <div class="mb-6 text-center">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{t('Masuk ke akun Anda')}</h1>
                    <p class="mt-1.5 text-sm text-slate-500">{t('Gunakan username dan password yang sudah didaftarkan administrator.')}</p>
                </div>

                <form class="space-y-4" onsubmit={submit}>
                    <div>
                        <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">{t('Username')}</label>
                        <div class="relative">
                            <Icon name="user" size={17} class="absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                id="username"
                                type="text"
                                autocomplete="username"
                                autocapitalize="off"
                                spellcheck="false"
                                class={kelasInput(errors.username)}
                                placeholder={t('Masukkan username')}
                                value={data.username}
                                oninput={(e) => (data.username = e.currentTarget.value)}
                                onkeydown={cekCaps}
                                onkeyup={cekCaps}
                            />
                        </div>
                        {#if errors.username}<p class="mt-1.5 text-xs font-medium text-rose-600">{errors.username}</p>{/if}
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">{t('Password')}</label>
                        <div class="relative">
                            <Icon name="key" size={17} class="absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                id="password"
                                type={lihatPassword ? 'text' : 'password'}
                                autocomplete="current-password"
                                class="{kelasInput(errors.password)} pr-11"
                                placeholder="••••••••"
                                value={data.password}
                                oninput={(e) => (data.password = e.currentTarget.value)}
                                onkeydown={cekCaps}
                                onkeyup={cekCaps}
                            />
                            <button
                                type="button"
                                class="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                title={lihatPassword ? t('Sembunyikan password') : t('Tampilkan password')}
                                aria-label={lihatPassword ? t('Sembunyikan password') : t('Tampilkan password')}
                                onclick={() => (lihatPassword = !lihatPassword)}
                            >
                                <Icon name={lihatPassword ? 'eye' : 'lock'} size={16} />
                            </button>
                        </div>
                        {#if errors.password}<p class="mt-1.5 text-xs font-medium text-rose-600">{errors.password}</p>{/if}
                    </div>

                    {#if capsLock}
                        <p class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <Icon name="alert" size={14} /> {t('Caps Lock aktif. Username dan password membedakan huruf besar & kecil.')}
                        </p>
                    {/if}

                    <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onchange={(e) => (data.remember = e.currentTarget.checked)}
                            class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                        />
                        {t('Ingat saya di perangkat ini')}
                    </label>

                    <AppButton type="submit" block loading={processing}>{t('Masuk')}</AppButton>
                </form>

                <p class="mt-6 flex items-center justify-center gap-1.5 border-t border-slate-100 pt-5 text-center text-xs text-slate-500">
                    <Icon name="info" size={13} />
                    {t('Lupa password? Hubungi administrator sistem untuk melakukan reset.')}
                </p>
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">&copy; {year} PT Intron Global Indonesia. {t('Penggunaan internal.')}</p>
        </div>
    </main>

    <FlashMessages />
</div>
