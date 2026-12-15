<script>
    import Modal from '../UI/Modal.svelte';
    import AppButton from '../UI/AppButton.svelte';
    import InputGroup from '../UI/InputGroup.svelte';
    import TextInput from '../UI/TextInput.svelte';
    import SelectInput from '../UI/SelectInput.svelte';
    import Icon from '../UI/Icon.svelte';
    import { t } from '../../lib/i18n.js';

    // surat: { undangan: [{batch, peserta}], pengumuman: [{batch, peserta, tanggal}], penandatangan: {nama, jabatan} }
    let { show = false, surat = {}, onclose = undefined } = $props();

    const JENIS = [
        {
            key: 'undangan',
            icon: 'megaphone',
            judul: 'Surat Undangan Psikotes',
            ket: 'Untuk calon siswa berstatus Siap Psikotes.',
        },
        {
            key: 'pengumuman',
            icon: 'certificate',
            judul: 'Surat Pengumuman Hasil Psikotes',
            ket: 'Untuk calon siswa yang dinyatakan Lulus.',
        },
    ];

    const hariIni = () => new Date().toISOString().slice(0, 10);

    const awal = () => ({
        batch: '',
        tanggal_psikotes: '',
        tanggal_surat: hariIni(),
        waktu: '14.00 – 16.00 WIB',
        metode: 'Zoom Meeting',
        link: '',
        filter_tanggal: '',
        tembusan: 'Divisi Marketing, Divisi Finance, Manajemen',
        nomor: '',
        penandatangan: surat.penandatangan?.nama ?? '',
        jabatan: surat.penandatangan?.jabatan ?? '',
    });

    let jenis = $state(null);
    let data = $state(awal());
    let errors = $state({});
    let lihatDaftar = $state(false);
    let wasOpen = false;

    $effect(() => {
        if (show && !wasOpen) {
            jenis = null;
            data = awal();
            errors = {};
        }

        wasOpen = show;
    });

    const daftarBatch = $derived(jenis ? (surat[jenis] ?? []) : []);
    const batchDipilih = $derived(daftarBatch.find((b) => b.batch === data.batch));
    const peserta = $derived(
        (batchDipilih?.peserta ?? []).filter((p) => !data.filter_tanggal || p.tanggal === data.filter_tanggal),
    );

    const tglTampil = (iso) =>
        new Date(`${iso}T00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

    const pilihJenis = (key) => {
        jenis = key;
        data = awal();
        errors = {};
        lihatDaftar = false;

        // Satu-satunya batch langsung terpilih.
        if ((surat[key] ?? []).length === 1) pilihBatch(surat[key][0].batch);
    };

    const pilihBatch = (value) => {
        data.batch = value;
        data.filter_tanggal = '';

        if (jenis === 'pengumuman') {
            const tanggal = daftarBatch.find((b) => b.batch === value)?.tanggal ?? [];
            data.tanggal_psikotes = tanggal.length === 1 ? tanggal[0] : '';
        }
    };

    const pilihFilterTanggal = (value) => {
        data.filter_tanggal = value;
        if (value) data.tanggal_psikotes = value;
    };

    const unduh = (event) => {
        event?.preventDefault();

        const wajib = ['batch', 'tanggal_psikotes', 'tanggal_surat', 'penandatangan', 'jabatan'];
        if (jenis === 'undangan') wajib.push('waktu', 'metode');

        errors = Object.fromEntries(wajib.filter((k) => !String(data[k] ?? '').trim()).map((k) => [k, t('Wajib diisi.')]));
        if (Object.keys(errors).length || peserta.length === 0) return;

        const params = new URLSearchParams(Object.entries(data).filter(([, v]) => String(v).trim() !== ''));
        // Server mengirim PDF sebagai lampiran, jadi langsung terunduh tanpa pindah halaman.
        const a = document.createElement('a');
        a.href = `/hr/psikotes/surat/${jenis}?${params}`;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };
</script>

<Modal {show} title="Buat Surat Psikotes" subtitle="Nomor surat otomatis dari Penomoran Dokumen." maxWidth="2xl" {onclose}>
    {#if !jenis}
        <p class="mb-3 text-sm text-slate-600">{t('Surat mana yang mau dibuat?')}</p>

        <div class="grid gap-3 sm:grid-cols-2">
            {#each JENIS as j (j.key)}
                <button
                    type="button"
                    class="group rounded-xl border border-slate-200 p-4 text-left transition hover:border-brand-400 hover:bg-brand-50/50"
                    onclick={() => pilihJenis(j.key)}
                >
                    <span class="mb-3 inline-flex rounded-lg bg-brand-50 p-2 text-brand-600 group-hover:bg-white">
                        <Icon name={j.icon} size={20} />
                    </span>
                    <p class="font-semibold text-slate-800">{t(j.judul)}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{t(j.ket)}</p>
                    <p class="mt-2 text-xs font-medium text-slate-400">
                        {t(':n batch tersedia', { n: (surat[j.key] ?? []).length })}
                    </p>
                </button>
            {/each}
        </div>
    {:else}
        <form id="surat-psikotes-form" class="space-y-4" onsubmit={unduh}>
            <button
                type="button"
                class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-brand-600"
                onclick={() => (jenis = null)}
            >
                <Icon name="chevronLeft" size={14} />
                {t(JENIS.find((j) => j.key === jenis).judul)}
            </button>

            {#if daftarBatch.length === 0}
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                    {jenis === 'undangan'
                        ? t('Belum ada calon siswa berstatus Siap Psikotes.')
                        : t('Belum ada calon siswa yang dinyatakan Lulus psikotes.')}
                </div>
            {:else}
                <div class="grid gap-4 sm:grid-cols-2">
                    <InputGroup label="Batch" error={errors.batch} required>
                        <SelectInput
                            value={data.batch}
                            options={daftarBatch.map((b) => ({ value: b.batch, label: `${b.batch} (${b.peserta.length})` }))}
                            placeholder="Pilih batch"
                            invalid={Boolean(errors.batch)}
                            onchange={pilihBatch}
                        />
                    </InputGroup>

                    {#if jenis === 'pengumuman'}
                        <InputGroup label="Lulus pada tanggal">
                            <SelectInput
                                value={data.filter_tanggal}
                                options={(batchDipilih?.tanggal ?? []).map((d) => ({ value: d, label: tglTampil(d) }))}
                                placeholder="Semua tanggal"
                                disabled={!batchDipilih}
                                onchange={pilihFilterTanggal}
                            />
                        </InputGroup>
                    {/if}

                    <InputGroup label="Tanggal psikotes" error={errors.tanggal_psikotes} required>
                        <TextInput
                            type="date"
                            value={data.tanggal_psikotes}
                            oninput={(v) => (data.tanggal_psikotes = v)}
                            invalid={Boolean(errors.tanggal_psikotes)}
                        />
                    </InputGroup>

                    {#if jenis === 'undangan'}
                        <InputGroup label="Waktu" error={errors.waktu} required>
                            <TextInput value={data.waktu} oninput={(v) => (data.waktu = v)} invalid={Boolean(errors.waktu)} />
                        </InputGroup>

                        <InputGroup label="Metode" error={errors.metode} required>
                            <TextInput value={data.metode} oninput={(v) => (data.metode = v)} invalid={Boolean(errors.metode)} />
                        </InputGroup>

                        <InputGroup label="Link" hint="Kosongkan bila link dibagikan lewat WhatsApp Group.">
                            <TextInput value={data.link} oninput={(v) => (data.link = v)} placeholder="https://..." />
                        </InputGroup>
                    {:else}
                        <InputGroup label="Tembusan" hint="Pisahkan dengan koma.">
                            <TextInput value={data.tembusan} oninput={(v) => (data.tembusan = v)} />
                        </InputGroup>
                    {/if}

                    <InputGroup label="Tanggal surat" error={errors.tanggal_surat} required>
                        <TextInput
                            type="date"
                            value={data.tanggal_surat}
                            oninput={(v) => (data.tanggal_surat = v)}
                            invalid={Boolean(errors.tanggal_surat)}
                        />
                    </InputGroup>
                </div>

                <!-- Jarang diubah, jadi disembunyikan. -->
                <details class="rounded-xl border border-slate-200 px-4 py-3" open={Boolean(errors.penandatangan || errors.jabatan)}>
                    <summary class="cursor-pointer text-sm font-medium text-slate-600">
                        {t('Penandatangan & nomor surat')}
                        <span class="font-normal text-slate-400">· {data.penandatangan || '-'}</span>
                    </summary>

                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <InputGroup label="Penandatangan" error={errors.penandatangan} required>
                            <TextInput value={data.penandatangan} oninput={(v) => (data.penandatangan = v)} />
                        </InputGroup>
                        <InputGroup label="Jabatan penandatangan" error={errors.jabatan} required>
                            <TextInput value={data.jabatan} oninput={(v) => (data.jabatan = v)} />
                        </InputGroup>
                        <InputGroup label="Nomor surat" hint="Kosongkan agar otomatis.">
                            <TextInput value={data.nomor} oninput={(v) => (data.nomor = v)} placeholder={t('otomatis')} />
                        </InputGroup>
                    </div>
                </details>

                {#if batchDipilih}
                    <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between text-left font-medium text-slate-700"
                            onclick={() => (lihatDaftar = !lihatDaftar)}
                        >
                            {jenis === 'undangan'
                                ? t(':n calon siswa terundang', { n: peserta.length })
                                : t(':n calon siswa lulus', { n: peserta.length })}
                            <Icon name={lihatDaftar ? 'chevronDown' : 'chevronRight'} size={16} />
                        </button>

                        {#if lihatDaftar}
                            <ol class="mt-2 max-h-48 list-decimal space-y-0.5 overflow-y-auto pl-5 text-slate-600">
                                {#each peserta as p, i (i)}
                                    <li>{p.nama} <span class="text-xs text-slate-400">· {p.daerah}</span></li>
                                {/each}
                            </ol>
                        {/if}
                    </div>
                {/if}
            {/if}
        </form>
    {/if}

    {#snippet footer()}
        <AppButton variant="secondary" onclick={onclose}>{t('Tutup')}</AppButton>
        {#if jenis && daftarBatch.length}
            <AppButton icon="filePdf" onclick={unduh} disabled={!batchDipilih || peserta.length === 0}>
                {t('Download PDF')}
            </AppButton>
        {/if}
    {/snippet}
</Modal>
