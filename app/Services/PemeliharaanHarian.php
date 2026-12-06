<?php

namespace App\Services;

use App\Models\JadwalPreventif;
use App\Models\Laporan;
use App\Models\Penugasan;
use App\Models\RiwayatStatus;
use App\Support\Ref;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tugas harian sistem:
 *  1. Membangkitkan tugas pemeliharaan preventif yang jatuh tempo (F-08, UJI-14).
 *  2. Mengirim pengingat (F-04): tugas melewati target, laporan belum diverifikasi,
 *     laporan selesai yang belum dinilai, dan jadwal preventif esok hari.
 *
 * Dijalankan oleh scheduler (`php artisan fasilitas:harian`) dan juga secara otomatis
 * maksimal sekali per jam saat aplikasi diakses, sehingga tetap berjalan tanpa cron.
 */
class PemeliharaanHarian
{
    public function __construct(private LaporanWorkflow $workflow, private NotifikasiService $notif) {}

    public function jalankanBilaPerlu(): void
    {
        if (Cache::add('fasilitas:harian:' . now()->format('YmdH'), true, 3600)) {
            $this->jalankan();
        }
    }

    public function jalankan(): array
    {
        return [
            'preventif' => $this->bangkitkanTugasPreventif(),
            'pengingat' => $this->kirimPengingat(),
        ];
    }

    public function bangkitkanTugasPreventif(?Carbon $hariIni = null): int
    {
        $hariIni ??= today();
        $jumlah = 0;

        $jatuhTempo = JadwalPreventif::with('aset.ruangan', 'teknisi')
            ->where('aktif', true)
            ->whereDate('tanggal_berikutnya', '<=', $hariIni)
            ->get();

        foreach ($jatuhTempo as $jadwal) {
            // Bangkitkan untuk tanggal jatuh tempo (bila terlewat beberapa periode, hanya satu tugas dibuat).
            DB::transaction(function () use ($jadwal, $hariIni, &$jumlah) {
                $tanggal = Carbon::parse($jadwal->tanggal_berikutnya);
                $sudahAda = Laporan::where('id_jadwal', $jadwal->id_jadwal)->whereDate('waktu_lapor', $tanggal)->exists();

                if (! $sudahAda && $jadwal->aset) {
                    $waktu = $tanggal->copy()->setTimeFromTimeString($jadwal->jam_singkat ?: '08:00');
                    $laporan = new Laporan([
                        'id_pengguna'     => $jadwal->dibuat_oleh,
                        'id_ruangan'      => $jadwal->aset->id_ruangan,
                        'id_aset'         => $jadwal->id_aset,
                        'jenis_kerusakan' => $jadwal->aset->kategori,
                        'judul'           => $jadwal->judul,
                        'deskripsi'       => trim('Pemeliharaan preventif terjadwal (' . $jadwal->label_periode . '). ' . $jadwal->keterangan),
                        'status'          => 'ditugaskan',
                        'prioritas'       => 'sedang',
                        'sumber'          => 'preventif',
                        'id_jadwal'       => $jadwal->id_jadwal,
                    ]);
                    $laporan->waktu_lapor = $waktu->lte(now()) ? $waktu : now();
                    $laporan->save();

                    if ($jadwal->id_teknisi) {
                        Penugasan::create([
                            'id_laporan' => $laporan->id_laporan, 'id_teknisi' => $jadwal->id_teknisi,
                            'id_admin' => $jadwal->dibuat_oleh, 'target_selesai' => $tanggal->copy()->endOfDay(), 'aktif' => true,
                        ]);
                    }

                    RiwayatStatus::create([
                        'id_laporan' => $laporan->id_laporan, 'status_lama' => null, 'status_baru' => 'baru',
                        'id_pengguna' => null, 'catatan' => 'Dibangkitkan otomatis dari jadwal preventif.',
                    ]);
                    RiwayatStatus::create([
                        'id_laporan' => $laporan->id_laporan, 'status_lama' => 'baru', 'status_baru' => $jadwal->id_teknisi ? 'ditugaskan' : 'terverifikasi',
                        'id_pengguna' => null, 'catatan' => $jadwal->id_teknisi ? "Ditugaskan otomatis ke {$jadwal->teknisi->nama}." : 'Menunggu penugasan teknisi.',
                    ]);

                    if (! $jadwal->id_teknisi) {
                        $laporan->update(['status' => 'terverifikasi']);
                    } else {
                        $this->notif->kirim($jadwal->id_teknisi, 'Tugas preventif',
                            "#{$laporan->nomor_tiket} {$jadwal->judul} hari ini pukul {$jadwal->jam_singkat}.", $laporan, 'calendar');
                    }
                    $jumlah++;
                }

                // Majukan tanggal berikutnya melewati hari ini.
                $berikut = $tanggal;
                while ($berikut->lte($hariIni)) {
                    $berikut = $jadwal->tanggalSetelah($berikut);
                }
                $jadwal->update(['tanggal_berikutnya' => $berikut]);
            });
        }

        return $jumlah;
    }

    public function kirimPengingat(): int
    {
        $n = 0;

        // Tugas melewati target waktu -> teknisi & admin.
        $terlambat = Laporan::with('penugasanAktif.teknisi')
            ->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])
            ->whereHas('penugasanAktif', fn ($q) => $q->where('target_selesai', '<', now()))
            ->get();
        foreach ($terlambat as $l) {
            if ($t = $l->penugasanAktif?->teknisi) {
                $this->notif->pengingatSekaliSehari($t, 'Melewati target waktu', "#{$l->nomor_tiket} {$l->judul} telah melewati target penyelesaian.", $l, 'alert');
                $n++;
            }
        }
        if ($terlambat->isNotEmpty()) {
            foreach ($this->notif->admin() as $a) {
                $this->notif->pengingatSekaliSehari($a, 'Laporan terlambat', "{$terlambat->count()} laporan melewati target penyelesaian.", null, 'alert');
            }
        }

        // Laporan belum diverifikasi > 24 jam -> admin.
        $menunggu = Laporan::where('status', 'baru')->where('waktu_lapor', '<', now()->subDay())->count();
        if ($menunggu) {
            foreach ($this->notif->admin() as $a) {
                $this->notif->pengingatSekaliSehari($a, 'Menunggu verifikasi', "{$menunggu} laporan belum diverifikasi lebih dari 24 jam.", null, 'inbox');
                $n++;
            }
        }

        // Laporan selesai > 1 hari belum dinilai -> pelapor (sekali saja).
        $belumDinilai = Laporan::where('status', 'selesai')->where('sumber', 'pelaporan')
            ->where('diperbarui_pada', '<', now()->subDay())
            ->whereDoesntHave('notifikasi', fn ($q) => $q->where('tipe', 'pengingat')->where('judul', 'Beri penilaian'))
            ->get();
        foreach ($belumDinilai as $l) {
            $this->notif->kirim($l->id_pengguna, 'Beri penilaian', "Bagaimana hasil perbaikan #{$l->nomor_tiket}? Penilaian Anda membantu kami.", $l, 'star', 'pengingat');
            $n++;
        }

        // Jadwal preventif esok hari -> teknisi.
        $besok = JadwalPreventif::with('aset')->where('aktif', true)->whereNotNull('id_teknisi')
            ->whereDate('tanggal_berikutnya', today()->addDay())->get();
        foreach ($besok as $j) {
            $this->notif->pengingatSekaliSehari($j->id_teknisi, 'Jadwal besok', "{$j->judul} besok pukul {$j->jam_singkat}.", null, 'calendar');
            $n++;
        }

        return $n;
    }
}
