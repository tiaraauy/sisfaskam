<?php

namespace App\Http\Controllers;

use App\Exports\RekapLaporanExport;
use App\Models\Gedung;
use App\Models\Laporan;
use App\Services\StatistikService;
use App\Support\Ref;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/** F-10 Ekspor Laporan ke PDF/Excel. */
class EksporController extends Controller
{
    public function index(Request $request)
    {
        return view('ekspor.index', [
            'dari'   => $request->query('dari', today()->startOfMonth()->toDateString()),
            'sampai' => $request->query('sampai', today()->toDateString()),
            'status' => $request->query('status'),
            'gedungId' => $request->query('gedung'),
            'gedung' => Gedung::orderBy('nama_gedung')->get(),
        ]);
    }

    /** Jumlah laporan yang akan tercakup (ditampilkan langsung di halaman). */
    public function hitung(Request $request)
    {
        $f = $this->filter($request);
        $q = $this->query($f);

        return [
            'jumlah'  => (clone $q)->count(),
            'teknisi' => (clone $q)->whereHas('penugasanAktif')->with('penugasanAktif')->get()->pluck('penugasanAktif.id_teknisi')->unique()->count(),
        ];
    }

    public function unduh(Request $request, StatistikService $statistik)
    {
        $f = $this->filter($request);
        $request->validate(['format' => ['required', Rule::in(['pdf', 'excel'])]]);

        $laporan = $this->query($f)
            ->with(['ruangan.gedung', 'aset', 'pelapor', 'penugasanAktif.teknisi', 'riwayatStatus', 'penilaian'])
            ->orderBy('waktu_lapor')->get();

        $ringkasan = $statistik->hitung($f['dari'], $f['sampai'], $f['gedung']);
        $meta = [
            'dari' => $f['dari'], 'sampai' => $f['sampai'],
            'gedung' => $f['gedung'] ? Gedung::find($f['gedung'])?->nama_gedung : 'Semua gedung',
            'status' => $f['status'] ? Ref::status($f['status']) : 'Semua status',
            'oleh' => $request->user()->nama, 'dibuat' => now(),
        ];
        $nama = 'rekap-laporan-fasilitas_' . $f['dari']->format('Ymd') . '-' . $f['sampai']->format('Ymd');

        if ($request->query('format') === 'excel') {
            return Excel::download(new RekapLaporanExport($laporan, $ringkasan, $meta, $statistik), "{$nama}.xlsx");
        }

        return Pdf::loadView('ekspor.pdf', compact('laporan', 'ringkasan', 'meta', 'statistik'))
            ->setPaper('a4', 'landscape')
            ->download("{$nama}.pdf");
    }

    private function filter(Request $request): array
    {
        $request->validate([
            'dari'   => ['required', 'date'],
            'sampai' => ['required', 'date', 'after_or_equal:dari'],
            'status' => ['nullable', Rule::in(array_merge(array_keys(Ref::STATUS), ['aktif']))],
            'gedung' => ['nullable', 'exists:gedung,id_gedung'],
        ], ['sampai.after_or_equal' => 'Tanggal "Sampai" harus setelah tanggal "Dari".']);

        return [
            'dari'   => Carbon::parse($request->query('dari'))->startOfDay(),
            'sampai' => Carbon::parse($request->query('sampai'))->endOfDay(),
            'status' => $request->query('status') ?: null,
            'gedung' => $request->integer('gedung') ?: null,
        ];
    }

    private function query(array $f)
    {
        return Laporan::query()->where('sumber', 'pelaporan')->filter([
            'dari' => $f['dari']->toDateString(), 'sampai' => $f['sampai']->toDateString(),
            'status' => $f['status'], 'gedung' => $f['gedung'],
        ]);
    }
}
