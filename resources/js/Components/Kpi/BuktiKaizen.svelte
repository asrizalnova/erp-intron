<script>
    import { router } from '@inertiajs/svelte';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { usulan, sisi, boleh = false } = $props();

    let input = $state(null);
    let processing = $state(false);
    let pesan = $state('');

    const berkas = $derived(usulan.bukti?.[sisi] ?? { ada: false, nama: null });
    const label = $derived(sisi === 'sebelum' ? t('Sebelum') : t('Setelah'));
    const alamat = $derived(`/kaizen/${usulan.id}/bukti/${sisi}`);

    // preserveState dipakai supaya kartu usulan yang sedang terbuka tidak
    // menutup sendiri tiap kali berkas diunggah atau dihapus.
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
        const file = event.currentTarget.files?.[0];

        if (!file) return;

        router.post(alamat, { bukti: file }, {
            ...opsiKirim(),
            forceFormData: true,
            onFinish: () => {
                processing = false;

                // Direset supaya memilih berkas yang sama dua kali tetap
                // memicu event change.
                if (input) input.value = '';
            },
        });
    };

    const hapus = () => router.delete(alamat, opsiKirim());
</script>

<div class="rounded-xl border border-slate-200 p-3">
    <p class="mb-1.5 text-xs font-medium text-slate-700">{t('Bukti :sisi', { sisi: label })}</p>

    {#if berkas.ada}
        <div class="flex items-start gap-1.5">
            <Icon name="fileCheck" size={15} class="mt-0.5 shrink-0 text-slate-400" />

            <a
                href={alamat}
                target="_blank"
                rel="noopener"
                class="min-w-0 flex-1 truncate text-xs text-brand-600 underline-offset-2 hover:underline"
                title={berkas.nama}
            >
                {berkas.nama}
            </a>

            {#if boleh}
                <button
                    type="button"
                    class="shrink-0 rounded p-0.5 text-slate-400 transition hover:text-rose-600 disabled:opacity-40"
                    title={t('Hapus bukti :sisi', { sisi: label.toLowerCase() })}
                    disabled={processing}
                    onclick={hapus}
                >
                    <Icon name="trash" size={14} />
                </button>
            {/if}
        </div>
    {:else if boleh}
        <button
            type="button"
            class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-2.5 py-2 text-xs text-slate-600 transition hover:border-brand-400 hover:text-brand-600 disabled:opacity-40"
            disabled={processing}
            onclick={() => input?.click()}
        >
            <Icon name="folder" size={14} />
            {processing ? t('Mengunggah...') : t('Unggah foto :sisi', { sisi: label.toLowerCase() })}
        </button>
    {:else}
        <span class="text-xs text-slate-400">{t('Belum ada')}</span>
    {/if}

    {#if boleh}
        <input
            bind:this={input}
            type="file"
            class="hidden"
            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
            onchange={unggah}
        />
    {/if}

    {#if pesan}
        <p class="mt-1 text-xs text-rose-600">{pesan}</p>
    {/if}
</div>