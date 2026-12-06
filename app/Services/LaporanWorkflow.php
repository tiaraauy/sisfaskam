<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Penugasan;
use App\Models\RiwayatPerbaikan;
use App\Models\RiwayatStatus;
use App\Support\Ref;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mesin alur status laporan (Tabel 3.9).
 *
 * Setiap perpindahan status: (1) divalidasi terhadap aturan transisi dan peran,
 * (2) dicatat di riwayat_status beserta pelaku & waktu, (3) memicu notifikasi.
 */
class LaporanWorkflow
{
    public function __construct(private NotifikasiService $notif) {}

    /** Mencatat laporan baru (status Baru) beserta notifikasinya. */
    public function catatLaporanBaru(Laporan $laporan, Pengguna $pelapor): void
    {
        RiwayatStatus::create([
            'id_laporan'  => $laporan->id_laporan,
            'status_lama' => null,
            'status_baru' => 'baru',
            'id_pengguna' => $pelapor->id_pengguna,
            'catatan'     => 'Laporan dikirim oleh pelapor.',
        ]);

        $this->notif->kirim($pelapor, 'Laporan diterima', "#{$laporan->nomor_tiket} menunggu verifikasi.", $laporan, 'check');
        $this->notif->kirimBanyak(
            $this->notif->admin()->reject(fn ($a) => $a->id_pengguna == $pelapor->id_pengguna),
            'Laporan baru masuk',
            "#{$laporan->nomor_tiket} {$laporan->judul} — {$laporan->ruangan->nama_ruangan}.",
            $laporan,
            'inbox'
        );
    }

    public function bolehTransisi(Laporan $laporan, string $statusBaru, ?Pengguna $oleh): bool
    {
        $peranWajib = Ref::TRANSISI[$laporan->status][$statusBaru] ?? null;
        if (! $peranWajib) {
            return false;
        }
        if ($oleh === null) {
            return true; // aksi sistem
        }

        return match ($peranWajib) {
            'admin'   => $oleh->isAdmin(),
            'teknisi' => $oleh->isTeknisi() && $laporan->penugasanAktif?->id_teknisi == $oleh->id_pengguna,
            'pelapor' => $laporan->id_pengguna == $oleh->id_pengguna,
            default   => false,
        };
    }

