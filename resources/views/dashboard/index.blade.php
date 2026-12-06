@extends('layouts.app')
@section('title', 'Dashboard Monitoring')

@section('header')
    <x-page-header title="Dashboard Monitoring" badge="F-05 Dashboard & Statistik" :sub="'Periode ' . $dari->translatedFormat('d M Y') . ' – ' . $sampai->translatedFormat('d M Y')" />
@endsection

@php
    /** Perubahan dibanding periode sebelumnya. $naikBaik: apakah kenaikan itu baik. */
    $delta = function ($kini, $lalu, bool $naikBaik, string $satuan = '') {
        if ($kini === null || $lalu === null || $lalu == 0) return null;
        $d = round(($kini - $lalu) / $lalu * 100);
        if ($d == 0) return ['flat', 'Stabil'];
        $baik = ($d > 0) === $naikBaik;
        return [($d > 0 ? 'up' : 'down') . '-' . ($baik ? 'good' : 'bad'), ($d > 0 ? '+' : '') . $d . '%'];
    };
    $maxKat = max(1, max($d['per_kategori']));
    $maxGed = max(1, ...array_values($d['per_gedung'] ?: [0]));
    $maxNilai = max(1, ...array_values($d['sebaran_nilai']));
    $statusTampil = ['baru', 'terverifikasi', 'ditugaskan', 'dikerjakan', 'tertunda', 'selesai', 'dinilai', 'ditolak', 'duplikat'];
    $maxSt = max(1, ...array_map(fn ($s) => $d['per_status'][$s] ?? 0, $statusTampil));
    $exportQs = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'gedung' => $gedungId];
@endphp

@section('content')
<div data-live hidden></div>
{{-- Filter periode & gedung: satu baris di atas grafik (UJI-12) --}}
<div class="filter-bar">
    <div class="chips">
        @foreach (\App\Http\Controllers\DashboardController::PERIODE as $k => $label)
            <a href="{{ route('dashboard', array_filter(['periode' => $k, 'gedung' => $gedungId])) }}" class="chip chip-sm {{ $periode === $k ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
        <button type="button" class="chip chip-sm {{ $periode === 'kustom' ? 'active' : '' }}" data-filter-toggle aria-controls="panel-filter-dashboard">
            <x-icon name="calendar" class="ico ico-xs" /> Kustom
        </button>
    </div>
    {{-- Ganti gedung: pertahankan periode/rentang yang sedang aktif --}}
    <form method="GET" class="filter-top">
        @if ($periode === 'kustom')
            <input type="hidden" name="dari" value="{{ $dari->toDateString() }}">
            <input type="hidden" name="sampai" value="{{ $sampai->toDateString() }}">
        @else
            <input type="hidden" name="periode" value="{{ $periode }}">
        @endif
        <select name="gedung" class="select select-sm" style="flex:1" data-autosubmit aria-label="Gedung">
            <option value="">Semua gedung</option>
            @foreach ($gedung as $g)<option value="{{ $g->id_gedung }}" @selected($gedungId == $g->id_gedung)>{{ $g->nama_gedung }}</option>@endforeach
        </select>
        <a href="{{ route('ekspor.index', $exportQs) }}" class="filter-btn btn-icon-text" aria-label="Ekspor rekap"><x-icon name="download" /> <span class="lbl">Ekspor</span></a>
    </form>
    {{-- Rentang tanggal kustom --}}
    <form method="GET" class="filter-panel keep-toggle {{ $periode === 'kustom' ? 'is-open' : '' }}" id="panel-filter-dashboard">
        @if ($gedungId)<input type="hidden" name="gedung" value="{{ $gedungId }}">@endif
        <label class="filter-field"><span>Dari</span>
            <input class="input input-sm" type="date" name="dari" value="{{ $dari->toDateString() }}" required>
        </label>
        <label class="filter-field"><span>Sampai</span>
            <input class="input input-sm" type="date" name="sampai" value="{{ $sampai->toDateString() }}" required>
        </label>
        <div class="filter-actions"><button class="btn btn-primary btn-sm" type="submit">Terapkan</button></div>
    </form>
</div>

