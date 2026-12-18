<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\KpiEvaluasi;
use App\Models\User;
use App\Services\Concerns\KirimEmailNotifikasi;
use Illuminate\Support\Collection;

/**
 * Email alur penilaian KPI, satu email per evaluasi (per staf):
 *
 *   HR membuat evaluasi        -> staf: saatnya mengisi Evaluasi Mandiri + tenggat
 *   Staf selesai Mandiri       -> atasan tercatat (mis. Manajer): saatnya menilai
 *   Atasan selesai menilai     -> Direktur (pemegang Approve Resume KPI / KPI Saya)
 *   Pimpinan selesai menilai   -> staf: KPI selesai dinilai + nilai akhir
 */
class KpiNotifier
{
    use KirimEmailNotifikasi;

    public function evaluasiDibuat(KpiEvaluasi $ev): void
    {
        $batas = $ev->batas_mandiri?->locale('id')->translatedFormat('l, d F Y H:i');

        $this->kirimKpi($this->akun($ev->username), $ev, [
            'judul' => 'Saatnya mengisi KPI Evaluasi Mandiri',
            'paragraf' => [
                "HR sudah membuat evaluasi KPI kamu untuk periode <b>{$this->e($ev->periode)}</b>. Silakan isi <b>Evaluasi Mandiri</b> (skor dan realisasi tiap indikator) di menu KPI Saya.",
                $batas ? "Tenggat pengisian: <b>{$this->e($batas)}</b>. Setelah lewat tenggat, pengisian ditutup dan perlu dibuka kembali oleh HR." : null,
            ],
            'ringkasan' => ['Tenggat Evaluasi Mandiri' => $batas ?: '-'],
            'tombol' => 'Buka KPI Saya',
            'tautan' => route('kpi.saya.index'),
        ]);
    }

    public function mandiriSelesai(KpiEvaluasi $ev): void
    {
        $atasan = $this->akun($ev->atasan_username);

        $this->kirimKpi($atasan, $ev, [
            'judul' => 'KPI staf siap kamu nilai',
            'paragraf' => [
                "<b>{$this->e($ev->nama_karyawan)}</b> ({$this->e($ev->jabatan)}) sudah menyelesaikan <b>Evaluasi Mandiri</b> KPI periode <b>{$this->e($ev->periode)}</b>.",
                'Saatnya kamu memberi <b>penilaian atasan</b> untuk KPI tersebut.',
            ],
            'tombol' => 'Nilai KPI',
            'tautan' => $this->tautanPenilai($atasan->first()),
        ]);
    }

    public function atasanSelesai(KpiEvaluasi $ev): void
    {
        $penilai = $this->akun($ev->atasan_username)->first();

        $this->kirimKpi($this->pimpinan(), $ev, [
            'judul' => 'KPI staf sudah dinilai atasan, saatnya penilaian pimpinan',
            'paragraf' => [
                "KPI staf atas nama <b>{$this->e($ev->nama_karyawan)}</b> ({$this->e($ev->jabatan)}) periode <b>{$this->e($ev->periode)}</b> sudah dinilai oleh atasannya"
                    .($penilai ? " (<b>{$this->e($penilai->name)}</b>)" : '').'.',
                'Saatnya Anda memberi <b>penilaian pimpinan</b> untuk KPI tersebut.',
            ],
            'tombol' => 'Buka KPI Staff',
            'tautan' => route('kpi.resume.index', ['tab' => 'penilaian']),
        ]);
    }

    public function selesai(KpiEvaluasi $ev): void
    {
        $ev->loadMissing('skor');
        $hasil = $ev->hitung();

        $this->kirimKpi($this->akun($ev->username), $ev, [
            'judul' => 'KPI kamu sudah selesai dinilai',
            'paragraf' => [
                "Penilaian KPI kamu periode <b>{$this->e($ev->periode)}</b> sudah <b>selesai</b>: Evaluasi Mandiri, penilaian atasan, dan penilaian pimpinan sudah lengkap.",
                "Nilai akhir: <b>{$this->e((string) $hasil['total'])}%</b> &middot; kategori <b>{$this->e($hasil['kategori'])}</b>.",
            ],
            'ringkasan' => [
                'Nilai akhir' => $hasil['total'].'%',
                'Kategori' => (string) $hasil['kategori'],
                'Teknis' => $hasil['teknis'].'%',
                'Personaliti' => $hasil['personaliti'].'%',
            ],
            'tombol' => 'Lihat KPI Saya',
            'tautan' => route('kpi.saya.index'),
        ]);
    }

    /**
     * @param  Collection<int, User>  $penerima
     * @param  array<string, mixed>  $isi  judul, paragraf, tombol, tautan, [ringkasan tambahan]
     */
    private function kirimKpi(Collection $penerima, KpiEvaluasi $ev, array $isi): void
    {
        $this->kirim($penerima, [
            'kategori' => 'Notifikasi KPI',
            'kode' => $ev->nama_karyawan.' · '.$ev->periode,
            'status' => (string) $ev->status,
            'judul' => $isi['judul'],
            'paragraf' => $isi['paragraf'],
            'ringkasan' => [
                'Karyawan' => (string) $ev->nama_karyawan,
                'Jabatan' => (string) ($ev->jabatan ?: '-'),
                'Periode' => (string) $ev->periode,
                'No. Dokumen' => (string) ($ev->nomor_dokumen ?: '-'),
                ...($isi['ringkasan'] ?? []),
            ],
            'tabel' => null,
            'tombol' => $isi['tombol'],
            'tautan' => $isi['tautan'],
        ]);
    }

    /**
     * Penerima email tahap pimpinan: Direktur di antara pemegang Approve Resume KPI /
     * KPI Saya. Kalau tidak ada Direktur, semua pemegang Approve (bukan Superadmin).
     */
    private function pimpinan(): Collection
    {
        $approver = $this->pemegangApprove('kpi-resume')
            ->merge($this->pemegangApprove('kpi-saya'))
            ->unique('id')
            ->values()
            ->load('role:id,slug');

        $direktur = $approver->filter(fn (User $u) => $u->role?->slug === 'direktur')->values();

        return $direktur->isNotEmpty() ? $direktur : $approver;
    }

    /** Direktur & Manajer menilai lewat KPI Staff (Resume KPI); staf lain lewat KPI Saya. */
    private function tautanPenilai(?User $u): string
    {
        return in_array($u?->role?->slug, ['direktur', 'manajer'], true)
            ? route('kpi.resume.index', ['tab' => 'penilaian'])
            : route('kpi.saya.index');
    }

    /** @return Collection<int, User> */
    private function akun(?string $username): Collection
    {
        return User::query()
            ->with('role:id,slug')
            ->where('is_active', true)
            ->whereRaw('LOWER(username) = ?', [mb_strtolower((string) $username)])
            ->get(['id', 'name', 'email', 'role_id']);
    }
}
