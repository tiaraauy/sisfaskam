<?php

namespace App\Exports\Sheets;

use App\Models\Laporan;
use App\Services\StatistikService;
use App\Support\Ref;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarLaporanSheet implements FromCollection, WithHeadings, WithMapping, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(private Collection $laporan, private StatistikService $statistik) {}

    public function title(): string
    {
        return 'Daftar Laporan';
    }

    public function collection(): Collection
    {
        return $this->laporan;
    }

    public function headings(): array
    {
        return ['No. Tiket', 'Waktu Lapor', 'Judul', 'Kategori', 'Gedung', 'Ruangan', 'Aset', 'Pelapor', 'Prioritas',
            'Status', 'Teknisi', 'Target Selesai', 'Waktu Selesai', 'Response Time (jam)', 'Resolution Time (jam)', 'Nilai', 'Ulasan'];
    }

    /** @param Laporan $l */
    public function map($l): array
    {
        $selesai = $l->waktuStatus('selesai');

        return [
            $l->nomor_tiket,
            $l->waktu_lapor?->format('d/m/Y H:i'),
            $l->judul,
            Ref::kategori($l->jenis_kerusakan),
            $l->ruangan?->gedung?->nama_gedung,
            $l->ruangan?->nama_ruangan,
            $l->aset ? "{$l->aset->nama_aset} ({$l->aset->kode_inventaris})" : '-',
            $l->pelapor?->nama,
            Ref::prioritas($l->prioritas),
            Ref::status($l->status),
            $l->penugasanAktif?->teknisi?->nama ?? '-',
            $l->penugasanAktif?->target_selesai?->format('d/m/Y H:i') ?? '-',
            $selesai?->format('d/m/Y H:i') ?? '-',
            $this->statistik->selisihJam($l, 'ditugaskan') ?? '-',
            $this->statistik->selisihJam($l, 'selesai') ?? '-',
            $l->penilaian?->nilai ?? '-',
            $l->penilaian?->ulasan ?? '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8B1A1A']]]];
    }
}