{{-- Indikator kinerja (Tabel 2.3) --}}
<div class="kpis">
    @php
        $kpi = [
            ['Laporan masuk', 'inbox', $d['total'], '', $delta($d['total'], $sebelum['total'], false), null],
            ['Response time', 'timer', \App\Services\StatistikService::formatDurasi($d['respons_jam']), 'rata-rata', $delta($d['respons_jam'], $sebelum['respons_jam'], false), 'Laporan masuk → ditugaskan'],
            ['Resolution time', 'clock', \App\Services\StatistikService::formatDurasi($d['resolusi_jam']), 'rata-rata', $delta($d['resolusi_jam'], $sebelum['resolusi_jam'], false), 'Laporan masuk → selesai'],
            ['Completion rate', 'check-circle', $d['completion_rate'] . '%', $d['tuntas'] . ' tuntas', $delta($d['completion_rate'], $sebelum['completion_rate'], true), null],
            ['Kepuasan', 'star', $d['kepuasan'] ? number_format($d['kepuasan'], 2, ',', '') : '–', '/ 5 · ' . $d['jumlah_penilaian'] . ' ulasan', $delta($d['kepuasan'], $sebelum['kepuasan'], true), null],
        ];
    @endphp
    @foreach ($kpi as $i => [$lbl, $ic, $val, $sub, $dl, $title])
        <div class="kpi {{ $i === 0 ? 'accent' : '' }}" @if($title) title="{{ $title }}" @endif>
            <span class="lbl"><x-icon :name="$ic" class="ico ico-xs" /> {{ $lbl }}</span>
            <span class="val">{{ $val }} <small>{{ $sub }}</small></span>
            @if ($dl)
                <span class="delta {{ $dl[0] }}" @if($i === 0) style="color:#fde68a" @endif>
                    <x-icon :name="str_starts_with($dl[0], 'up') ? 'trending-up' : (str_starts_with($dl[0], 'down') ? 'trending-down' : 'repeat')" class="ico ico-xs" /> {{ $dl[1] }} vs periode lalu
                </span>
            @else
                <span class="delta flat">—</span>
            @endif
        </div>
    @endforeach
</div>

<div class="summary">
    <div class="sum"><b>{{ $d['backlog'] }}</b><small>Backlog</small></div>
    <div class="sum {{ $d['terlambat'] ? 'warn' : '' }}"><b>{{ $d['terlambat'] }}</b><small>Lewat target</small></div>
    <div class="sum"><b>{{ $d['duplikat'] + $d['ditolak'] }}</b><small>Duplikat / Ditolak</small></div>
    <div class="sum"><b>{{ $d['preventif_tuntas'] }}/{{ $d['preventif_total'] }}</b><small>Preventif</small></div>
</div>

<section class="card">
    <div class="card-title">
        <div><h2>Laporan Terbaru</h2><p class="sub">Masuk dari seluruh pelapor · diperbarui otomatis</p></div>
        <a href="{{ auth()->user()->isAdmin() ? route('admin.antrian.index', ['status' => 'semua']) : route('monitoring.laporan') }}" class="link-more">Semua →</a>
    </div>
    @forelse ($terbaru as $l)
        <a href="{{ auth()->user()->isAdmin() ? route('admin.antrian.show', $l) : route('laporan.show', $l) }}" class="row" style="padding:10px 0;border-top:1px solid var(--line);align-items:flex-start">
            <x-kategori-icon :kategori="$l->jenis_kerusakan" size="40" />
            <div class="grow">
                <div class="item-top"><span class="tiket">#{{ $l->nomor_tiket }}</span><x-status-badge :status="$l->status" /></div>
                <b class="small truncate" style="display:block;margin-top:3px">{{ $l->judul }}</b>
                <span class="xs muted">{{ $l->waktu_lapor->diffForHumans() }} · {{ $l->pelapor->nama }} · {{ $l->ruangan->gedung->kode_gedung }}@if($l->penugasanAktif) · {{ $l->penugasanAktif->teknisi->nama }}@endif</span>
            </div>
        </a>
    @empty
        <p class="muted small">Belum ada laporan.</p>
    @endforelse
</section>

