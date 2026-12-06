<?php

namespace Database\Seeders;

use App\Models\Aset;
use App\Models\FotoLaporan;
use App\Models\Gedung;
use App\Models\JadwalPreventif;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\Penugasan;
use App\Models\Peran;
use App\Models\RiwayatPerbaikan;
use App\Models\RiwayatStatus;
use App\Models\Ruangan;
use App\Support\Ref;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Data contoh: akun demo setiap peran, data master fasilitas,
 * serta riwayat laporan ±6 bulan agar dashboard & riwayat berisi.
 */
class DatabaseSeeder extends Seeder
{
    private array $peran = [];
    private array $teknisi = [];
    private Pengguna $admin;
    private array $fotoContoh = [];
    private int $kodeAset = 101;

    public function run(): void
    {
        mt_srand(20261205);
        Carbon::setLocale('id');

        $this->seedPeranPengguna();
        $this->seedFasilitas();
        $this->siapkanFotoContoh();
        $this->seedLaporan();
        $this->seedJadwal();
        $this->sinkronKondisiAset();
    }

    // ------------------------------------------------------------------

    private function seedPeranPengguna(): void
    {
        foreach ([
            'pelapor'  => 'Mahasiswa, dosen, dan staf yang melaporkan kerusakan',
            'teknisi'  => 'Teknisi / petugas pemeliharaan',
            'admin'    => 'Admin / koordinator fasilitas',
            'pimpinan' => 'Pimpinan unit sarana dan prasarana',
        ] as $nama => $desk) {
            $this->peran[$nama] = Peran::create(['nama_peran' => $nama, 'deskripsi' => $desk])->id_peran;
        }

        $sandi = [
            'pelapor' => $this->sandiAwal('SEED_PASSWORD_PELAPOR'),
            'staf'    => $this->sandiAwal('SEED_PASSWORD_STAF'), // admin, teknisi, pimpinan
        ];
        $buat = fn (array $d) => Pengguna::create($d + [
            'password'     => $d['id_peran'] === $this->peran['pelapor'] ? $sandi['pelapor'] : $sandi['staf'],
            'status_aktif' => true,
        ]);

        // Pelapor (mahasiswa, dosen, staf)
        $buat(['nama' => 'Chelsea Elysia', 'identitas_kampus' => 'D121241073', 'surel' => 'chelsea.elysia@student.unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'mahasiswa', 'unit' => 'T. Informatika']);
        $buat(['nama' => 'Winny Gracia', 'identitas_kampus' => 'D121241049', 'surel' => 'winny.gracia@student.unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'mahasiswa', 'unit' => 'T. Informatika']);
        $buat(['nama' => 'Zalsabila Nuraodiah', 'identitas_kampus' => 'D121241082', 'surel' => 'zalsabila@student.unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'mahasiswa', 'unit' => 'T. Informatika']);
        $buat(['nama' => 'Mutiara', 'identitas_kampus' => 'D121241040', 'surel' => 'mutiara@student.unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'mahasiswa', 'unit' => 'T. Sipil']);
        $buat(['nama' => 'Faiz Fathan Averill', 'identitas_kampus' => 'D121241094', 'surel' => 'faiz.fathan@student.unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'mahasiswa', 'unit' => 'T. Informatika']);
        $buat(['nama' => 'Dr. Andi Muhammad', 'identitas_kampus' => '198503212010121003', 'surel' => 'andi.muhammad@unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'dosen', 'unit' => 'Departemen T. Informatika']);
        $buat(['nama' => 'Rahmawati', 'identitas_kampus' => '199203152020122001', 'surel' => 'rahmawati@unhas.ac.id', 'id_peran' => $this->peran['pelapor'], 'jenis_pengguna' => 'staf', 'unit' => 'Tata Usaha FT']);

        // Admin & pimpinan
        $this->admin = $buat(['nama' => 'Hasan Basri', 'identitas_kampus' => '198705122015041001', 'surel' => 'hasan.basri@unhas.ac.id', 'id_peran' => $this->peran['admin'], 'jenis_pengguna' => 'staf', 'unit' => 'Koordinator Fasilitas FT']);
        $buat(['nama' => 'Prof. Syamsul Bahri', 'identitas_kampus' => '197501011999031001', 'surel' => 'syamsul.bahri@unhas.ac.id', 'id_peran' => $this->peran['pimpinan'], 'jenis_pengguna' => 'dosen', 'unit' => 'Kepala Unit Sarana & Prasarana']);

        // Teknisi
        foreach ([
            ['Pak Rudi', '199001012019031002', 'Teknisi AC', 'ac_listrik'],
            ['Pak Yusuf', '199105052019031003', 'Teknisi Elektronik & AV', 'lainnya'],
            ['Bu Nina', '198812122018032001', 'Teknisi Plumbing & Sanitasi', 'sanitasi'],
            ['Pak Anton', '198907072018031004', 'Teknisi Furnitur & Pertukangan', 'furnitur'],
            ['Pak Fajar', '199303032021031005', 'Teknisi Kelistrikan', 'ac_listrik'],
        ] as [$nama, $nip, $spes, $keahlian]) {
            $this->teknisi[$keahlian][] = $buat([
                'nama' => $nama, 'identitas_kampus' => $nip, 'surel' => strtolower(str_replace(['Pak ', 'Bu ', ' '], ['', '', '.'], $nama)) . '.teknisi@unhas.ac.id',
                'id_peran' => $this->peran['teknisi'], 'jenis_pengguna' => 'staf', 'unit' => 'Unit Sarpras', 'spesialisasi' => $spes, 'keahlian' => $keahlian,
            ]);
        }
    }

    // ------------------------------------------------------------------

    private const ASET_PER_JENIS = [
        'kelas'        => [['AC Split 1PK', 'ac_listrik'], ['Proyektor', 'lainnya'], ['Lampu TL (set)', 'ac_listrik'], ['Kursi Kuliah (40 unit)', 'furnitur'], ['Meja Dosen', 'furnitur'], ['Stop Kontak', 'ac_listrik'], ['Papan Tulis', 'furnitur']],
        'laboratorium' => [['AC Split 2PK', 'ac_listrik'], ['Komputer Lab (30 unit)', 'lainnya'], ['Switch Jaringan', 'lainnya'], ['Proyektor', 'lainnya'], ['Lampu TL (set)', 'ac_listrik']],
        'toilet'       => [['Keran Wastafel', 'sanitasi'], ['Kloset Duduk', 'sanitasi'], ['Lampu Toilet', 'ac_listrik']],
        'kantor'       => [['AC Split 1PK', 'ac_listrik'], ['Lampu TL (set)', 'ac_listrik'], ['Meja Kerja', 'furnitur'], ['Printer', 'lainnya']],
        'perpustakaan' => [['AC Split 2PK', 'ac_listrik'], ['Lampu TL (set)', 'ac_listrik'], ['Meja Baca', 'furnitur'], ['Kursi Baca (20 unit)', 'furnitur']],
        'umum'         => [['Lampu Koridor', 'ac_listrik'], ['Sound System', 'lainnya'], ['AC Split 2PK', 'ac_listrik']],
    ];

    private function seedFasilitas(): void
    {
        $data = [
            ['Gedung Teknik Informatika', 'TI', 4, [
                ['Ruang 201', 2, 'kelas'], ['Ruang 202', 2, 'kelas'], ['Ruang 304', 3, 'kelas'], ['Ruang 305', 3, 'kelas'],
                ['Lab Jaringan', 2, 'laboratorium'], ['Lab RPL', 4, 'laboratorium'], ['Toilet Lt.2', 2, 'toilet'], ['Toilet Lt.3', 3, 'toilet'],
                ['Ruang Dosen', 1, 'kantor'], ['Lobby TI', 1, 'umum'],
            ]],
            ['Dekanat FT', 'DFT', 3, [
                ['Ruang Rapat Dekan', 2, 'kantor'], ['Ruang Akademik', 1, 'kantor'], ['Aula FT', 3, 'umum'], ['Toilet Lt.1', 1, 'toilet'],
            ]],
            ['Perpustakaan', 'PUS', 3, [
                ['Ruang Baca Utama', 1, 'perpustakaan'], ['Ruang Diskusi 1', 2, 'perpustakaan'], ['Ruang Koleksi Digital', 2, 'laboratorium'], ['Toilet Lt.1', 1, 'toilet'],
            ]],
            ['Gedung Teknik Sipil', 'SIP', 3, [
                ['Ruang 101', 1, 'kelas'], ['Ruang 102', 1, 'kelas'], ['Lab Struktur', 2, 'laboratorium'], ['Toilet Lt.1', 1, 'toilet'],
            ]],
            ['Gedung Kuliah Bersama', 'GKB', 4, [
                ['Ruang GKB-301', 3, 'kelas'], ['Ruang GKB-302', 3, 'kelas'], ['Ruang GKB-401', 4, 'kelas'], ['Toilet Lt.3', 3, 'toilet'],
            ]],
        ];

        foreach ($data as [$nama, $kode, $lantai, $ruangan]) {
            $g = Gedung::create(['nama_gedung' => $nama, 'kode_gedung' => $kode, 'jumlah_lantai' => $lantai]);
            foreach ($ruangan as [$rNama, $rLantai, $jenis]) {
                $slug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', str_replace(['Ruang ', 'Toilet Lt.'], ['', 'WC'], $rNama)));
                $r = Ruangan::create([
                    'id_gedung' => $g->id_gedung, 'nama_ruangan' => $rNama, 'kode_ruangan' => "RG-{$kode}-{$slug}",
                    'lantai' => $rLantai, 'jenis_ruangan' => $jenis,
                ]);
                foreach (self::ASET_PER_JENIS[$jenis] as [$aNama, $kat]) {
                    Aset::create([
                        'id_ruangan' => $r->id_ruangan, 'nama_aset' => $aNama, 'kategori' => $kat,
                        'kode_inventaris' => 'AST-' . str_pad((string) $this->kodeAset++, 4, '0', STR_PAD_LEFT),
                        'tahun_perolehan' => mt_rand(2014, 2025), 'kondisi' => 'baik',
                    ]);
                }
            }
        }

        // Kode inventaris sesuai referensi UI.
        $this->aset('Ruang 304', 'AC Split 1PK')->update(['kode_inventaris' => 'AST-0417', 'tahun_perolehan' => 2016]);
        $this->aset('Ruang 201', 'Proyektor')->update(['kode_inventaris' => 'AST-0522', 'tahun_perolehan' => 2019]);
    }

    private function ruangan(string $nama, string $kodeGedung = 'TI'): Ruangan
    {
        return Ruangan::where('nama_ruangan', $nama)->whereHas('gedung', fn ($q) => $q->where('kode_gedung', $kodeGedung))->firstOrFail();
    }

    private function aset(string $ruangan, string $awalanNama, string $kodeGedung = 'TI'): Aset
    {
        return Aset::where('id_ruangan', $this->ruangan($ruangan, $kodeGedung)->id_ruangan)->where('nama_aset', 'like', "$awalanNama%")->firstOrFail();
    }

    /**
     * Kata sandi akun awal. Lokal: "password" (akun demo). Produksi: wajib
     * diisi lewat variabel lingkungan dan minimal 12 karakter.
     */
    private function sandiAwal(string $env): string
    {
        $nilai = (string) env($env, '');
        if (! app()->isProduction()) {
            return $nilai !== '' ? $nilai : 'password';
        }
        if (strlen($nilai) < 12) {
            throw new \RuntimeException("Variabel {$env} wajib diisi (minimal 12 karakter) sebelum mengisi data awal di produksi.");
        }

        return $nilai;
    }

    // ------------------------------------------------------------------

    private function siapkanFotoContoh(): void
    {
        // Foto contoh ikut tersimpan di repositori (public/img/contoh), terpisah
        // dari folder unggahan pengguna yang memakai penyimpanan permanen.
        $dir = public_path('img/contoh');
        File::ensureDirectoryExists($dir);

        $palet = [
            'ac_listrik' => [[37, 99, 235], 'AC & LISTRIK'],
            'sanitasi'   => [[14, 165, 233], 'SANITASI'],
            'furnitur'   => [[217, 119, 6], 'FURNITUR'],
            'lainnya'    => [[124, 58, 237], 'LAB & PROYEKTOR'],
            'selesai'    => [[22, 163, 74], 'BUKTI SELESAI'],
        ];

        foreach ($palet as $kode => [$rgb, $teks]) {
            for ($i = 1; $i <= 2; $i++) {
                $nama = "contoh/{$kode}-{$i}.jpg";
                $path = public_path("img/{$nama}");
                if (! file_exists($path) && function_exists('imagecreatetruecolor')) {
                    $w = 800; $h = 600;
                    $img = imagecreatetruecolor($w, $h);
                    for ($y = 0; $y < $h; $y++) {
                        $f = $y / $h * ($i === 1 ? 0.55 : 0.35);
                        $c = imagecolorallocate($img, (int) ($rgb[0] * (1 - $f)), (int) ($rgb[1] * (1 - $f)), (int) ($rgb[2] * (1 - $f)));
                        imageline($img, 0, $y, $w, $y, $c);
                    }
                    $putih = imagecolorallocatealpha($img, 255, 255, 255, 70);
                    imagefilledellipse($img, (int) ($w * ($i === 1 ? 0.72 : 0.3)), (int) ($h * 0.4), 360, 360, $putih);
                    $tulisan = imagecolorallocate($img, 255, 255, 255);
                    imagestring($img, 5, 40, $h - 70, "FOTO CONTOH - {$teks}", $tulisan);
                    imagestring($img, 3, 40, $h - 45, 'SiFasKam Unhas (data demo)', $tulisan);
                    imagejpeg($img, $path, 82);
                    imagedestroy($img);
                }
                $this->fotoContoh[$kode][] = $nama;
            }
        }
    }

    private const MASALAH = [
        'AC Split'     => [['AC Mati & Menetes', 'AC tidak menyala sama sekali dan air menetes dari unit indoor ke lantai.'], ['AC Tidak Dingin', 'AC menyala namun hanya mengeluarkan angin, ruangan tetap panas saat kuliah.'], ['AC Berbunyi Keras', 'Unit indoor mengeluarkan bunyi berderak keras selama menyala.']],
        'Proyektor'    => [['Proyektor Rusak', 'Lampu indikator berkedip merah dan tidak memancarkan proyeksi gambar.'], ['Proyeksi Buram', 'Gambar proyektor buram dan warnanya pudar walau fokus sudah diatur.'], ['HDMI Tidak Terdeteksi', 'Laptop tidak terdeteksi melalui kabel HDMI di meja dosen.']],
        'Lampu'        => [['Lampu Mati', 'Beberapa lampu di ruangan mati sehingga bagian belakang gelap.'], ['Lampu Berkedip', 'Lampu berkedip terus-menerus dan mengganggu konsentrasi.']],
        'Stop Kontak'  => [['Stop Kontak Tidak Berfungsi', 'Stop kontak di dinding samping tidak mengalirkan listrik.'], ['Stop Kontak Longgar', 'Stop kontak longgar dan memercikkan api saat dicolok.']],
        'Kursi'        => [['Kursi Patah', 'Beberapa kursi patah pada bagian kaki dan tidak aman diduduki.'], ['Sandaran Kursi Lepas', 'Sandaran kursi lepas dari rangka.']],
        'Meja'         => [['Kaki Meja Goyang', 'Kaki meja goyang dan miring saat digunakan menulis.'], ['Laci Meja Macet', 'Laci meja macet tidak bisa dibuka.']],
        'Papan Tulis'  => [['Papan Tulis Lepas', 'Papan tulis lepas sebagian dari dinding dan miring.']],
        'Keran'        => [['Keran Bocor', 'Keran wastafel bocor dan air terus menetes walau sudah ditutup.'], ['Air Keran Tidak Mengalir', 'Air tidak keluar dari keran wastafel.']],
        'Kloset'       => [['Kloset Tersumbat', 'Kloset tersumbat dan air meluap saat disiram.'], ['Flush Kloset Rusak', 'Tombol flush tidak berfungsi.']],
        'Komputer'     => [['Komputer Tidak Menyala', 'Beberapa unit komputer lab tidak menyala saat praktikum.'], ['Monitor Bergaris', 'Monitor komputer menampilkan garis-garis vertikal.']],
        'Switch'       => [['Jaringan LAN Terputus', 'Seluruh komputer lab tidak mendapat koneksi jaringan LAN.']],
        'Printer'      => [['Printer Macet', 'Kertas sering macet di dalam printer.']],
        'Sound'        => [['Sound System Mati', 'Pengeras suara tidak mengeluarkan bunyi.']],
    ];

    private const TINDAKAN = [
        'ac_listrik' => ['Membersihkan saluran pembuangan dan mengisi ulang freon.', 'Mengganti kapasitor dan membersihkan filter.', 'Mengganti starter dan lampu TL yang rusak.', 'Mengganti stop kontak dan merapikan instalasi kabel.'],
        'sanitasi'   => ['Mengganti seal dan kepala keran.', 'Membersihkan sumbatan saluran pembuangan.', 'Mengganti tombol flush dan pelampung tangki.'],
        'furnitur'   => ['Mengelas ulang kaki kursi yang patah.', 'Mengencangkan baut dan mengganti engsel.', 'Memasang ulang papan tulis dengan dyna bolt.'],
        'lainnya'    => ['Mengganti lampu proyektor dan membersihkan lensa.', 'Mengganti kabel HDMI dan konektor meja.', 'Mengganti power supply komputer.', 'Restart dan konfigurasi ulang switch jaringan.'],
    ];

    private const KENDALA = ['Menunggu suku cadang dari vendor.', 'Ruangan sedang dipakai ujian, dilanjutkan esok hari.', 'Perlu persetujuan pengadaan unit pengganti.'];

    private function masalahUntuk(?Aset $aset): array
    {
        foreach (self::MASALAH as $kunci => $opsi) {
            if ($aset && str_contains($aset->nama_aset, $kunci)) {
                return $opsi[array_rand($opsi)];
            }
        }

        return ['Plafon Bocor', 'Plafon bocor saat hujan dan air menetes ke lantai.'];
    }

    private function seedLaporan(): void
    {
        $pelapor = Pengguna::where('id_peran', $this->peran['pelapor'])->get();
        $chelsea = $pelapor->firstWhere('identitas_kampus', 'D121241073');
        $semuaAset = Aset::with('ruangan')->get();

        // Distribusi status akhir untuk laporan historis.
        $acak = function () {
            $r = mt_rand(1, 100);

            return match (true) {
                $r <= 62 => 'dinilai', $r <= 80 => 'selesai', $r <= 90 => 'ditolak', default => 'duplikat',
            };
        };

        // 1) Laporan historis ±6 bulan ke belakang.
        $jumlah = 78;
        for ($i = 0; $i < $jumlah; $i++) {
            $hariLalu = (int) round(185 - ($i / $jumlah) * 178) + mt_rand(-3, 3);
            $waktu = now()->subDays(max(5, $hariLalu))->setTime(mt_rand(7, 17), mt_rand(0, 59));
            $aset = mt_rand(1, 100) <= 90 ? $semuaAset->random() : null;
            $this->buatLaporan([
                'pelapor' => $pelapor->random(), 'aset' => $aset,
                'ruangan' => $aset?->ruangan ?? Ruangan::inRandomOrder()->first(),
                'waktu' => $waktu, 'akhir' => $acak(),
            ]);
        }

        // 2) Laporan milik Chelsea sesuai referensi UI.
        $this->buatLaporan(['pelapor' => $chelsea, 'aset' => $this->aset('Toilet Lt.2', 'Keran'), 'judul' => 'Keran Bocor', 'deskripsi' => 'Keran wastafel bocor dan air terus menetes walau sudah ditutup.', 'waktu' => now()->subDays(4)->setTime(9, 15), 'akhir' => 'selesai', 'tindakan' => 'Mengganti seal dan kepala keran wastafel.']);
        $this->buatLaporan(['pelapor' => $chelsea, 'aset' => $this->aset('Lab Jaringan', 'Switch'), 'judul' => 'Jaringan LAN Lab Terputus', 'deskripsi' => 'Seluruh komputer lab tidak mendapat koneksi jaringan saat praktikum.', 'waktu' => now()->subDays(20)->setTime(10, 5), 'akhir' => 'dinilai', 'nilai' => 5]);
        $this->buatLaporan(['pelapor' => $chelsea, 'aset' => $this->aset('Ruang 202', 'Kursi'), 'judul' => 'Kursi Patah', 'deskripsi' => 'Tiga kursi di barisan belakang patah pada bagian kaki.', 'waktu' => now()->subDays(45)->setTime(13, 40), 'akhir' => 'dinilai', 'nilai' => 4]);

        // 3) Laporan aktif (antrean saat ini) dengan berbagai status.
        $aktif = [
            ['Ruang 305', 'Lampu', 'baru', 'Winny Gracia', 0.4],
            ['Lab RPL', 'Komputer', 'baru', 'Dr. Andi Muhammad', 1.5],
            ['Toilet Lt.3', 'Kloset', 'baru', 'Mutiara', 3],
            ['Ruang 304', 'AC Split', 'baru', 'Faiz Fathan Averill', 0.2, 'AC Ruang 304 Bocor', 'Air menetes dari AC ke meja depan. Sepertinya sama dengan laporan sebelumnya.'],
            ['Ruang Dosen', 'Printer', 'terverifikasi', 'Rahmawati', 5],
            ['Ruang 201', 'Stop Kontak', 'ditugaskan', 'Zalsabila Nuraodiah', 20],
            ['Lab Jaringan', 'Proyektor', 'dikerjakan', 'Winny Gracia', 26],
            ['Ruang 202', 'Meja', 'tertunda', 'Mutiara', 70],
            ['Toilet Lt.2', 'Kloset', 'dikerjakan', 'Rahmawati', 50, null, null, true],
            ['Ruang 305', 'AC Split', 'ditugaskan', 'Dr. Andi Muhammad', 30, null, null, true],
        ];
        foreach ($aktif as $a) {
            [$rNama, $asetAwal, $status, $namaPelapor, $jamLalu] = $a;
            $this->buatLaporan([
                'pelapor' => $pelapor->firstWhere('nama', $namaPelapor), 'aset' => $this->aset($rNama, $asetAwal),
                'judul' => $a[5] ?? null, 'deskripsi' => $a[6] ?? null,
                'waktu' => now()->subMinutes((int) ($jamLalu * 60)), 'akhir' => $status, 'terlambat' => $a[7] ?? false,
            ]);
        }

        // Laporan aktif utama Chelsea (Beranda: AC Mati & Menetes — Ruang 304, Ditugaskan ke Pak Rudi).
        $this->buatLaporan(['pelapor' => $chelsea, 'aset' => $this->aset('Ruang 304', 'AC Split'), 'judul' => 'AC Mati & Menetes',
            'deskripsi' => 'AC tidak menyala sejak pagi dan air menetes dari unit indoor ke lantai depan kelas.',
            'waktu' => now()->subHours(6), 'akhir' => 'ditugaskan', 'teknisi' => $this->teknisi['ac_listrik'][0], 'prioritas' => 'tinggi']);

        // Laporan baru mendesak untuk contoh Modal Konfirmasi Penugasan.
        $this->buatLaporan(['pelapor' => $pelapor->firstWhere('nama', 'Dr. Andi Muhammad'), 'aset' => $this->aset('Ruang 201', 'Proyektor'),
            'judul' => 'Proyektor Rusak', 'deskripsi' => 'Lampu indikator berkedip merah dan tidak memancarkan proyeksi gambar.',
            'waktu' => now()->subMinutes(35), 'akhir' => 'baru', 'prioritas' => 'darurat']);
    }

    /**
     * Membangun satu laporan lengkap dengan jejak statusnya.
     */
    private function buatLaporan(array $o): Laporan
    {
        $aset = $o['aset'] ?? null;
        $ruangan = $o['ruangan'] ?? $aset?->ruangan;
        $kategori = $aset?->kategori ?? 'lainnya';
        [$judulAuto, $deskAuto] = $this->masalahUntuk($aset);
        $akhir = $o['akhir'];
        $t = Carbon::parse($o['waktu']);
        $batas = now()->subMinutes(3);
        $min = fn (Carbon $c) => $c->gt($batas) ? $batas->copy() : $c;

        $judul = $o['judul'] ?? $judulAuto;
        $laporan = new Laporan([
            'id_pengguna' => $o['pelapor']->id_pengguna, 'id_ruangan' => $ruangan->id_ruangan, 'id_aset' => $aset?->id_aset,
            'jenis_kerusakan' => $kategori, 'judul' => $judul . ' — ' . $ruangan->nama_ruangan,
            'deskripsi' => $o['deskripsi'] ?? $deskAuto, 'status' => $akhir,
            'prioritas' => $o['prioritas'] ?? Ref::KATEGORI[$kategori]['prioritas'], 'sumber' => 'pelaporan',
        ]);
        $laporan->waktu_lapor = $t;
        $laporan->diperbarui_pada = $t;
        $laporan->save();

        $foto = $this->fotoContoh[$kategori];
        foreach (array_slice($foto, 0, mt_rand(1, 2)) as $f) {
            FotoLaporan::create(['id_laporan' => $laporan->id_laporan, 'alamat_berkas' => $f, 'jenis_foto' => 'kerusakan', 'waktu_unggah' => $t]);
        }

        $riwayat = fn (?string $lama, string $baru, ?Pengguna $oleh, Carbon $w, ?string $cat = null) => RiwayatStatus::create([
            'id_laporan' => $laporan->id_laporan, 'status_lama' => $lama, 'status_baru' => $baru,
            'id_pengguna' => $oleh?->id_pengguna, 'waktu_perubahan' => $w, 'catatan' => $cat,
        ]);
        $notif = fn (Pengguna|int $p, string $judul, string $pesan, string $ikon, Carbon $w) => Notifikasi::create([
            'id_pengguna' => $p instanceof Pengguna ? $p->id_pengguna : $p, 'id_laporan' => $laporan->id_laporan,
            'tipe' => 'status', 'ikon' => $ikon, 'judul' => $judul, 'isi_pesan' => $pesan,
            'status_baca' => $w->lt(now()->subDays(2)), 'waktu_kirim' => $w,
        ]);
        $tiket = "#{$laporan->nomor_tiket}";
        $pelapor = $o['pelapor'];

        $riwayat(null, 'baru', $pelapor, $t, 'Laporan dikirim oleh pelapor.');
        $notif($pelapor, 'Laporan diterima', "{$tiket} menunggu verifikasi.", 'check', $t);
        $notif($this->admin, 'Laporan baru masuk', "{$tiket} {$laporan->judul}.", 'inbox', $t);
        $terakhir = $t;

        if ($akhir === 'baru') {
            return $this->selesaikan($laporan, $terakhir);
        }

        // Verifikasi (response time 0,3–20 jam).
        $t1 = $min($t->copy()->addMinutes(mt_rand(20, 1200)));
        if (in_array($akhir, ['ditolak', 'duplikat'], true)) {
            if ($akhir === 'duplikat') {
                $induk = Laporan::where('id_ruangan', $ruangan->id_ruangan)->where('id_laporan', '<', $laporan->id_laporan)->latest('id_laporan')->first();
                $laporan->duplikat_dari = $induk?->id_laporan;
                $cat = $induk ? "Duplikat dari #{$induk->nomor_tiket}." : 'Kerusakan sudah dilaporkan sebelumnya.';
                $riwayat('baru', 'duplikat', $this->admin, $t1, $cat);
                $notif($pelapor, 'Laporan duplikat', "{$tiket} merujuk kerusakan yang sudah dilaporkan. {$cat}", 'copy', $t1);
            } else {
                $cat = ['Kerusakan tidak ditemukan saat pengecekan lokasi.', 'Bukan fasilitas yang dikelola unit sarpras.', 'Laporan tidak jelas, silakan kirim ulang dengan foto yang sesuai.'][mt_rand(0, 2)];
                $riwayat('baru', 'ditolak', $this->admin, $t1, $cat);
                $notif($pelapor, 'Laporan ditolak', "{$tiket} ditolak. {$cat}", 'x-circle', $t1);
            }

            return $this->selesaikan($laporan, $t1);
        }

        $riwayat('baru', 'terverifikasi', $this->admin, $t1, 'Laporan dinyatakan valid.');
        $notif($pelapor, 'Laporan diverifikasi', "{$tiket} dinyatakan valid dan segera ditugaskan.", 'badge-check', $t1);
        if ($akhir === 'terverifikasi') {
            return $this->selesaikan($laporan, $t1);
        }

        $teknisi = $o['teknisi'] ?? $this->teknisi[$kategori][array_rand($this->teknisi[$kategori])];
        $t2 = $min($t1->copy()->addMinutes(mt_rand(3, 40)));
        $jamTarget = Ref::PRIORITAS[$laporan->prioritas]['jam'];
        $target = ($o['terlambat'] ?? false) ? now()->subHours(mt_rand(2, 10)) : $t2->copy()->addHours($jamTarget);
        $p = new Penugasan(['id_laporan' => $laporan->id_laporan, 'id_teknisi' => $teknisi->id_pengguna, 'id_admin' => $this->admin->id_pengguna, 'target_selesai' => $target, 'aktif' => true]);
        $p->waktu_tugas = $t2;
        $p->save();
        $riwayat('terverifikasi', 'ditugaskan', $this->admin, $t2, "Ditugaskan ke {$teknisi->nama}, prioritas " . Ref::prioritas($laporan->prioritas) . '.');
        $notif($pelapor, 'Teknisi ditugaskan', "{$tiket} ditugaskan ke {$teknisi->nama}.", 'hard-hat', $t2);
        $notif($teknisi, 'Tugas baru', "{$tiket} {$laporan->judul}. Prioritas " . Ref::prioritas($laporan->prioritas) . '.', 'wrench', $t2);
        if ($akhir === 'ditugaskan') {
            return $this->selesaikan($laporan, $t2);
        }

        $t3 = $min($t2->copy()->addMinutes(mt_rand(30, 900)));
        $riwayat('ditugaskan', 'dikerjakan', $teknisi, $t3, 'Teknisi mulai menangani.');
        $notif($pelapor, 'Sedang dikerjakan', "Teknisi mulai menangani {$tiket}.", 'settings', $t3);
        $terakhir = $t3;

        // Sebagian laporan sempat tertunda.
        $pernahTertunda = $akhir === 'tertunda' || ($akhir !== 'dikerjakan' && mt_rand(1, 100) <= 18);
        if ($pernahTertunda) {
            $t4 = $min($t3->copy()->addMinutes(mt_rand(30, 240)));
            $kendala = self::KENDALA[array_rand(self::KENDALA)];
            $riwayat('dikerjakan', 'tertunda', $teknisi, $t4, "Kendala: {$kendala}");
            $notif($pelapor, 'Pengerjaan tertunda', "{$tiket} tertunda. Kendala: {$kendala}", 'pause', $t4);
            $terakhir = $t4;
            if ($akhir === 'tertunda') {
                return $this->selesaikan($laporan, $t4);
            }
            $t5 = $min($t4->copy()->addMinutes(mt_rand(600, 2880)));
            $riwayat('tertunda', 'dikerjakan', $teknisi, $t5, 'Pengerjaan dilanjutkan.');
            $terakhir = $t5;
        }
        if ($akhir === 'dikerjakan') {
            return $this->selesaikan($laporan, $terakhir);
        }

        $t6 = $min($terakhir->copy()->addMinutes(mt_rand(40, 1800)));
        $tindakan = $o['tindakan'] ?? self::TINDAKAN[$kategori][array_rand(self::TINDAKAN[$kategori])];
        $riwayat('dikerjakan', 'selesai', $teknisi, $t6, "Tindakan: {$tindakan}");
        FotoLaporan::create(['id_laporan' => $laporan->id_laporan, 'alamat_berkas' => $this->fotoContoh['selesai'][mt_rand(0, 1)], 'jenis_foto' => 'penyelesaian', 'waktu_unggah' => $t6]);
        RiwayatPerbaikan::create(['id_laporan' => $laporan->id_laporan, 'id_aset' => $aset?->id_aset, 'id_teknisi' => $teknisi->id_pengguna, 'tindakan' => $tindakan, 'waktu_mulai' => $t3, 'waktu_selesai' => $t6]);
        $notif($pelapor, 'Perbaikan selesai', "{$tiket} selesai. Beri penilaian?", 'party', $t6);
        if ($akhir === 'selesai') {
            return $this->selesaikan($laporan, $t6);
        }

        $t7 = $min($t6->copy()->addMinutes(mt_rand(60, 2880)));
        $nilai = $o['nilai'] ?? [5, 5, 5, 4, 4, 4, 4, 3, 5, 2][mt_rand(0, 9)];
        $tags = collect(Ref::TAG_PENILAIAN)->random(mt_rand(0, 3))->values()->all();
        $ulasan = [5 => 'Perbaikan cepat dan rapi.', 4 => 'Sudah berfungsi kembali, terima kasih.', 3 => 'Cukup baik, tapi agak lama.', 2 => 'Penanganan lama, sempat terganggu perkuliahan.'][$nilai] ?? null;
        Penilaian::create(['id_laporan' => $laporan->id_laporan, 'nilai' => $nilai, 'tag' => $nilai >= 4 ? $tags : [], 'ulasan' => $ulasan, 'waktu_penilaian' => $t7]);
        $riwayat('selesai', 'dinilai', $pelapor, $t7, "Dinilai {$nilai}/5.");
        $notif($teknisi, 'Penilaian diterima', "{$tiket} dinilai {$nilai}/5 oleh pelapor.", 'star', $t7);

        return $this->selesaikan($laporan, $t7);
    }

    private function selesaikan(Laporan $laporan, Carbon $terakhir): Laporan
    {
        $laporan->diperbarui_pada = $terakhir;
        $laporan->timestamps = false;
        $laporan->save();

        return $laporan;
    }

    // ------------------------------------------------------------------

    private function seedJadwal(): void
    {
        $rudi = $this->teknisi['ac_listrik'][0];
        $fajar = $this->teknisi['ac_listrik'][1];
        $yusuf = $this->teknisi['lainnya'][0];
        $nina = $this->teknisi['sanitasi'][0];
        $anton = $this->teknisi['furnitur'][0];
        $hariIni = today();

        $jadwal = [
            // [aset, judul, periode, teknisi, tanggal berikutnya, jam, riwayat pelaksanaan lalu (hari lalu)]
            [$this->aset('Ruang 304', 'AC Split'), 'Servis AC — Lantai 3 TI', 'triwulan', $rudi, $hariIni->copy()->addDays(2), '08:00', [92]],
            [$this->aset('Ruang Rapat Dekan', 'Lampu', 'DFT'), 'Cek instalasi listrik Dekanat FT', 'tahunan', $fajar, $hariIni->copy()->addDays(2), '13:00', []],
            [$this->aset('Toilet Lt.1', 'Keran', 'PUS'), 'Cek pipa air Perpustakaan', 'bulanan', $nina, $hariIni->copy()->addDays(26), '09:00', [4, 34]],
            [$this->aset('Ruang GKB-301', 'Proyektor', 'GKB'), 'Kalibrasi proyektor GKB', 'semesteran', $yusuf, $hariIni->copy(), '10:00', [182]],
            [$this->aset('Lab Jaringan', 'AC Split'), 'Bersihkan filter AC Lab Jaringan', 'bulanan', $rudi, $hariIni->copy()->addDays(9), '07:30', [21, 51]],
            [$this->aset('Ruang 201', 'Kursi'), 'Pengecekan kursi kuliah R.201', 'semesteran', $anton, $hariIni->copy()->addDays(40), '14:00', [140]],
            [$this->aset('Lab Jaringan', 'Switch'), 'Pemeriksaan switch & kabel LAN', 'triwulan', $yusuf, $hariIni->copy()->addDay(), '15:00', [10]],
        ];

        foreach ($jadwal as [$aset, $judul, $periode, $tek, $berikut, $jam, $riwayatLalu]) {
            $j = JadwalPreventif::create([
                'id_aset' => $aset->id_aset, 'id_teknisi' => $tek->id_pengguna, 'judul' => $judul, 'periode' => $periode,
                'tanggal_berikutnya' => $berikut, 'jam' => $jam, 'keterangan' => 'Pemeriksaan rutin sesuai SOP pemeliharaan.',
                'aktif' => true, 'dibuat_oleh' => $this->admin->id_pengguna,
            ]);

            foreach ($riwayatLalu as $lalu) {
                $w = today()->subDays($lalu)->setTimeFromTimeString($jam);
                $l = new Laporan([
                    'id_pengguna' => $this->admin->id_pengguna, 'id_ruangan' => $aset->id_ruangan, 'id_aset' => $aset->id_aset,
                    'jenis_kerusakan' => $aset->kategori, 'judul' => $judul, 'deskripsi' => 'Pemeliharaan preventif terjadwal (' . Ref::PERIODE[$periode]['label'] . ').',
                    'status' => 'selesai', 'prioritas' => 'sedang', 'sumber' => 'preventif', 'id_jadwal' => $j->id_jadwal,
                ]);
                $l->waktu_lapor = $w;
                $l->diperbarui_pada = $w->copy()->addHours(2);
                $l->save();
                $p = new Penugasan(['id_laporan' => $l->id_laporan, 'id_teknisi' => $tek->id_pengguna, 'id_admin' => $this->admin->id_pengguna, 'target_selesai' => $w->copy()->endOfDay(), 'aktif' => true]);
                $p->waktu_tugas = $w;
                $p->save();
                foreach ([[null, 'baru', null, 0, 'Dibangkitkan otomatis dari jadwal preventif.'], ['baru', 'ditugaskan', null, 0, "Ditugaskan otomatis ke {$tek->nama}."], ['ditugaskan', 'dikerjakan', $tek, 10, 'Mulai pemeriksaan.'], ['dikerjakan', 'selesai', $tek, 120, 'Tindakan: Pemeriksaan & perawatan rutin, kondisi baik.']] as [$lama, $baru, $oleh, $menit, $cat]) {
                    RiwayatStatus::create(['id_laporan' => $l->id_laporan, 'status_lama' => $lama, 'status_baru' => $baru, 'id_pengguna' => $oleh?->id_pengguna, 'waktu_perubahan' => $w->copy()->addMinutes($menit), 'catatan' => $cat]);
                }
                RiwayatPerbaikan::create(['id_laporan' => $l->id_laporan, 'id_aset' => $aset->id_aset, 'id_teknisi' => $tek->id_pengguna, 'tindakan' => 'Pemeliharaan preventif: ' . $judul, 'waktu_mulai' => $w->copy()->addMinutes(10), 'waktu_selesai' => $w->copy()->addHours(2)]);
                $this->selesaikan($l, $w->copy()->addHours(2));
            }
        }
    }

    private function sinkronKondisiAset(): void
    {
        Aset::query()->update(['kondisi' => 'baik']);
        Laporan::aktif()->whereNotNull('id_aset')->get()->each(function (Laporan $l) {
            $kondisi = match ($l->status) {
                'dikerjakan' => 'diperiksa',
                'baru' => null,
                default => 'rusak',
            };
            if ($kondisi && $l->aset->kondisi !== 'rusak') {
                $l->aset->update(['kondisi' => $kondisi]);
            }
        });
    }
}