    /**
     * Mengubah status laporan. Melempar ValidationException bila transisi tidak sah.
     */
    public function ubahStatus(Laporan $laporan, string $statusBaru, ?Pengguna $oleh, ?string $catatan = null): Laporan
    {
        if (! $this->bolehTransisi($laporan, $statusBaru, $oleh)) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan status dari "' . Ref::status($laporan->status) . '" ke "' . Ref::status($statusBaru) . '" tidak diizinkan.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $statusBaru, $oleh, $catatan) {
            // Kunci baris agar satu laporan hanya memiliki satu status aktif (NF-07).
            $laporan = Laporan::whereKey($laporan->id_laporan)->lockForUpdate()->firstOrFail();
            $lama = $laporan->status;

            $laporan->status = $statusBaru;
            $laporan->save();

            RiwayatStatus::create([
                'id_laporan'  => $laporan->id_laporan,
                'status_lama' => $lama,
                'status_baru' => $statusBaru,
                'id_pengguna' => $oleh?->id_pengguna,
                'catatan'     => $catatan,
            ]);

            $this->sinkronKondisiAset($laporan);
            $this->kirimNotifikasi($laporan->fresh(['pelapor', 'ruangan', 'penugasanAktif.teknisi']), $statusBaru, $catatan);

            return $laporan;
        });
    }

    /** Verifikasi + penugasan dalam satu langkah (F-02, Gambar 4.3). */
    public function tugaskan(Laporan $laporan, Pengguna $admin, Pengguna $teknisi, string $prioritas, Carbon $target, ?string $catatan = null): Laporan
    {
        if (! $teknisi->isTeknisi()) {
            throw ValidationException::withMessages(['id_teknisi' => 'Pengguna yang dipilih bukan teknisi.']);
        }

        return DB::transaction(function () use ($laporan, $admin, $teknisi, $prioritas, $target, $catatan) {
            if ($laporan->status === 'baru') {
                $laporan = $this->ubahStatus($laporan, 'terverifikasi', $admin, 'Laporan dinyatakan valid.');
            }

            $laporan->prioritas = $prioritas;
            $laporan->save();

            Penugasan::where('id_laporan', $laporan->id_laporan)->update(['aktif' => false]);
            Penugasan::create([
                'id_laporan'     => $laporan->id_laporan,
                'id_teknisi'     => $teknisi->id_pengguna,
                'id_admin'       => $admin->id_pengguna,
                'target_selesai' => $target,
                'catatan'        => $catatan,
                'aktif'          => true,
            ]);

            return $this->ubahStatus($laporan->fresh(), 'ditugaskan', $admin,
                "Ditugaskan ke {$teknisi->nama}, prioritas " . Ref::prioritas($prioritas) . '.' . ($catatan ? " Catatan: {$catatan}" : ''));
        });
    }

    /** Admin mengalihkan penugasan ke teknisi lain tanpa mengubah status. */
    public function alihkan(Laporan $laporan, Pengguna $admin, Pengguna $teknisi, Carbon $target, ?string $catatan = null): void
    {
        if (! in_array($laporan->status, ['ditugaskan', 'tertunda'], true)) {
            throw ValidationException::withMessages(['id_teknisi' => 'Penugasan hanya dapat dialihkan saat laporan berstatus Ditugaskan atau Tertunda.']);
        }

        DB::transaction(function () use ($laporan, $admin, $teknisi, $target, $catatan) {
            $lama = $laporan->penugasanAktif?->teknisi;
            Penugasan::where('id_laporan', $laporan->id_laporan)->update(['aktif' => false]);
            Penugasan::create([
                'id_laporan' => $laporan->id_laporan, 'id_teknisi' => $teknisi->id_pengguna, 'id_admin' => $admin->id_pengguna,
                'target_selesai' => $target, 'catatan' => $catatan, 'aktif' => true,
            ]);
            RiwayatStatus::create([
                'id_laporan' => $laporan->id_laporan, 'status_lama' => $laporan->status, 'status_baru' => $laporan->status,
                'id_pengguna' => $admin->id_pengguna, 'catatan' => "Penugasan dialihkan dari {$lama?->nama} ke {$teknisi->nama}.",
            ]);
            $this->notif->kirim($teknisi, 'Tugas baru', "#{$laporan->nomor_tiket} {$laporan->judul} dialihkan kepada Anda.", $laporan, 'wrench');
            if ($lama) {
                $this->notif->kirim($lama, 'Tugas dialihkan', "#{$laporan->nomor_tiket} dialihkan ke {$teknisi->nama}.", $laporan, 'repeat');
            }
            $this->notif->kirim($laporan->id_pengguna, 'Teknisi diganti', "#{$laporan->nomor_tiket} kini ditangani {$teknisi->nama}.", $laporan, 'user-check');
        });
    }

    /** Pembaruan progres oleh teknisi (F-03, Gambar 4.4). */
    public function perbaruiProgres(Laporan $laporan, Pengguna $teknisi, string $statusBaru, ?string $tindakan, ?string $kendala): Laporan
    {
        return DB::transaction(function () use ($laporan, $teknisi, $statusBaru, $tindakan, $kendala) {
            $catatan = match ($statusBaru) {
                'tertunda'   => 'Kendala: ' . $kendala,
                'selesai'    => 'Tindakan: ' . $tindakan,
                'dikerjakan' => $laporan->status === 'tertunda' ? 'Pengerjaan dilanjutkan.' . ($tindakan ? " {$tindakan}" : '') : ($tindakan ?: 'Teknisi mulai menangani.'),
                default      => $tindakan,
            };

            $laporan = $this->ubahStatus($laporan, $statusBaru, $teknisi, $catatan);

            if ($statusBaru === 'selesai') {
                $mulai = RiwayatStatus::where('id_laporan', $laporan->id_laporan)->where('status_baru', 'dikerjakan')->min('waktu_perubahan');
                RiwayatPerbaikan::create([
                    'id_laporan'    => $laporan->id_laporan,
                    'id_aset'       => $laporan->id_aset,
                    'id_teknisi'    => $teknisi->id_pengguna,
                    'tindakan'      => $tindakan,
                    'waktu_mulai'   => $mulai ?? now(),
                    'waktu_selesai' => now(),
                ]);
            }

            return $laporan;
        });
    }

    /** Kondisi aset mengikuti status laporan yang terkait dengannya. */
    private function sinkronKondisiAset(Laporan $laporan): void
    {
        if (! $laporan->id_aset || ! $laporan->aset) {
            return;
        }

        $kondisi = match ($laporan->status) {
            'terverifikasi', 'ditugaskan', 'tertunda' => 'rusak',
            'dikerjakan' => 'diperiksa',
            'selesai'    => 'baik',
            default      => null,
        };

        if ($kondisi === 'baik') {
            // Tetap rusak bila masih ada laporan aktif lain pada aset ini.
            $lain = Laporan::aktif()->where('id_aset', $laporan->id_aset)->where('id_laporan', '!=', $laporan->id_laporan)->exists();
            $kondisi = $lain ? 'rusak' : 'baik';
        }

        if ($kondisi) {
            $laporan->aset->update(['kondisi' => $kondisi]);
        }
    }

    private function kirimNotifikasi(Laporan $l, string $status, ?string $catatan): void
    {
        $tiket = "#{$l->nomor_tiket}";
        $teknisi = $l->penugasanAktif?->teknisi;
        $admin = $this->notif->admin();
        $preventif = $l->sumber === 'preventif';

        switch ($status) {
            case 'terverifikasi':
                $this->notif->kirim($l->pelapor, 'Laporan diverifikasi', "{$tiket} dinyatakan valid dan segera ditugaskan.", $l, 'badge-check');
                break;
            case 'ditolak':
                $this->notif->kirim($l->pelapor, 'Laporan ditolak', "{$tiket} ditolak. " . ($catatan ?: ''), $l, 'x-circle');
                break;
            case 'duplikat':
                $this->notif->kirim($l->pelapor, 'Laporan duplikat', "{$tiket} merujuk kerusakan yang sudah dilaporkan. " . ($catatan ?: ''), $l, 'copy');
                break;
            case 'ditugaskan':
                if (! $preventif) {
                    $this->notif->kirim($l->pelapor, 'Teknisi ditugaskan', "{$tiket} ditugaskan ke {$teknisi?->nama}.", $l, 'hard-hat');
                }
                if ($teknisi) {
                    $this->notif->kirim($teknisi, $preventif ? 'Tugas preventif' : 'Tugas baru',
                        "{$tiket} {$l->judul} — {$l->ruangan->nama_ruangan}. Prioritas " . Ref::prioritas($l->prioritas) . '.', $l, 'wrench');
                }
                break;
            case 'dikerjakan':
                if (! $preventif) {
                    $this->notif->kirim($l->pelapor, 'Sedang dikerjakan', "Teknisi mulai menangani {$tiket}.", $l, 'settings');
                }
                $this->notif->kirimBanyak($admin, 'Pengerjaan dimulai', "{$tiket} sedang dikerjakan oleh {$teknisi?->nama}.", $l, 'settings');
                break;
            case 'tertunda':
                if (! $preventif) {
                    $this->notif->kirim($l->pelapor, 'Pengerjaan tertunda', "{$tiket} tertunda. " . ($catatan ?: ''), $l, 'pause');
                }
                $this->notif->kirimBanyak($admin, 'Pekerjaan tertunda', "{$tiket} tertunda. " . ($catatan ?: ''), $l, 'pause');
                break;
            case 'selesai':
                if (! $preventif) {
                    $this->notif->kirim($l->pelapor, 'Perbaikan selesai', "{$tiket} selesai. Beri penilaian?", $l, 'party');
                }
                $this->notif->kirimBanyak($admin, 'Pekerjaan selesai', "{$tiket} diselesaikan oleh {$teknisi?->nama}.", $l, 'check');
                break;
            case 'dinilai':
                $nilai = $l->penilaian?->nilai;
                if ($teknisi) {
                    $this->notif->kirim($teknisi, 'Penilaian diterima', "{$tiket} dinilai {$nilai}/5 oleh pelapor.", $l, 'star');
                }
                $this->notif->kirimBanyak($admin, 'Penilaian diterima', "{$tiket} dinilai {$nilai}/5.", $l, 'star');
                break;
        }
    }
}