<div class="cols">
    <section class="card">
        <div class="card-title">
            <div><h2>Tren Laporan</h2><p class="sub">Laporan masuk vs tuntas per {{ count($d['tren']) > 0 && $dari->diffInDays($sampai) <= 31 ? 'hari' : 'bulan' }}</p></div>
        </div>
        <div class="chart-box tall"><canvas id="grafikTren" role="img" aria-label="Grafik tren laporan masuk dan tuntas"></canvas></div>
        <div class="legend">
            <span><i style="background:#257de0"></i>Laporan masuk</span>
            <span><i style="background:#f47230"></i>Tuntas</span>
        </div>
        <details class="mt-2">
            <summary class="small muted" style="cursor:pointer">Lihat sebagai tabel</summary>
            <div class="table-wrap mt-1">
                <table class="table">
                    <thead><tr><th>Periode</th><th class="right">Masuk</th><th class="right">Tuntas</th></tr></thead>
                    <tbody>@foreach ($d['tren'] as $t)<tr><td>{{ $t['label'] }}</td><td class="right num">{{ $t['masuk'] }}</td><td class="right num">{{ $t['selesai'] }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </details>
    </section>

    <section class="card">
        <div class="card-title"><h2>Per Kategori</h2></div>
        <div class="bars">
            @foreach ($d['per_kategori'] as $k => $n)
                <div class="bar-row" title="{{ \App\Support\Ref::kategori($k) }}: {{ $n }} laporan">
                    <span class="name">{{ \App\Support\Ref::kategori($k) }}</span>
                    <span class="bar-track"><span style="width: {{ $n / $maxKat * 100 }}%"></span></span>
                    <b>{{ $n }}</b>
                </div>
            @endforeach
        </div>
        <hr class="divider">
        <div class="card-title"><h2>Status Laporan</h2></div>
        <div class="bars">
            @foreach ($statusTampil as $s)
                <div class="bar-row" title="{{ \App\Support\Ref::status($s) }}: {{ $d['per_status'][$s] ?? 0 }} laporan">
                    <span class="name">{{ \App\Support\Ref::status($s) }}</span>
                    <span class="bar-track"><span style="width: {{ ($d['per_status'][$s] ?? 0) / $maxSt * 100 }}%"></span></span>
                    <b>{{ $d['per_status'][$s] ?? 0 }}</b>
                </div>
            @endforeach
        </div>
    </section>
</div>

<div class="cols-3">
    <section class="card">
        <div class="card-title"><h2>Per Gedung</h2></div>
        <div class="bars">
            @forelse ($d['per_gedung'] as $g => $n)
                <div class="bar-row" title="{{ $g }}: {{ $n }} laporan">
                    <span class="name">{{ \Illuminate\Support\Str::after($g, 'Gedung ') }}</span>
                    <span class="bar-track"><span style="width: {{ $n / $maxGed * 100 }}%"></span></span>
                    <b>{{ $n }}</b>
                </div>
            @empty
                <p class="muted small">Belum ada data.</p>
            @endforelse
        </div>
    </section>

    <section class="card">
        <div class="card-title"><h2>Aset Paling Sering Rusak</h2></div>
        @forelse ($d['aset_teratas'] as $i => $a)
            <a href="{{ route('riwayat.show', $a['aset']) }}" class="row" style="padding:8px 0;border-bottom:1px solid var(--line)">
                <span class="avatar avatar-light" style="width:30px;height:30px;font-size:12px">{{ $i + 1 }}</span>
                <div class="grow small"><b class="truncate" style="display:block">{{ $a['aset']->nama_aset }}</b><span class="muted xs">{{ $a['aset']->kode_inventaris }}</span></div>
                <span class="badge b-maroon">{{ $a['jumlah'] }}×</span>
            </a>
        @empty
            <p class="muted small">Belum ada data.</p>
        @endforelse
    </section>

    <section class="card">
        <div class="card-title"><h2>Sebaran Kepuasan</h2></div>
        <div class="bars">
            @foreach (array_reverse($d['sebaran_nilai'], true) as $n => $jml)
                <div class="bar-row" style="grid-template-columns:52px 1fr auto" title="{{ $n }} bintang: {{ $jml }} penilaian">
                    <span class="name">{{ $n }} ★</span>
                    <span class="bar-track"><span style="width: {{ $jml / $maxNilai * 100 }}%;background:#d99a06"></span></span>
                    <b>{{ $jml }}</b>
                </div>
            @endforeach
        </div>
    </section>
</div>

<section class="card">
    <div class="card-title"><h2>Kinerja Teknisi</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Teknisi</th><th class="right">Tugas</th><th class="right">Tuntas</th><th class="right">Aktif</th><th class="right">Rata-rata penyelesaian</th><th class="right">Nilai</th></tr></thead>
            <tbody>
            @foreach ($d['teknisi'] as $t)
                <tr>
                    <td><span class="row"><span class="avatar" style="width:32px;height:32px;font-size:11px">{{ $t['inisial'] }}</span><b>{{ $t['nama'] }}</b></span></td>
                    <td class="right num">{{ $t['tugas'] }}</td>
                    <td class="right num">{{ $t['selesai'] }}</td>
                    <td class="right num">{{ $t['aktif'] }}</td>
                    <td class="right num">{{ \App\Services\StatistikService::formatDurasi($t['resolusi']) }}</td>
                    <td class="right num">{{ $t['nilai'] ? number_format($t['nilai'], 1, ',', '') . ' ★' : '–' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const data = @json($d['tren']);
    const el = document.getElementById('grafikTren');
    if (!window.Chart || !el) return;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#6b6977';
    new Chart(el, {
        type: 'line',
        data: {
            labels: data.map(d => d.label),
            datasets: [
                { label: 'Laporan masuk', data: data.map(d => d.masuk), borderColor: '#257de0', backgroundColor: 'rgba(37,125,224,.08)', fill: true, borderWidth: 2, tension: 0, pointRadius: data.length > 20 ? 0 : 4, pointHoverRadius: 6, pointBackgroundColor: '#257de0', pointBorderColor: '#fff', pointBorderWidth: 2 },
                { label: 'Tuntas', data: data.map(d => d.selesai), borderColor: '#f47230', backgroundColor: 'transparent', borderWidth: 2, tension: 0, pointRadius: data.length > 20 ? 0 : 4, pointHoverRadius: 6, pointBackgroundColor: '#f47230', pointBorderColor: '#fff', pointBorderWidth: 2 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: '#1f1d24', padding: 10, cornerRadius: 10, titleFont: { weight: '700' } },
            },
            scales: {
                x: { grid: { display: false }, border: { color: '#e5dbda' }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                y: { beginAtZero: true, grid: { color: '#f1eaea' }, border: { display: false }, ticks: { precision: 0 } },
            },
        },
    });
})();
</script>
@endpush
