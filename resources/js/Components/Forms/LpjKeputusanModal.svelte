<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import { rupiah } from '../../lib/format.js';
    import { t } from '../../lib/i18n.js';

    let { show = false, item = null, aksi = null, onclose = undefined } = $props();

    let catatan = $state('');
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    $effect(() => {
        if (show && !wasOpen) {
            catatan = '';
            errors = {};
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        router.patch(`/lpj/review/${item.id}/${aksi.jalur}`, { catatan }, {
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

<Modal {show} title={t(aksi?.judul ?? '')} subtitle={item?.rfa?.nama_proyek} maxWidth="lg" {onclose}>
    <form class="space-y-4" onsubmit={submit}>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-slate-600">{item?.rfa?.form_no}</span>
                <span class="font-semibold text-slate-900">{rupiah(item?.total_pengeluaran ?? 0)}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                {item?.nama_pelapor} &middot; {item?.divisi || t('tanpa divisi')}
                &middot; {t('dana cair')} {rupiah(item?.rfa?.dana_cair ?? 0)}
                &middot; {t('selisih')} {rupiah(item?.selisih ?? 0)}
            </p>
        </div>

        {#if aksi?.peringatan}
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
                {t(aksi.peringatan)}
            </p>
        {/if}

        <InputGroup
            label={aksi?.wajib ? t('Alasan Pengembalian') : t('Catatan')}
            error={errors.catatan}
            hint="Maksimal 100 karakter."
            required={aksi?.wajib ?? false}
        >
            <textarea
                rows="3"
                maxlength="100"
                class="form-input-base {errors.catatan ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                placeholder={t(aksi?.placeholder ?? '')}
                value={catatan}
                oninput={(event) => (catatan = event.currentTarget.value)}
            ></textarea>
        </InputGroup>
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>{t('Batal')}</AppButton>
        <AppButton variant={aksi?.variant ?? 'primary'} loading={processing} onclick={submit}>
            {t(aksi?.tombol ?? 'Simpan')}
        </AppButton>
    {/snippet}
</Modal>