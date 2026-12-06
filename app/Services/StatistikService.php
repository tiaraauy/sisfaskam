<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Pengguna;
use App\Support\Ref;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Pengolahan indikator kinerja pemeliharaan (Tabel 2.3, F-05).
 * Waktu respons & penyelesaian dihitung dari selisih waktu pada riwayat_status (Tabel 4.4).
 */
class StatistikService
{
    public function hitung(Carbon $dari, Carbon $sampai, ?int $gedung = null): array
    {
        $laporan = Laporan::with(['riwayatStatus', 'penilaian', 'ruangan.gedung', 'aset', 'penugasanAktif.teknisi'])
            ->where('sumber', 'pelaporan')
            ->whereBetween('waktu_lapor', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($gedung, fn ($q) => $q->whereHas('ruangan', fn ($r) => $r->where('id_gedung', $gedung)))
            ->get();

        $total = $laporan->count();
        $tuntas = $laporan->whereIn('status', Ref::STATUS_TUNTAS);
        $respons = $laporan->map(fn ($l) => $this->selisihJam($l, 'ditugaskan'))->filter(fn ($v) => $v !== null);
        $resolusi = $laporan->map(fn ($l) => $this->selisihJam($l, 'selesai'))->filter(fn ($v) => $v !== null);
        $nilai = $laporan->pluck('penilaian.nilai')->filter();

        $preventif = Laporan::where('sumber', 'preventif')
            ->whereBetween('waktu_lapor', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($gedung, fn ($q) => $q->whereHas('ruangan', fn ($r) => $r->where('id_gedung', $gedung)));

        return [
            'total'            => $total,
            'tuntas'           => $tuntas->count(),
            'respons_jam'      => $respons->isEmpty() ? null : round($respons->avg(), 1),
            'resolusi_jam'     => $resolusi->isEmpty() ? null : round($resolusi->avg(), 1),
            'completion_rate'  => $total ? round($tuntas->count() / $total * 100, 1) : 0,
            'backlog'          => $laporan->whereIn('status', Ref::STATUS_AKTIF)->count(),
            'kepuasan'         => $nilai->isEmpty() ? null : round($nilai->avg(), 2),
            'jumlah_penilaian' => $nilai->count(),
            'terlambat'        => $laporan->filter->isTerlambat()->count(),
            'duplikat'         => $laporan->whereIn('status', ['duplikat'])->count(),
            'ditolak'          => $laporan->whereIn('status', ['ditolak'])->count(),
            'preventif_total'  => (clone $preventif)->count(),
            'preventif_tuntas' => (clone $preventif)->whereIn('status', Ref::STATUS_TUNTAS)->count(),
            'per_status'       => $this->perStatus($laporan),
            'per_kategori'     => $this->perKategori($laporan),
            'per_gedung'       => $this->perGedung($laporan),
            'tren'             => $this->tren($laporan, $dari, $sampai),
            'aset_teratas'     => $this->asetTeratas($laporan),
            'teknisi'          => $this->kinerjaTeknisi($laporan),
            'sebaran_nilai'    => collect(range(1, 5))->mapWithKeys(fn ($n) => [$n => $nilai->filter(fn ($v) => (int) $v === $n)->count()])->all(),
        ];
    }

    /** Selisih jam antara waktu lapor dan pertama kali laporan mencapai status tertentu. */
    public function selisihJam(Laporan $l, string $status): ?float
    {
        $w = $l->riwayatStatus->firstWhere('status_baru', $status)?->waktu_perubahan;

        return $w ? round($l->waktu_lapor->diffInMinutes($w) / 60, 2) : null;
    }

    private function perStatus(Collection $laporan): array
    {
        return collect(Ref::STATUS)->map(fn ($s, $kode) => $laporan->where('status', $kode)->count())->all();
    }

    private function perKategori(Collection $laporan): array
    {
        return collect(Ref::KATEGORI)->map(fn ($k, $kode) => $laporan->where('jenis_kerusakan', $kode)->count())->all();
    }

    private function perGedung(Collection $laporan): array
    {
        return $laporan->groupBy(fn ($l) => $l->ruangan?->gedung?->nama_gedung ?? '-')
            ->map->count()->sortDesc()->all();
    }

    private function tren(Collection $laporan, Carbon $dari, Carbon $sampai): array
    {
        $harian = $dari->diffInDays($sampai) <= 31;
        $periode = $harian
            ? CarbonPeriod::create($dari->copy()->startOfDay(), '1 day', $sampai->copy()->startOfDay())
            : CarbonPeriod::create($dari->copy()->startOfMonth(), '1 month', $sampai->copy()->startOfMonth());
        $kunci = $harian ? 'Y-m-d' : 'Y-m';

        $hasil = [];
        foreach ($periode as $t) {
            $hasil[$t->format($kunci)] = [
                'label'   => $harian ? $t->translatedFormat('d M') : $t->translatedFormat('M Y'),
                'masuk'   => 0,
                'selesai' => 0,
            ];
        }
        foreach ($laporan as $l) {
            $k = $l->waktu_lapor->format($kunci);
            if (isset($hasil[$k])) {
                $hasil[$k]['masuk']++;
                if (in_array($l->status, Ref::STATUS_TUNTAS, true)) {
                    $hasil[$k]['selesai']++;
                }
            }
        }

        return array_values($hasil);
    }

    private function asetTeratas(Collection $laporan): array
    {
        return $laporan->whereNotNull('id_aset')->groupBy('id_aset')
            ->map(fn ($g) => ['aset' => $g->first()->aset, 'jumlah' => $g->count()])
            ->sortByDesc('jumlah')->take(5)->values()->all();
    }

    private function kinerjaTeknisi(Collection $laporan): array
    {
        $teknisi = Pengguna::whereHas('peran', fn ($q) => $q->where('nama_peran', 'teknisi'))->get();

        return $teknisi->map(function (Pengguna $t) use ($laporan) {
            $milik = $laporan->filter(fn ($l) => $l->penugasanAktif?->id_teknisi == $t->id_pengguna);
            $nilai = $milik->pluck('penilaian.nilai')->filter();
            $resolusi = $milik->map(fn ($l) => $this->selisihJam($l, 'selesai'))->filter(fn ($v) => $v !== null);

            return [
                'nama'     => $t->nama,
                'inisial'  => $t->inisial,
                'tugas'    => $milik->count(),
                'selesai'  => $milik->whereIn('status', Ref::STATUS_TUNTAS)->count(),
                'aktif'    => $milik->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])->count(),
                'nilai'    => $nilai->isEmpty() ? null : round($nilai->avg(), 1),
                'resolusi' => $resolusi->isEmpty() ? null : round($resolusi->avg(), 1),
            ];
        })->sortByDesc('tugas')->values()->all();
    }

    /** Format jam menjadi teks ringkas, mis. 1,5 jam / 2,3 hari. */
    public static function formatDurasi(?float $jam): string
    {
        if ($jam === null) {
            return '–';
        }
        if ($jam < 1) {
            return round($jam * 60) . ' mnt';
        }
        if ($jam < 48) {
            return str_replace('.', ',', (string) round($jam, 1)) . ' jam';
        }

        return str_replace('.', ',', (string) round($jam / 24, 1)) . ' hari';
    }
}
