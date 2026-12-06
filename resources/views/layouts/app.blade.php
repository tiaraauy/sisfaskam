@php
    $u = auth()->user();
    $peran = $u->nama_peran;
    $belumDibaca = $u->notifikasi()->where('status_baca', false)->count();
    $antrianBaru = $peran === 'admin' ? \App\Models\Laporan::where('status', 'baru')->count() : 0;
    $tugasAktif = $peran === 'teknisi' ? $u->jumlahTugasAktif() : 0;

    // Menu per peran sesuai matriks hak akses (Tabel 3.11).
    $menu = match ($peran) {
        'admin' => [
            ['Antrian', 'clipboard', 'admin.antrian.index', 'admin.antrian.*', 'c-amber', $antrianBaru],
            ['Aset', 'building', 'admin.fasilitas.index', ['admin.fasilitas.*', 'admin.gedung.*', 'admin.ruangan.*', 'admin.aset.*'], 'c-blue'],
            ['Jadwal', 'calendar', 'jadwal.index', 'jadwal.*', 'c-indigo'],
            ['Dashboard', 'chart', 'dashboard', 'dashboard', 'c-green'],
        ],
        'teknisi' => [
            ['Tugas', 'clipboard', 'tugas.index', 'tugas.*', 'c-amber', $tugasAktif],
            ['Jadwal', 'calendar', 'jadwal.index', 'jadwal.*', 'c-indigo'],
            ['Riwayat', 'history', 'riwayat.index', 'riwayat.*', 'c-blue'],
            ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*', 'c-amber', $belumDibaca],
        ],
        'pimpinan' => [
            ['Dashboard', 'chart', 'dashboard', 'dashboard', 'c-green'],
            ['Laporan', 'file-text', 'monitoring.laporan', ['monitoring.laporan', 'laporan.show'], 'c-amber'],
            ['Riwayat', 'history', 'riwayat.index', 'riwayat.*', 'c-blue'],
            ['Ekspor', 'download', 'ekspor.index', 'ekspor.*', 'c-indigo'],
            ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*', 'c-amber', $belumDibaca],
        ],
        default => [
            ['Beranda', 'home', 'beranda', 'beranda', ''],
            ['Laporan', 'clipboard', 'laporan.index', ['laporan.index', 'laporan.show', 'penilaian.*'], ''],
            ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*', '', $belumDibaca],
            ['Profil', 'user', 'profil', 'profil', ''],
        ],
    };

    // Menu tambahan di sidebar/drawer.
    $menuLain = array_values(array_filter([
        $peran === 'admin' ? ['Riwayat Perbaikan', 'history', 'riwayat.index', 'riwayat.*'] : null,
        $peran === 'admin' ? ['Ekspor Rekap', 'download', 'ekspor.index', 'ekspor.*'] : null,
        $peran === 'admin' ? ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*', $belumDibaca] : null,
        $peran !== 'pelapor' ? ['Lapor Kerusakan', 'plus', 'laporan.create', 'laporan.create'] : null,
        $peran !== 'pelapor' ? ['Laporan Saya', 'file-text', 'laporan.index', ['laporan.index', 'laporan.show', 'penilaian.*']] : null,
        $peran !== 'pelapor' ? ['Profil', 'user', 'profil', 'profil'] : null,
    ]));
    $aktif = fn ($pola) => request()->routeIs(...(array) $pola);
    // Jenis badge yang diperbarui otomatis oleh sinkronisasi antar peran.
    $jenisBadge = fn ($rute) => ['admin.antrian.index' => 'antrian', 'tugas.index' => 'tugas', 'notifikasi.index' => 'notif'][$rute] ?? null;
    $versiSinkron = app(\App\Services\SinkronService::class)->status($u)['versi'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#8b1a1a">
    <title>@yield('title', 'Beranda') · SiFasKam Unhas</title>
    <link rel="icon" href="{{ asset('img/logo-unhas.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body data-sync-url="{{ route('sinkron') }}" data-sync-v="{{ $versiSinkron }}" class="role-{{ $peran }}">
<div class="app">
    {{-- Sidebar (desktop) / drawer (mobile) --}}
    <aside class="sidebar" aria-label="Navigasi utama">
        <div class="sidebar-brand">
            <img src="{{ asset('img/logo-unhas.png') }}" alt="">
            <div>
                <b>UNIVERSITAS HASANUDDIN</b>
                <small>SISTEM LAYANAN FASILITAS KAMPUS</small>
            </div>
        </div>
        @if ($peran === 'pelapor')
            <a href="{{ route('laporan.create') }}" class="btn btn-gold btn-block" style="margin:4px 0 8px"><x-icon name="plus" class="ico ico-sm" /> Lapor Kerusakan</a>
        @endif
        <div class="sidebar-label">Menu</div>
        @foreach ($menu as $m)
            <a href="{{ route($m[2]) }}" class="side-link {{ $aktif($m[3]) ? 'active' : '' }}">
                <x-icon :name="$m[1]" /> {{ $m[0] }}
                @if ($jb = $jenisBadge($m[2]))<span class="count {{ empty($m[5]) ? 'hidden' : '' }}" data-badge="{{ $jb }}">{{ $m[5] ?? 0 }}</span>@endif
            </a>
        @endforeach
        @if ($menuLain)
            <div class="sidebar-label">Lainnya</div>
            @foreach ($menuLain as $m)
                <a href="{{ route($m[2]) }}" class="side-link {{ $aktif($m[3]) ? 'active' : '' }}">
                    <x-icon :name="$m[1]" /> {{ $m[0] }}
                    @if ($jb = $jenisBadge($m[2]))<span class="count {{ empty($m[4]) ? 'hidden' : '' }}" data-badge="{{ $jb }}">{{ $m[4] ?? 0 }}</span>@endif
                </a>
            @endforeach
        @endif
        <div class="sidebar-user">
            <span class="avatar" style="background:rgba(255,255,255,.16)">{{ $u->inisial }}</span>
            <div class="meta">
                <b>{{ $u->nama }}</b>
                <small>{{ $u->label_peran }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}" @include('partials.konfirmasi-keluar')>
                @csrf
                <button type="submit" title="Keluar" aria-label="Keluar dari akun"><x-icon name="log-out" class="ico ico-sm" /></button>
            </form>
        </div>
    </aside>
    <div class="drawer-backdrop"></div>

    <main class="main">
        @yield('header')
        <div class="container">
            <div class="content">
                @if ($errors->any() && ! View::hasSection('hide-errors'))
                    <div class="alert alert-error" role="alert">
                        <x-icon name="alert" />
                        <div>Periksa kembali isian Anda:
                            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </main>

    {{-- Navigasi bawah mengambang (mobile) --}}
    <nav class="bottom-nav" aria-label="Navigasi bawah">
        @foreach ($menu as $i => $m)
            @if ($peran === 'pelapor' && $i === 2)
                <a href="{{ route('laporan.create') }}" class="bn-item bn-fab {{ request()->routeIs('laporan.create') ? 'active' : '' }}">
                    <span class="fab"><x-icon name="plus" /></span> Lapor
                </a>
            @endif
            <a href="{{ route($m[2]) }}" class="bn-item {{ $m[4] }} {{ $aktif($m[3]) ? 'active' : '' }}">
                <x-icon :name="$m[1]" />
                {{ $m[0] }}
                @if ($jb = $jenisBadge($m[2]))
                    <span class="badge-n {{ empty($m[5]) ? 'hidden' : '' }}" data-badge="{{ $jb }}">{{ ($m[5] ?? 0) > 99 ? '99+' : ($m[5] ?? 0) }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</div>

{{-- Notifikasi kilat --}}
<div class="toast-wrap" aria-live="polite">
    @if (session('sukses'))
        <div class="alert alert-success"><x-icon name="check-circle" /> <div>{{ session('sukses') }}</div></div>
    @endif
    @if (session('error'))
        <div class="alert alert-error"><x-icon name="alert" /> <div>{{ session('error') }}</div></div>
    @endif
</div>

@stack('modals')

@include('partials.dialog-konfirmasi')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
