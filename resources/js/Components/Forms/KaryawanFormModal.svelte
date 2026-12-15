<script>
    import { router } from '@inertiajs/svelte';
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';

    let { show = false, item = null, opsi = {}, onclose = undefined } = $props();

    const skema = $derived(opsi.skema ?? []);
    const grup = $derived(opsi.grup ?? []);

    const blankData = () => {
        const kosong = {};

        for (const f of skema) kosong[f.key] = '';

        return kosong;
    };

    let data = $state({});
    let errors = $state({});
    let processing = $state(false);
    let grupAktif = $state('');
    let wasOpen = false;

    const isEdit = $derived(Boolean(item));

    const fieldGrup = (nama) => skema.filter((f) => f.grup === nama);

    // Jumlah error per kelompok, supaya tab yang bermasalah ketahuan tanpa
    // harus dibuka satu per satu. Dengan 32 field di 6 tab, error yang
    // tersembunyi di tab lain nyaris mustahil ditemukan sendiri.
    const errorPerGrup = $derived(
        Object.fromEntries(
            grup.map((nama) => [nama, fieldGrup(nama).filter((f) => errors[f.key]).length]),
        ),
    );

    $effect(() => {
        if (show && !wasOpen) {
            errors = {};
            grupAktif = grup[0] ?? '';

            if (item) {
                const isi = {};

                for (const f of skema) {
                    const nilai = item.field?.[f.key] ?? '';

                    // Field dmy diketik dd/mm/yyyy; server mengirim Y-m-d.
                    isi[f.key] = f.format === 'dmy' && nilai ? nilai.split('-').reverse().join('/') : nilai;
                }

                data = isi;
            } else {
                data = blankData();
            }
        }

        wasOpen = show;
    });

    const submit = (event) => {
        event?.preventDefault();

        const options = {
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onError: (received) => {
                errors = received;

                // Lompat ke tab pertama yang bermasalah, supaya pengguna
                // tidak melihat form yang kelihatan baik-baik saja padahal
                // ada error di tab lain.
                const bermasalah = grup.find((nama) => fieldGrup(nama).some((f) => received[f.key]));

                if (bermasalah) grupAktif = bermasalah;
            },
            onSuccess: () => {
                errors = {};
                onclose?.();
            },
        };

        if (isEdit) {
            router.put(`/hr/karyawan/${item.id}`, data, options);
        } else {
            router.post('/hr/karyawan', data, options);
        }
    };
</script>

<Modal
    {show}
    title={isEdit ? 'Ubah Data Karyawan' : 'Tambah Data Karyawan'}
    subtitle={isEdit ? item?.nama_lengkap : 'Data kepegawaian, terpisah dari akun login portal'}
    maxWidth="3xl"
    {onclose}
>
    <div class="mb-4 flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
        {#each grup as nama (nama)}
            <button
                type="button"
                class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition {grupAktif === nama
                    ? 'bg-white text-slate-900 shadow-sm'
                    : 'text-slate-600 hover:text-slate-900'}"
                onclick={() => (grupAktif = nama)}
            >
                {nama}

                {#if errorPerGrup[nama] > 0}
                    <span class="rounded-full bg-rose-100 px-1.5 text-xs font-semibold text-rose-700">
                        {errorPerGrup[nama]}
                    </span>
                {/if}
            </button>
        {/each}
    </div>

    <form class="space-y-4" onsubmit={submit}>
        <div class="grid gap-4 sm:grid-cols-2">
            {#each fieldGrup(grupAktif) as f (f.key)}
                <div class={f.tipe === 'textarea' ? 'sm:col-span-2' : ''}>
                    <InputGroup label={f.label} error={errors[f.key]} required={f.wajib ?? false}>
                        {#if f.tipe === 'textarea'}
                            <textarea
                                rows="3"
                                maxlength="2000"
                                class="form-input-base {errors[f.key] ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                                value={data[f.key] ?? ''}
                                oninput={(event) => (data[f.key] = event.currentTarget.value)}
                            ></textarea>
                        {:else if f.tipe === 'select' && f.bebas}
                            <!-- Select "bebas": tetap input teks dengan saran,
                                 karena daftar departemen, agama, dan bank di
                                 portal lama tidak lengkap dan HR harus bisa
                                 mengisi yang belum terdaftar. -->
                            <input
                                type="text"
                                list={`opsi-${f.key}`}
                                class="form-input-base {errors[f.key] ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : ''}"
                                placeholder="Pilih atau ketik sendiri"
                                value={data[f.key] ?? ''}
                                oninput={(event) => (data[f.key] = event.currentTarget.value)}
                            />

                            <datalist id={`opsi-${f.key}`}>
                                {#each f.opsi ?? [] as o (o)}
                                    <option value={o}></option>
                                {/each}
                            </datalist>
                        {:else if f.tipe === 'select'}
                            <SelectInput
                                value={data[f.key] ?? ''}
                                options={(f.opsi ?? []).map((o) => ({ value: o, label: o }))}
                                placeholder="Pilih"
                                onchange={(value) => (data[f.key] = value)}
                                invalid={Boolean(errors[f.key])}
                            />
                        {:else}
                            <TextInput
                                type={f.tipe === 'date' && f.format !== 'dmy' ? 'date' : f.tipe === 'email' ? 'email' : 'text'}
                                placeholder={f.format === 'dmy' ? 'dd/mm/yyyy' : null}
                                value={data[f.key] ?? ''}
                                oninput={(value) => (data[f.key] = value)}
                                invalid={Boolean(errors[f.key])}
                            />
                        {/if}
                    </InputGroup>
                </div>
            {/each}
        </div>
    </form>

    <p class="mt-4 text-xs text-slate-500">
        Hanya ID Karyawan, Nama Depan, Tanggal Lahir, dan Jabatan yang wajib diisi. Sisanya bisa
        dilengkapi belakangan. Status Aktif atau Nonaktif tidak diubah dari sini, melainkan lewat
        tombol tersendiri di daftar.
    </p>

    {#snippet footer()}
        <AppButton variant="secondary" disabled={processing} onclick={() => onclose?.()}>Batal</AppButton>
        <AppButton loading={processing} onclick={submit}>
            {isEdit ? 'Simpan Perubahan' : 'Simpan Karyawan'}
        </AppButton>
    {/snippet}
</Modal>