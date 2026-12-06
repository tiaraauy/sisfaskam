@extends('layouts.app')
@section('title', 'Laporan Saya')

@section('header')
    <x-page-header title="Laporan Saya" badge="F-03 Pelacakan Status" sub="Pantau status penanganan setiap laporan yang kamu kirim." />
@endsection

@section('content')
<div data-live hidden></div>
@php
    $st = $filter['status'] ?? null;
    $tab = is_array($st) ? 'tuntas' : ($st ?: 'semua');
    $tabs = ['semua' => ['Semua', []], 'aktif' => ['Aktif', ['status' => 'aktif']], 'tuntas' => ['Tuntas', ['status' => ['selesai', 'dinilai']]], 'ditutup' => ['Ditolak/Duplikat', ['status' => ['ditolak', 'duplikat']]]];
    if (is_array($st) && in_array('ditolak', $st)) $tab = 'ditutup';
@endphp

<div class="chips">
    @foreach ($tabs as $k => [$label, $q])
        <a href="{{ route('laporan.index', array_merge($q, array_filter(['gedung' => $filter['gedung'] ?? null]))) }}" class="chip {{ $tab === $k ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" class="filter-bar">
    @if ($st)
        @foreach ((array) $st as $s)<input type="hidden" name="status{{ is_array($st) ? '[]' : '' }}" value="{{ $s }}">@endforeach
    @endif
    <div class="filter-top">
        <label class="filter-search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari judul atau nomor tiket" aria-label="Cari laporan">
        </label>
        <button type="button" class="filter-btn mobile-only" data-filter-toggle aria-controls="panel-filter-laporan">
            <x-icon name="filter" /> Filter @if(!empty($filter['gedung']))<span class="n">1</span>@endif
        </button>
    </div>
    <div class="filter-panel" id="panel-filter-laporan">
        <label class="filter-field full"><span>Gedung</span>
            <select name="gedung" class="select select-sm" data-autosubmit>
                <option value="">Semua gedung</option>
                @foreach ($gedung as $g)
                    <option value="{{ $g->id_gedung }}" @selected(($filter['gedung'] ?? null) == $g->id_gedung)>{{ $g->nama_gedung }}</option>
                @endforeach
            </select>
        </label>
    </div>
</form>

@if ($laporan->isEmpty())
    <div class="card"><x-empty icon="clipboard" title="Belum ada laporan">Laporan yang kamu kirim akan muncul di sini beserta status terkininya.</x-empty></div>
@else
    <div class="list list-2">
        @foreach ($laporan as $l)
            <a href="{{ route('laporan.show', $l) }}" class="item">
                <x-kategori-icon :kategori="$l->jenis_kerusakan" />
                <div class="meta">
                    <div class="item-top"><span class="tiket">#{{ $l->nomor_tiket }}</span><x-status-badge :status="$l->status" /></div>
                    <h3 class="clip" style="margin-top:6px">{{ $l->judul }}</h3>
                    <p class="clip">{{ $l->lokasi }}</p>
                    <div class="time">{{ $l->waktu_lapor->translatedFormat('d M Y, H:i') }}@if($l->penugasanAktif) · {{ $l->penugasanAktif->teknisi->nama }}@endif</div>
                </div>
                <x-icon name="chevron-right" class="ico ico-sm muted" />
            </a>
        @endforeach
    </div>
    @include('partials.pager', ['p' => $laporan])
@endif

<div class="cta-float only-mobile">
    <a href="{{ route('laporan.create') }}" class="btn btn-primary btn-block btn-lg"><x-icon name="plus" /> Lapor Kerusakan Baru</a>
</div>
@endsection
