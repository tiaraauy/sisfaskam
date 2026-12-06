<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Laporan Fasilitas</title>
<style>
    @page { margin: 26px 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f1d24; }
    .head { border-bottom: 3px solid #8b1a1a; padding-bottom: 8px; margin-bottom: 12px; }
    .head table { width: 100%; }
    .head img { width: 44px; }
    h1 { font-size: 15px; margin: 0; color: #8b1a1a; }
    .sub { color: #555; font-size: 10px; margin-top: 2px; }
    .meta td { padding: 1px 10px 1px 0; font-size: 9.5px; }
    .kpi { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 10px -6px 12px; }
    .kpi td { background: #fbe7e6; border-radius: 6px; padding: 7px 8px; width: 16.6%; }
    .kpi b { display: block; font-size: 14px; color: #8b1a1a; }
    .kpi span { font-size: 8.5px; color: #555; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #8b1a1a; color: #fff; text-align: left; padding: 5px 4px; font-size: 8.5px; }
    table.data td { padding: 4px; border-bottom: 1px solid #eee; vertical-align: top; }
    table.data tr:nth-child(even) td { background: #fdf7f6; }
    .r { text-align: right; }
    .foot { position: fixed; bottom: -12px; left: 0; right: 0; font-size: 8px; color: #888; text-align: right; }
</style>
</head>
<body>
<div class="head">
    <table><tr>
        <td style="width:52px">@if (file_exists(public_path('img/logo-unhas.png')))<img src="{{ public_path('img/logo-unhas.png') }}">@endif</td>
        <td>
            <h1>REKAPITULASI LAPORAN KERUSAKAN FASILITAS KAMPUS</h1>
            <div class="sub">Universitas Hasanuddin — Sistem Layanan &amp; Pelaporan Fasilitas Kampus</div>
        </td>
        <td style="text-align:right">
            <table class="meta" style="margin-left:auto">
                <tr><td>Periode</td><td><b>{{ $meta['dari']->translatedFormat('d M Y') }} – {{ $meta['sampai']->translatedFormat('d M Y') }}</b></td></tr>
                <tr><td>Gedung / Status</td><td>{{ $meta['gedung'] }} / {{ $meta['status'] }}</td></tr>
                <tr><td>Dicetak</td><td>{{ $meta['dibuat']->translatedFormat('d M Y H:i') }} oleh {{ $meta['oleh'] }}</td></tr>
            </table>
        </td>
    </tr></table>
</div>

<table class="kpi"><tr>
    <td><b>{{ $ringkasan['total'] }}</b><span>Laporan masuk</span></td>
    <td><b>{{ $ringkasan['completion_rate'] }}%</b><span>Completion rate</span></td>
    <td><b>{{ \App\Services\StatistikService::formatDurasi($ringkasan['respons_jam']) }}</b><span>Rata-rata response time</span></td>
    <td><b>{{ \App\Services\StatistikService::formatDurasi($ringkasan['resolusi_jam']) }}</b><span>Rata-rata resolution time</span></td>
    <td><b>{{ $ringkasan['backlog'] }}</b><span>Backlog</span></td>
    <td><b>{{ $ringkasan['kepuasan'] ? number_format($ringkasan['kepuasan'], 2, ',', '') . '/5' : '–' }}</b><span>Kepuasan ({{ $ringkasan['jumlah_penilaian'] }} ulasan)</span></td>
</tr></table>

<table class="data">
    <thead><tr>
        <th>No. Tiket</th><th>Waktu Lapor</th><th>Judul</th><th>Kategori</th><th>Lokasi</th><th>Pelapor</th>
        <th>Prioritas</th><th>Status</th><th>Teknisi</th><th>Selesai</th><th class="r">Resolusi</th><th class="r">Nilai</th>
    </tr></thead>
    <tbody>
    @forelse ($laporan as $l)
        <tr>
            <td>{{ $l->nomor_tiket }}</td>
            <td>{{ $l->waktu_lapor->format('d/m/Y H:i') }}</td>
            <td>{{ $l->judul }}</td>
            <td>{{ \App\Support\Ref::kategori($l->jenis_kerusakan) }}</td>
            <td>{{ $l->ruangan?->gedung?->kode_gedung }} · {{ $l->ruangan?->nama_ruangan }}</td>
            <td>{{ $l->pelapor?->nama }}</td>
            <td>{{ \App\Support\Ref::prioritas($l->prioritas) }}</td>
            <td>{{ \App\Support\Ref::status($l->status) }}</td>
            <td>{{ $l->penugasanAktif?->teknisi?->nama ?? '–' }}</td>
            <td>{{ $l->waktuStatus('selesai')?->format('d/m/Y') ?? '–' }}</td>
            <td class="r">{{ \App\Services\StatistikService::formatDurasi($statistik->selisihJam($l, 'selesai')) }}</td>
            <td class="r">{{ $l->penilaian?->nilai ?? '–' }}</td>
        </tr>
    @empty
        <tr><td colspan="12" style="text-align:center;padding:16px">Tidak ada laporan pada rentang ini.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="foot">SiFasKam Unhas · Total {{ $laporan->count() }} laporan</div>
</body>
</html>
