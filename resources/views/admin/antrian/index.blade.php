@extends('layouts.app')
@section('title', $baca ? 'Semua Laporan' : 'Antrian Laporan')

@section('header')
    @if ($baca)
        <x-page-header title="Semua Laporan" badge="F-03 Pemantauan Laporan" sub="Seluruh laporan dari semua pelapor — tampilan hanya baca untuk pimpinan." />
    @else
        <x-page-header title="Verifikasi & Penugasan" badge="F-02 Verifikasi & Penugasan" sub="Pusat kendali alur kerja — pastikan tidak ada laporan yang terlewat." />
    @endif
@endsection

@section('content')
<div data-live hidden></div>
@php
    $st = $filter['status'];
    $detail = fn ($l) => $baca ? route('laporan.show', $l) : route('admin.antrian.show', $l);
    $tabs = ['perlu' => 'Perlu Verifikasi', 'proses' => 'Dalam Proses', 'terlambat' => 'Terlambat', 'selesai' => 'Selesai', 'dinilai' => 'Dinilai', 'ditolak' => 'Ditolak', 'duplikat' => 'Duplikat', 'semua' => 'Semua'];
    $hitungTab = [
        'perlu' => ($perStatus['baru'] ?? 0) + ($perStatus['terverifikasi'] ?? 0),
        'proses' => $ringkasan['proses'], 'terlambat' => $ringkasan['terlambat'],
    ];
    $q = fn ($extra) => route($rute, array_merge(array_filter(\Illuminate\Support\Arr::except($filter, 'status')), $extra));
@endphp

<div class="summary">
    <a href="{{ $q(['status' => 'baru']) }}" class="sum"><b>{{ $ringkasan['baru'] }}</b><small>Baru</small></a>
    <a href="{{ $q(['status' => 'proses']) }}" class="sum"><b>{{ $ringkasan['proses'] }}</b><small>Diproses</small></a>
    <a href="{{ $q(['status' => 'terlambat']) }}" class="sum {{ $ringkasan['terlambat'] ? 'warn' : '' }}"><b>{{ $ringkasan['terlambat'] }}</b><small>Terlambat</small></a>
    <a href="{{ $q(['status' => 'selesai']) }}" class="sum"><b>{{ $ringkasan['selesai'] }}</b><small>Tuntas bln ini</small></a>
</div>

<div class="chips">
    @foreach ($tabs as $k => $label)
        <a href="{{ $q(['status' => $k]) }}" class="chip {{ $st === $k ? 'active' : '' }}">{{ $label }}@if(!empty($hitungTab[$k])) <span class="n">{{ $hitungTab[$k] }}</span>@endif</a>
    @endforeach
</div>

@php $nFilter = count(array_filter(\Illuminate\Support\Arr::only($filter, ['gedung', 'kategori', 'dari', 'sampai']))); @endphp
<form method="GET" class="filter-bar">
    <input type="hidden" name="status" value="{{ $st }}">
    <div class="filter-top">
        <label class="filter-search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari judul, tiket, deskripsi" aria-label="Cari laporan">
        </label>
        <button type="button" class="filter-btn mobile-only" data-filter-toggle aria-controls="panel-filter-antrian">
            <x-icon name="filter" /> Filter @if($nFilter)<span class="n">{{ $nFilter }}</span>@endif
        </button>
    </div>
    <div class="filter-panel" id="panel-filter-antrian">
        <label class="filter-field"><span>Gedung</span>
            <select name="gedung" class="select select-sm" data-autosubmit>
                <option value="">Semua gedung</option>
                @foreach ($gedung as $g)<option value="{{ $g->id_gedung }}" @selected(($filter['gedung'] ?? null) == $g->id_gedung)>{{ $g->nama_gedung }}</option>@endforeach
            </select>
        </label>
        <label class="filter-field"><span>Kategori</span>
            <select name="kategori" class="select select-sm" data-autosubmit>
                <option value="">Semua kategori</option>
                @foreach (\App\Support\Ref::KATEGORI as $k => $v)<option value="{{ $k }}" @selected(($filter['kategori'] ?? null) === $k)>{{ $v['label'] }}</option>@endforeach
            </select>
        </label>
        <label class="filter-field"><span>Dari</span>
            <input class="input input-sm" type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" data-autosubmit>
        </label>
        <label class="filter-field"><span>Sampai</span>
            <input class="input input-sm" type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" data-autosubmit>
        </label>
        @if ($nFilter || ! empty($filter['q']))
            <div class="filter-actions"><a href="{{ route($rute, ['status' => $st]) }}" class="btn btn-ghost btn-sm"><x-icon name="x" class="ico ico-xs" /> Reset filter</a></div>
        @endif
    </div>
</form>

@if ($laporan->isEmpty())
    <div class="card"><x-empty icon="check-circle" title="{{ $baca ? 'Tidak ada laporan' : 'Antrean kosong' }}">Tidak ada laporan pada filter ini.</x-empty></div>
@else
    <div class="list">
        @foreach ($laporan as $l)
            @php $dup = $duplikat[$l->id_laporan] ?? 0; @endphp
            <div class="item" style="align-items:flex-start">
                <span class="item-flag flag-{{ $l->prioritas }}"></span>
                <x-kategori-icon :kategori="$l->jenis_kerusakan" />
                <a href="{{ $detail($l) }}" class="meta">
                    <div class="item-top">
                        <span class="tiket-pill">#{{ $l->nomor_tiket }}</span>
                        <x-status-badge :status="$l->status" />
                        <x-prioritas-badge :prioritas="$l->prioritas" />
                        @if ($l->sumber === 'preventif')<span class="badge b-violet">Preventif</span>@endif
                        @if ($dup)<span class="badge b-gold"><x-icon name="copy" class="ico ico-xs" /> Indikasi duplikat ({{ $dup }})</span>@endif
                        @if ($l->isTerlambat())<span class="badge b-red"><x-icon name="alert" class="ico ico-xs" /> Terlambat</span>@endif
                    </div>
                    <h3 style="margin-top:7px">{{ $l->judul }}</h3>
                    <p class="clip">{{ $l->ruangan->gedung->nama_gedung }}, Lt. {{ $l->ruangan->lantai }}@if($l->aset) · {{ $l->aset->nama_aset }}@endif</p>
                    <div class="time">
                        {{ $l->waktu_lapor->diffForHumans() }} · {{ $l->pelapor->nama }}
                        @if ($l->penugasanAktif) · <b>{{ $l->penugasanAktif->teknisi->nama }}</b>, target {{ $l->penugasanAktif->target_selesai?->translatedFormat('d M H:i') }}@endif
                    </div>
                </a>
                <div class="row only-desktop" style="gap:8px;align-self:center">
                    @if ($baca)
                        <a href="{{ $detail($l) }}" class="btn btn-outline btn-sm">Detail</a>
                    @elseif (in_array($l->status, ['baru', 'terverifikasi']))
                        <a href="{{ route('admin.antrian.show', [$l, 'tugaskan' => 1]) }}" class="btn btn-primary btn-sm">Verifikasi &amp; Tugaskan</a>
                    @else
                        <a href="{{ route('admin.antrian.show', $l) }}" class="btn btn-outline btn-sm">Detail</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    @include('partials.pager', ['p' => $laporan])
@endif
@endsection
