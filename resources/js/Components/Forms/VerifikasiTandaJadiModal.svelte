<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import { rupiah } from '../../lib/format.js';

    let { show = false, item = null, onclose = undefined } = $props();

    let aksi = $state('setuju');
    let jumlah = $state('');
    let catatan = $state('');
    let errors = $state({});
    let processing = $state(false);
    let wasOpen = false;

    const PILIHAN = [
        {
            nilai: 'setuju',
            label: 'Setujui',
            keterangan: 'Nominal dan buktinya sudah benar. Pencatatan di ledger dibiarkan apa adanya.',
        },
        {
            nilai: 'koreksi',
            label: 'Koreksi nominal',
            keterangan: 'Buktinya benar tapi angkanya keliru. Pencatatan lama dibatalkan lalu dialokasikan ulang dengan nominal yang benar.',
        },
        {
            nilai: 'tolak',
            label: 'Tolak',
            keterangan: 'Bukti tidak sah atau tidak sesuai. Pencatatan dibatalkan seluruhnya dan siswa kembali terbaca belum membayar.',
        },
    ];

    const terpilih = $derived(PILIHAN.find((p) => p.nilai === aksi));

    $effect(() => {
        if (show && !wasOpen) {
            aksi = 'setuju';
            jumlah = item ? String(item.jumlah) : '';
            catatan = '';
            errors = {};
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        router.patch(
            `/finance/tanda-jadi/${item.id}/verifikasi`,
            { aksi, jumlah: aksi === 'koreksi' ? jumlah : null, catatan },
            {
                preserveScroll: true,
                onStart: () => (processing = true),
                onFinish: () => (processing = false),
                onError: (received) => (errors = received),
                onSuccess: () => {
                    errors = {};
                    onclose?.();
                },
            },
        );
    };
</script>

<Modal {show} title="Verifikasi Tanda Jadi" subtitle={item?.nama_calon} maxWidth="lg" {onclose}>
    <form class="space-y-4" onsubmit={submit}>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-slate-600">Nominal diinput</span>
                <span class="font-semibold text-slate-900">{rupiah(item?.jumlah ?? 0)}</span>
            </div>

            <p class="mt-1 text-xs text-slate-500">
                {item?.batch || 'tanpa batch'}
                &middot; transfer {item?.tanggal_transfer ?? '-'}
                &middot; oleh {item?.diinput_nama ?? '-'}
            </p>

            {#if item?.ada_bukti}
                <a
                    href={`/marketing/tanda-jadi/bukti/${item.id}`}
                                    target="_blank"
                                    rel="noopener"
                    class="mt-2 inline-block text-xs text-brand-600 underline-offset-2 hover:underline"
                >
                    Buka bukti transfer
                </a>
            {:else}
                <p class="mt-2 text-xs text-rose-600">Bukti tidak ada di penyimpanan.</p>
            {/if}
        </div>

        <InputGroup label="Keputusan" error={errors.aksi} required>
            <div class="space-y-1.5">
                {#each PILIHAN as p (p.nilai)}
                    <button
                        type="button"
                        class="w-full rounded-xl border px-3 py-2 text-left transition {aksi === p.nilai
                            ? 'border-brand-500 bg-brand-50'
                            : 'border-slate-200 hover:border-brand-300'}"
                        onclick={() => (aksi = p.nilai)}
                    >
                        <span class="block text-sm font-medium {aksi === p.nilai ? 'text-brand-700' : 'text-slate-700'}">
                            {p.label}
                        </span>
                        <span class="block text-xs text-slate-500">{p.keterangan}</span>
                    </button>
                {/each}
            </div>
        </InputGroup>

        {#if aksi === 'koreksi'}
            <InputGroup
                label="Nominal yang Benar"
                error={errors.jumlah}
                hint="Alokasinya akan dihitung ulang dari awal tangga tagihan siswa."
                required
            >
                <TextInput
                    type="rupiah"
                    value={jumlah}
                    oninput={(value) => (jumlah = value)}
                    invalid={Boolean(errors.jumlah)}
                />
            </InputGroup>
        {/if}

        <InputGroup
            label={aksi === 'tolak' ? 'Alasan Penolakan' : 'Catatan'}
            error={errors.catatan}
            hint={aksi === 'tolak'
                ? 'Wajib diisi, supaya Marketing tahu apa yang perlu diperbaiki sebelum input ulang.'
                : 'Opsional.'}
            required={aksi === 'tolak'}
        >
            <textarea
                rows="3"
                maxlength="2000"
                class="form-input-base {errors.catatan ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                value={catatan}
                oninput={(event) => (catatan = event.currentTarget.value)}
            ></textarea>
        </InputGroup>

        {#if aksi !== 'setuju'}
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
                {terpilih?.keterangan}
            </p>
        {/if}
    </form>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>Batal</AppButton>
        <AppButton variant={aksi === 'tolak' ? 'danger' : 'primary'} loading={processing} onclick={submit}>
            {terpilih?.label ?? 'Simpan'}
        </AppButton>
    {/snippet}
</Modal>