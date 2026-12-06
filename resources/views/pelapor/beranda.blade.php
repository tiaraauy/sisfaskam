@extends('layouts.app')
@section('title', 'Beranda')

@php $u = auth()->user(); $belum = $u->notifikasi()->where('status_baca', false)->count(); @endphp

@section('header')
<header class="page-header" style="padding-bottom:70px">
    <div class="container">
        <div class="row-between">
            <div class="greet">
                <span class="avatar">{{ $u->inisial }}</span>
                <div>
                    <small>Selamat datang kembali,</small>
                    <h1>{{ $u->nama }}</h1>
                    <div class="id">{{ $u->identitas_kampus }} • {{ $u->unit }}</div>
                </div>
            </div>
            <a href="{{ route('notifikasi.index') }}" class="ph-btn ph-bell" aria-label="Notifikasi">
                <x-icon name="bell" />
                <span class="dot {{ $belum ? '' : 'hidden' }}" data-notif-dot></span>
            </a>
        </div>
        <div class="uni-pill">
            <img src="{{ asset('img/logo-unhas.png') }}" alt="">
            <div><b>UNIVERSITAS HASANUDDIN</b><small>SISTEM LAYANAN FASILITAS KAMPUS</small></div>
        </div>
        @if ($pengumuman)
            <div class="announce">
                <span class="ic"><x-icon name="megaphone" class="ico ico-sm" /></span>
                <div class="meta"><b>Pengumuman Kampus</b><span>{{ $pengumuman }}</span></div>
                <a href="#" data-modal-open="modal-pengumuman">Cek →</a>
            </div>
        @endif
    </div>
</header>
@endsection

@section('content')
<div data-live hidden></div>
<div class="cols">
    <div class="stack" style="gap:16px">
        @if ($perluDinilai)
            <a href="{{ route('penilaian.create', $perluDinilai) }}" class="alert alert-warn">
                <x-icon name="star" />
                <div class="grow">Perbaikan <b>#{{ $perluDinilai->nomor_tiket }}</b> telah selesai. Beri penilaian atas hasil perbaikannya?</div>
                <x-icon name="chevron-right" class="ico ico-sm" />
            </a>
        @endif

        {{-- Statistik laporan --}}
        <section class="card">
            <div class="card-title">
                <h2>Statistik Laporanmu</h2>
                <a href="{{ route('laporan.index') }}" class="link-more">Riwayat →</a>
            </div>
            <div class="stat-hero">
                <div class="donut" style="--p: {{ $persen }}">
                    <div class="donut-inner"><div><b>{{ $persen }}%</b><small>SELESAI</small></div></div>
                </div>
                <div>
                    <h3>{{ $total }} Laporan Total</h3>
                    <p>Tercatat pada {{ $semester }}</p>
                    <div class="pill-row">
                        <a href="{{ route('laporan.index', ['status' => 'aktif']) }}" class="pill-stat amber">{{ $aktif }} Aktif</a>
                        <a href="{{ route('laporan.index', ['status' => ['selesai', 'dinilai']]) }}" class="pill-stat green">{{ $tuntas }} Tuntas</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Kategori pelaporan --}}
        <section class="card">
            <div class="row-between" style="margin-bottom:16px">
                <div>
                    <h2 class="label-caps" style="font-size:13px">Kategori Pelaporan</h2>
                    <p class="muted small">Pilih fasilitas kampus yang terkendala</p>
                </div>
                <span class="badge b-slate">Cepat &amp; Tepat</span>
            </div>
            <div class="cat-grid">
                @foreach (\App\Support\Ref::KATEGORI as $kode => $k)
                    <a href="{{ route('laporan.create', ['kategori' => $kode]) }}" class="cat-item">
                        <x-kategori-icon :kategori="$kode" />
                        <b>{{ $k['label'] }}</b>
                        <small>{{ $k['sub'] }}</small>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <div class="stack" style="gap:16px">
        {{-- Laporan aktif --}}
        @if ($laporanAktif)
            @php
                $tahap = ['baru' => 0, 'terverifikasi' => 0, 'ditugaskan' => 1, 'dikerjakan' => 2, 'tertunda' => 2][$laporanAktif->status] ?? 3;
                $tek = $laporanAktif->penugasanAktif?->teknisi;
            @endphp
            <section class="card active-report" data-poll-status="{{ route('laporan.status', $laporanAktif) }}" data-status="{{ $laporanAktif->status }}">
                <div class="row-between">
                    <div class="head"><span class="badge-dot" style="color:#f59e0b"></span> Laporan Aktif <span class="muted">|</span> <span class="tiket">#{{ $laporanAktif->nomor_tiket }}</span></div>
                    <x-status-badge :status="$laporanAktif->status" />
                </div>
                <h3>{{ $laporanAktif->judul }}</h3>
                <div class="loc"><x-icon name="map-pin" class="ico ico-sm" /> {{ $laporanAktif->lokasi }}</div>
                <div class="progress-steps">
                    @foreach (['Diterima', 'Ditugaskan', 'Pengerjaan', 'Selesai'] as $i => $t)
                        <span class="{{ $i < $tahap ? 'on' : ($i === $tahap ? 'now' : '') }}">{{ $t }}</span>
                    @endforeach
                </div>
                <div class="progress"><span style="width: {{ $laporanAktif->progres }}%"></span></div>
                <a href="{{ route('laporan.show', $laporanAktif) }}" class="tech-row">
                    @if ($tek)
                        <span class="avatar avatar-light">{{ $tek->inisial }}</span>
                        <div class="meta">
                            <b>{{ $tek->nama }}</b>
                            <small>{{ $tek->spesialisasi }} • Target {{ $laporanAktif->penugasanAktif->target_selesai?->isToday() ? 'Hari Ini' : $laporanAktif->penugasanAktif->target_selesai?->translatedFormat('d M') }}</small>
                        </div>
                    @else
                        <span class="avatar avatar-light"><x-icon name="clock" class="ico ico-sm" /></span>
                        <div class="meta"><b>Menunggu penugasan</b><small>Laporan sedang diverifikasi admin</small></div>
                    @endif
                    <span class="link-more">Pantau <x-icon name="chevron-right" class="ico ico-xs" /></span>
                </a>
            </section>
        @else
            <section class="card">
                <x-empty icon="check-circle" title="Tidak ada laporan aktif">Semua laporanmu sudah tertangani. Temukan kerusakan? Laporkan sekarang.</x-empty>
            </section>
        @endif

        <div class="cta-float">
            <a href="{{ route('laporan.create') }}" class="btn btn-primary btn-block btn-lg"><x-icon name="plus" /> Lapor Kerusakan Baru</a>
        </div>
    </div>
</div>
@endsection

@if ($pengumuman)
@push('modals')
<div class="modal" id="modal-pengumuman" role="dialog" aria-modal="true">
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-sheet">
        <div class="modal-head">
            <div><h2>Pengumuman Kampus</h2><p>Pemeliharaan fasilitas terjadwal</p></div>
            <button class="modal-close" data-modal-close aria-label="Tutup"><x-icon name="x" class="ico ico-sm" /></button>
        </div>
        <div class="alert alert-info"><x-icon name="megaphone" /><div>{{ $pengumuman }}. Mohon maklum apabila fasilitas terkait tidak dapat digunakan sementara.</div></div>
    </div>
</div>
@endpush
@endif
