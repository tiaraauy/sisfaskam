@extends('layouts.app')
@section('title', 'Tugas Saya')

@php $u = auth()->user(); @endphp

@section('header')
<header class="page-header" style="padding-bottom:70px">
    <div class="container">
        <div class="row-between">
            <div class="greet">
                <span class="avatar">{{ $u->inisial }}</span>
                <div>
                    <small>Selamat bertugas,</small>
                    <h1>{{ $u->nama }}</h1>
                    <div class="id">{{ $u->spesialisasi }}</div>
                </div>
            </div>
            <button type="button" class="ph-btn drawer-toggle" data-drawer-open aria-label="Menu"><x-icon name="menu" /></button>
        </div>
        <span class="badge-gold">Penugasan Teknisi · F-03 &amp; F-06</span>
    </div>
</header>
@endsection

@section('content')
<div data-live hidden></div>
<div class="summary">
    <a href="{{ route('tugas.index') }}" class="sum"><b>{{ $hitung['aktif'] }}</b><small>Aktif</small></a>
    <div class="sum"><b>{{ $hitung['dikerjakan'] }}</b><small>Dikerjakan</small></div>
    <div class="sum {{ $hitung['terlambat'] ? 'warn' : '' }}"><b>{{ $hitung['terlambat'] }}</b><small>Terlambat</small></div>
    <a href="{{ route('tugas.index', ['tab' => 'selesai']) }}" class="sum"><b>{{ $hitung['selesai'] }}</b><small>Selesai</small></a>
</div>

<div class="chips">
    @foreach (['aktif' => 'Tugas Aktif', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $k => $l)
        <a href="{{ route('tugas.index', ['tab' => $k]) }}" class="chip {{ $tab === $k ? 'active' : '' }}">{{ $l }}</a>
    @endforeach
</div>

@if ($tugas->isEmpty())
    <div class="card"><x-empty icon="check-circle" title="{{ $tab === 'aktif' ? 'Tidak ada tugas aktif' : 'Belum ada tugas' }}">Tugas baru dari admin akan muncul di sini dan dikirim sebagai notifikasi.</x-empty></div>
@else
    <div class="list list-2">
        @foreach ($tugas as $l)
            <a href="{{ route('tugas.show', $l) }}" class="item" style="align-items:flex-start">
                <span class="item-flag flag-{{ $l->prioritas }}"></span>
                <x-kategori-icon :kategori="$l->jenis_kerusakan" />
                <div class="meta">
                    <div class="item-top">
                        <span class="tiket">#{{ $l->nomor_tiket }}</span>
                        <x-prioritas-badge :prioritas="$l->prioritas" />
                        <x-status-badge :status="$l->status" />
                        @if ($l->sumber === 'preventif')<span class="badge b-violet">Preventif</span>@endif
                    </div>
                    <h3 style="margin-top:6px">{{ $l->judul }}</h3>
                    <p class="clip"><x-icon name="map-pin" class="ico ico-xs" /> {{ $l->ruangan->gedung->nama_gedung }}, Lt. {{ $l->ruangan->lantai }}</p>
                    @if ($l->penugasanAktif?->target_selesai && in_array($l->status, ['ditugaskan', 'dikerjakan', 'tertunda']))
                        <div class="time {{ $l->isTerlambat() ? 'text-red bold' : '' }}"><x-icon name="clock" class="ico ico-xs" /> Target {{ $l->penugasanAktif->target_selesai->translatedFormat('d M, H:i') }} ({{ $l->penugasanAktif->target_selesai->diffForHumans() }})</div>
                    @endif
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
