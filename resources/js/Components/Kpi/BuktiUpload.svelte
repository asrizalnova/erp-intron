<script>
    import { router } from '@inertiajs/svelte';
    import Icon from '../UI/Icon.svelte';
    import Badge from '../UI/Badge.svelte';
    import { t } from '../../lib/i18n.js';

    let { indikator, bolehUnggah = false, bolehNilai = false } = $props();

    let input = $state(null);
    let processing = $state(false);
    let pesan = $state('');
    let formTolak = $state(false);
    let keterangan = $state('');

    // preserveState dipertahankan supaya baris evaluasi yang sedang dibuka
    // tidak menutup sendiri setiap kali bukti diunggah atau dinilai.
    const opsiKirim = () => ({
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            processing = true;
            pesan = '';
        },
        onFinish: () => (processing = false),
        onError: (errors) => (pesan = Object.values(errors)[0] ?? t('Gagal memproses berkas.')),
    });

    const unggah = (event) => {
        const berkas = event.currentTarget.files?.[0];

        if (!berkas) return;

        router.post(
            `/kpi/bukti/${indikator.id}`,
            { bukti: berkas },
            {
                ...opsiKirim(),
                forceFormData: true,
                onFinish: () => {
                    processing = false;

                    // Direset supaya memilih berkas yang sama dua kali tetap
                    // memicu event change.
                    if (input) input.value = '';
                },
            },
        );
    };

    const hapus = () => {
        router.delete(`/kpi/bukti/${indikator.id}`, opsiKirim());
    };

    const nilai = (diterima) => {
        // Penolakan wajib disertai alasan, jadi formnya dibuka dulu.
        if (!diterima && !formTolak) {
            formTolak = true;
            return;
        }

        router.patch(
            `/kpi/bukti/${indikator.id}/nilai`,
            {
                bukti_diterima: diterima ? 'Ya' : 'Tidak',
                bukti_keterangan: diterima ? '' : keterangan,
            },
            {
                ...opsiKirim(),
                onSuccess: () => {
                    formTolak = false;
                    keterangan = '';
                },
            },
        );
    };
</script>

<div class="min-w-[180px] space-y-1.5">
    {#if indikator.punya_bukti}
        <div class="flex items-start gap-1.5">
            <Icon name="fileCheck" size={15} class="mt-0.5 shrink-0 text-slate-400" />

            <a
                href={`/kpi/bukti/${indikator.id}`}
                target="_blank"
                rel="noopener"
                class="min-w-0 flex-1 truncate text-xs text-brand-600 underline-offset-2 hover:underline"
                title={indikator.bukti_nama}
            >
                {indikator.bukti_nama}
            </a>

            {#if bolehUnggah}
                <button
                    type="button"
                    class="shrink-0 rounded p-0.5 text-slate-400 transition hover:text-rose-600 disabled:opacity-40"
                    title="Hapus bukti"
                    disabled={processing}
                    onclick={hapus}
                >
                    <Icon name="trash" size={14} />
                </button>
            {/if}
        </div>

        {#if indikator.bukti_diterima === true}
            <Badge variant="green" dot>{t('Bukti diterima')}</Badge>
        {:else if indikator.bukti_diterima === false}
            <Badge variant="red" dot>{t('Bukti ditolak')}</Badge>
            {#if indikator.bukti_keterangan}
                <p class="text-xs text-rose-700">{indikator.bukti_keterangan}</p>
            {/if}
        {:else}
            <Badge variant="slate">{t('Belum dinilai')}</Badge>
        {/if}

        {#if bolehNilai}
            <div class="flex gap-1 pt-0.5">
                <button
                    type="button"
                    class="rounded-lg border border-emerald-200 px-2 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-50 disabled:opacity-40"
                    disabled={processing}
                    onclick={() => nilai(true)}
                >
                    {t('Terima')}
                </button>

                <button
                    type="button"
                    class="rounded-lg border border-rose-200 px-2 py-1 text-xs font-medium text-rose-700 transition hover:bg-rose-50 disabled:opacity-40"
                    disabled={processing}
                    onclick={() => nilai(false)}
                >
                    {t('Tolak')}
                </button>
            </div>

            {#if formTolak}
                <div class="space-y-1 rounded-lg border border-rose-200 bg-rose-50 p-2">
                    <input
                        type="text"
                        maxlength="100"
                        class="w-full rounded-md border border-rose-200 px-2 py-1 text-xs"
                        placeholder={t('Alasan ditolak')}
                        bind:value={keterangan}
                    />

                    <div class="flex gap-1">
                        <button
                            type="button"
                            class="rounded-md bg-rose-600 px-2 py-1 text-xs font-medium text-white transition hover:bg-rose-700 disabled:opacity-40"
                            disabled={processing || keterangan.trim() === ''}
                            onclick={() => nilai(false)}
                        >
                            {t('Simpan')}
                        </button>

                        <button
                            type="button"
                            class="rounded-md px-2 py-1 text-xs text-slate-600 transition hover:bg-white"
                            onclick={() => {
                                formTolak = false;
                                keterangan = '';
                            }}
                        >
                            {t('Batal')}
                        </button>
                    </div>
                </div>
            {/if}
        {/if}
    {:else if bolehUnggah}
        <button
            type="button"
            class="flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-2.5 py-1.5 text-xs text-slate-600 transition hover:border-brand-400 hover:text-brand-600 disabled:opacity-40"
            disabled={processing}
            onclick={() => input?.click()}
        >
            <Icon name="folder" size={14} />
            {processing ? t('Mengunggah...') : t('Pilih berkas')}
        </button>
    {:else}
        <span class="text-xs text-slate-400">{t('Belum ada bukti')}</span>
    {/if}

    {#if bolehUnggah}
        <input
            bind:this={input}
            type="file"
            class="hidden"
            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
            onchange={unggah}
        />
    {/if}

    {#if pesan}
        <p class="text-xs text-rose-600">{pesan}</p>
    {/if}
</div>