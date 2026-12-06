<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Services\StatistikService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** F-05 Dashboard Monitoring & Statistik (Gambar 4.5). */
class DashboardController extends Controller
{
    public const PERIODE = [
        '7h'    => '7 Hari',
        '30h'   => '30 Hari',
        'bulan' => 'Bulan Ini',
        '6b'    => '6 Bulan',
        '12b'   => '12 Bulan',
    ];

    public function index(Request $request, StatistikService $statistik)
    {
        [$dari, $sampai, $periode] = self::rentang($request);
        $gedung = $request->integer('gedung') ?: null;

        $data = $statistik->hitung($dari, $sampai, $gedung);

        // Pembanding periode sebelumnya untuk indikator naik/turun.
        $durasi = $dari->diffInDays($sampai) + 1;
        $sebelum = $statistik->hitung($dari->copy()->subDays($durasi), $dari->copy()->subDay(), $gedung);

        // Laporan terbaru dari seluruh pelapor (tersinkron dengan antrean admin).
        $terbaru = \App\Models\Laporan::with(['ruangan.gedung', 'pelapor', 'penugasanAktif.teknisi'])
            ->where('sumber', 'pelaporan')
            ->when($gedung, fn ($q) => $q->whereHas('ruangan', fn ($r) => $r->where('id_gedung', $gedung)))
            ->latest('waktu_lapor')->limit(6)->get();

        return view('dashboard.index', [
            'd' => $data, 'sebelum' => $sebelum, 'terbaru' => $terbaru, 'dari' => $dari, 'sampai' => $sampai, 'periode' => $periode,
            'gedungId' => $gedung, 'gedung' => Gedung::orderBy('nama_gedung')->get(),
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string} */
    public static function rentang(Request $request): array
    {
        if ($request->filled('dari') && $request->filled('sampai')) {
            return [Carbon::parse($request->query('dari'))->startOfDay(), Carbon::parse($request->query('sampai'))->endOfDay(), 'kustom'];
        }

        $p = $request->query('periode', '6b');

        return match ($p) {
            '7h'    => [today()->subDays(6), now()->endOfDay(), $p],
            '30h'   => [today()->subDays(29), now()->endOfDay(), $p],
            'bulan' => [today()->startOfMonth(), now()->endOfDay(), $p],
            '12b'   => [today()->subMonths(11)->startOfMonth(), now()->endOfDay(), $p],
            default => [today()->subMonths(5)->startOfMonth(), now()->endOfDay(), '6b'],
        };
    }
}
