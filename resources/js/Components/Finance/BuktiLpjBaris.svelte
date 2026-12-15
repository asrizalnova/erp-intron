<script>
    import { router } from '@inertiajs/svelte';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    let { item, boleh = false } = $props();

    let input = $state(null);
    let processing = $state(false);
    let pesan = $state('');
    let editInvoice = $state(false);
    let invoice = $state('');

    const alamat = $derived(`/lpj/baris/${item.id}`);

    // preserveState dipertahankan supaya kartu laporan yang sedang terbuka
    // tidak menutup sendiri setiap kali berkas atau invoice disimpan.
    const opsiKirim = () => ({
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            processing = true;
            pesan = '';
        },
        onFinish: () => (processing = false),
        onError: (errors) => (pesan = Object.values(errors)[0] ?? t('Gagal memproses.')),
    });

    const unggah = (event) => {
        const berkas = event.currentTarget.files?.[0];

        if (!berkas) return;

        router.post(`${alamat}/bukti`, { bukti: berkas }, {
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

    const hapusBukti = () => router.delete(`${alamat}/bukti`, opsiKirim());

    const bukaInvoice = () => {
        invoice = item.nomor_invoice ?? '';
        editInvoice = true;
    };

    const simpanInvoice = () => {
        router.patch(`${alamat}/invoice`, { nomor_invoice: invoice }, {
            ...opsiKirim(),
            onSuccess: () => (editInvoice = false),
        });
    };
</script>

<div class="space-y-1">
    <!-- Bukti -->
    {#if item.punya_bukti}
        <div class="flex items-start gap-1.5">
            <Icon name="fileCheck" size={14} class="mt-0.5 shrink-0 text-slate-400" />

            <a
                href={`${alamat}/bukti`}
                target="_blank"
                rel="noopener"
                class="min-w-0 flex-1 truncate text-xs text-brand-600 underline-offset-2 hover:underline"
                title={item.bukti_nama}
            >
                {item.bukti_nama}
            </a>

            {#if boleh}
                <button
                    type="button"
                    class="shrink-0 rounded p-0.5 text-slate-400 transition hover:text-rose-600 disabled:opacity-40"
                    title={t('Hapus bukti')}
                    disabled={processing}
                    onclick={hapusBukti}
                >
                    <Icon name="trash" size={13} />
                </button>
            {/if}
        </div>
    {:else if boleh}
        <button
            type="button"
            class="flex items-center gap-1 rounded-lg border border-dashed border-slate-300 px-2 py-1 text-xs text-slate-600 transition hover:border-brand-400 hover:text-brand-600 disabled:opacity-40"
            disabled={processing}
            onclick={() => input?.click()}
        >
            <Icon name="folder" size={13} />
            {processing ? t('Mengunggah...') : t('Bukti')}
        </button>
    {:else}
        <span class="text-xs text-slate-400">{t('Tanpa bukti')}</span>
    {/if}

    <!-- Nomor invoice -->
    {#if editInvoice}
        <div class="flex items-center gap-1">
            <input
                type="text"
                maxlength="50"
                class="w-28 rounded-md border border-slate-300 px-1.5 py-0.5 text-xs"
                placeholder={t('No. invoice')}
                bind:value={invoice}
            />

            <button
                type="button"
                class="rounded p-0.5 text-emerald-600 transition hover:bg-emerald-50 disabled:opacity-40"
                title={t('Simpan')}
                disabled={processing}
                onclick={simpanInvoice}
            >
                <Icon name="check" size={13} />
            </button>

            <button
                type="button"
                class="rounded p-0.5 text-slate-400 transition hover:bg-slate-100"
                title={t('Batal')}
                onclick={() => (editInvoice = false)}
            >
                <Icon name="close" size={13} />
            </button>
        </div>
    {:else if item.nomor_invoice}
        <button
            type="button"
            class="block max-w-[11rem] truncate text-left text-xs text-slate-500 {boleh ? 'hover:text-brand-600' : 'cursor-default'}"
            title={boleh ? t('Klik untuk mengubah') : item.nomor_invoice}
            disabled={!boleh}
            onclick={bukaInvoice}
        >
            {t('Inv.')} {item.nomor_invoice}
        </button>
    {:else if boleh}
        <button
            type="button"
            class="text-xs text-slate-400 transition hover:text-brand-600"
            onclick={bukaInvoice}
        >
            {t('+ nomor invoice')}
        </button>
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
        <p class="text-xs text-rose-600">{pesan}</p>
    {/if}
</div>