<?php

namespace App\Exports;

use App\Services\StatistikService;
use App\Support\Ref;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RekapLaporanExport implements WithMultipleSheets
{
    public function __construct(
        private Collection $laporan,
        private array $ringkasan,
        private array $meta,
        private StatistikService $statistik,
    ) {}

    public function sheets(): array
    {
        return [
            new Sheets\RingkasanSheet($this->ringkasan, $this->meta, $this->laporan->count()),
            new Sheets\DaftarLaporanSheet($this->laporan, $this->statistik),
        ];
    }
}
