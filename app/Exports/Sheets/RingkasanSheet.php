<?php

namespace App\Exports\Sheets;

use App\Services\StatistikService;
use App\Support\Ref;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RingkasanSheet implements FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(private array $r, private array $meta, private int $jumlah) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function array(): array
    {
        $r = $this->r;
        $baris = [
            ['REKAPITULASI LAPORAN KERUSAKAN FASILITAS KAMPUS'],
            ['Universitas Hasanuddin — Sistem Layanan Fasilitas Kampus'],
            [],
            ['Periode', $this->meta['dari']->translatedFormat('d F Y') . ' s.d. ' . $this->meta['sampai']->translatedFormat('d F Y')],
            ['Gedung', $this->meta['gedung']],
            ['Status', $this->meta['status']],
            ['Jumlah laporan dalam berkas', $this->jumlah],
            ['Dibuat oleh', $this->meta['oleh'] . ', ' . $this->meta['dibuat']->translatedFormat('d F Y H:i')],
            [],
            ['INDIKATOR KINERJA', 'NILAI'],
            ['Laporan masuk', $r['total']],
            ['Laporan tuntas', $r['tuntas']],
            ['Completion rate', $r['completion_rate'] . '%'],
            ['Rata-rata response time', StatistikService::formatDurasi($r['respons_jam'])],
            ['Rata-rata resolution time', StatistikService::formatDurasi($r['resolusi_jam'])],
            ['Backlog (belum tertangani)', $r['backlog']],
            ['Melewati target waktu', $r['terlambat']],
            ['Rata-rata kepuasan', $r['kepuasan'] ? $r['kepuasan'] . ' / 5 (' . $r['jumlah_penilaian'] . ' penilaian)' : '–'],
            ['Laporan duplikat', $r['duplikat']],
            ['Laporan ditolak', $r['ditolak']],
            ['Pemeliharaan preventif (tuntas / total)', $r['preventif_tuntas'] . ' / ' . $r['preventif_total']],
            [],
            ['PER KATEGORI', 'JUMLAH'],
        ];
        foreach ($r['per_kategori'] as $k => $n) {
            $baris[] = [Ref::kategori($k), $n];
        }
        $baris[] = [];
        $baris[] = ['PER GEDUNG', 'JUMLAH'];
        foreach ($r['per_gedung'] as $g => $n) {
            $baris[] = [$g, $n];
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        $gaya = [1 => ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '8B1A1A']]], 2 => ['font' => ['italic' => true]]];
        foreach ($sheet->toArray() as $i => $row) {
            if (in_array($row[0] ?? null, ['INDIKATOR KINERJA', 'PER KATEGORI', 'PER GEDUNG'], true)) {
                $gaya[$i + 1] = ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8B1A1A']]];
            }
        }

        return $gaya;
    }
}
