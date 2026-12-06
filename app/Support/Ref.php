<?php

namespace App\Support;

/**
 * Nilai-nilai referensi baku sistem (kategori, status, prioritas, periode).
 */
class Ref
{
    /** Kategori kerusakan / kategori aset. */
    public const KATEGORI = [
        'ac_listrik' => ['label' => 'AC & Listrik', 'sub' => 'Ruang Kelas', 'ikon' => 'snowflake', 'warna' => 'blue',   'prioritas' => 'tinggi'],
        'sanitasi'   => ['label' => 'Sanitasi',     'sub' => 'Toilet & Air', 'ikon' => 'droplet',  'warna' => 'sky',    'prioritas' => 'tinggi'],
        'furnitur'   => ['label' => 'Furnitur',     'sub' => 'Meja & Kursi', 'ikon' => 'armchair', 'warna' => 'amber',  'prioritas' => 'rendah'],
        'lainnya'    => ['label' => 'Lainnya',      'sub' => 'Lab & Proyektor', 'ikon' => 'shapes', 'warna' => 'violet', 'prioritas' => 'sedang'],
    ];

    /** Status laporan (Tabel 3.9). */
    public const STATUS = [
        'baru'          => ['label' => 'Baru',          'warna' => 'slate'],
        'terverifikasi' => ['label' => 'Terverifikasi', 'warna' => 'blue'],
        'ditolak'       => ['label' => 'Ditolak',       'warna' => 'red'],
        'duplikat'      => ['label' => 'Duplikat',      'warna' => 'red'],
        'ditugaskan'    => ['label' => 'Ditugaskan',    'warna' => 'amber'],
        'dikerjakan'    => ['label' => 'Dikerjakan',    'warna' => 'orange'],
        'tertunda'      => ['label' => 'Tertunda',      'warna' => 'rose'],
        'selesai'       => ['label' => 'Selesai',       'warna' => 'green'],
        'dinilai'       => ['label' => 'Dinilai',       'warna' => 'emerald'],
    ];

    /** Status yang dianggap masih aktif (belum tuntas). */
    public const STATUS_AKTIF = ['baru', 'terverifikasi', 'ditugaskan', 'dikerjakan', 'tertunda'];

    /** Status yang dianggap tuntas dikerjakan. */
    public const STATUS_TUNTAS = ['selesai', 'dinilai'];

    /** Status penutupan tanpa pengerjaan. */
    public const STATUS_DITUTUP = ['ditolak', 'duplikat'];

    /** Transisi status yang diizinkan beserta peran yang berhak (Tabel 3.9). */
    public const TRANSISI = [
        'baru'          => ['terverifikasi' => 'admin', 'ditolak' => 'admin', 'duplikat' => 'admin'],
        'terverifikasi' => ['ditugaskan' => 'admin', 'ditolak' => 'admin', 'duplikat' => 'admin'],
        'ditugaskan'    => ['dikerjakan' => 'teknisi'],
        'dikerjakan'    => ['selesai' => 'teknisi', 'tertunda' => 'teknisi'],
        'tertunda'      => ['dikerjakan' => 'teknisi'],
        'selesai'       => ['dinilai' => 'pelapor'],
    ];

    /** Delapan tahapan garis waktu pelacakan (Gambar 4.2). */
    public const TAHAPAN = ['baru', 'terverifikasi', 'ditugaskan', 'dikerjakan', 'tertunda', 'selesai', 'dinilai'];

    /** Prioritas pengerjaan & target waktu default (jam). */
    public const PRIORITAS = [
        'darurat' => ['label' => 'Segera / Darurat', 'singkat' => 'Darurat', 'jam' => 2,   'target' => '≤ 2 Jam',  'urut' => 1],
        'tinggi'  => ['label' => 'Tinggi',           'singkat' => 'Tinggi',  'jam' => 8,   'target' => 'Hari ini', 'urut' => 2],
        'sedang'  => ['label' => 'Sedang',           'singkat' => 'Sedang',  'jam' => 72,  'target' => '3 Hari',   'urut' => 3],
        'rendah'  => ['label' => 'Rendah',           'singkat' => 'Rendah',  'jam' => 168, 'target' => '7 Hari',   'urut' => 4],
    ];

    public const PERIODE = [
        'mingguan'   => ['label' => 'Rutin mingguan',   'bulan' => 0, 'hari' => 7],
        'bulanan'    => ['label' => 'Rutin bulanan',    'bulan' => 1, 'hari' => 0],
        'triwulan'   => ['label' => 'Rutin triwulan',   'bulan' => 3, 'hari' => 0],
        'semesteran' => ['label' => 'Rutin semesteran', 'bulan' => 6, 'hari' => 0],
        'tahunan'    => ['label' => 'Rutin tahunan',    'bulan' => 12, 'hari' => 0],
    ];

    public const JENIS_RUANGAN = [
        'kelas' => 'Ruang Kelas', 'laboratorium' => 'Laboratorium', 'toilet' => 'Toilet',
        'kantor' => 'Kantor', 'perpustakaan' => 'Perpustakaan', 'umum' => 'Area Umum',
    ];

    public const KONDISI = [
        'baik'      => ['label' => 'Baik',      'warna' => 'green'],
        'diperiksa' => ['label' => 'Diperiksa', 'warna' => 'amber'],
        'rusak'     => ['label' => 'Rusak',     'warna' => 'red'],
    ];

    public const TAG_PENILAIAN = ['Cepat', 'Rapi', 'Ramah', 'Tepat waktu', 'Komunikatif'];

    public static function kategori(?string $kode): string
    {
        return self::KATEGORI[$kode]['label'] ?? ucfirst((string) $kode);
    }

    public static function status(?string $kode): string
    {
        return self::STATUS[$kode]['label'] ?? ucfirst((string) $kode);
    }

    public static function prioritas(?string $kode): string
    {
        return self::PRIORITAS[$kode]['singkat'] ?? ucfirst((string) $kode);
    }
}
