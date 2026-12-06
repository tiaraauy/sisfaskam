@extends('layouts.app')
@section('title', 'Data Fasilitas & Aset')

@section('header')
    <x-page-header title="Data Fasilitas & Aset" badge="F-07 Manajemen Data Fasilitas" />
@endsection

@section('content')
@php $emoji = ['ac_listrik' => '❄️', 'sanitasi' => '🚿', 'furnitur' => '🪑', 'lainnya' => '📽️']; @endphp

<form method="GET" class="search-card">
    <x-icon name="search" />
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari gedung, ruangan, atau aset" aria-label="Cari">
    @if ($q)<a href="{{ route('admin.fasilitas.index') }}" class="btn btn-ghost btn-sm">Hapus</a>@endif
</form>

@unless ($q)
    <div class="chips">
        @foreach ($gedungList as $g)
            <a href="{{ route('admin.fasilitas.index', ['gedung' => $g->id_gedung, 'tampil' => $tampil]) }}" class="chip {{ $gedung?->id_gedung == $g->id_gedung ? 'active' : '' }}">{{ \Illuminate\Support\Str::after($g->nama_gedung, 'Gedung ') }}</a>
        @endforeach
        <a href="{{ route('admin.gedung.create') }}" class="chip" title="Tambah gedung"><x-icon name="plus" class="ico ico-sm" /> Gedung</a>
    </div>
@endunless

@if ($gedung && ! $q)
    <div class="card card-sm row-between wrap">
        <div class="row">
            <span class="k-icon k-maroon"><x-icon name="building" /></span>
            <div>
                <b>{{ $gedung->nama_gedung }}</b>
                <p class="muted small">Kode {{ $gedung->kode_gedung }} · {{ $gedung->jumlah_lantai }} lantai · {{ $gedung->ruangan_count }} ruangan · {{ $aset->count() }} aset</p>
            </div>
        </div>
        <div class="row" style="gap:8px">
            <a href="{{ route('admin.gedung.edit', $gedung) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="ico ico-xs" /> Ubah</a>
            <a href="{{ route('admin.ruangan.create', ['gedung' => $gedung->id_gedung]) }}" class="btn btn-soft btn-sm"><x-icon name="plus" class="ico ico-xs" /> Ruangan</a>
        </div>
    </div>
    <div class="chips" style="padding-bottom:0">
        <a href="{{ route('admin.fasilitas.index', ['gedung' => $gedung->id_gedung, 'tampil' => 'ruangan']) }}" class="chip chip-sm {{ $tampil === 'ruangan' ? 'active' : '' }}">Ruangan <span class="n">{{ $ruangan->count() }}</span></a>
        <a href="{{ route('admin.fasilitas.index', ['gedung' => $gedung->id_gedung, 'tampil' => 'aset']) }}" class="chip chip-sm {{ $tampil === 'aset' ? 'active' : '' }}">Aset <span class="n">{{ $aset->count() }}</span></a>
        <a href="{{ route('admin.fasilitas.index', ['gedung' => $gedung->id_gedung, 'tampil' => 'aset', 'kondisi' => 'rusak']) }}" class="chip chip-sm {{ request('kondisi') ? 'active' : '' }}">Perlu perhatian <span class="n">{{ $aset->where('kondisi', '!=', 'baik')->count() }}</span></a>
    </div>
@endif

@if ($q || $tampil === 'ruangan')
    @if ($q)<p class="section-label">Ruangan</p>@endif
    <div class="tiles">
        @forelse ($ruangan as $r)
            <a href="{{ route('admin.ruangan.show', $r) }}" class="tile">
                <span class="k-icon k-maroon">🏫</span>
                <h3>{{ $r->nama_ruangan }}</h3>
                <small>{{ $r->aset_count }} aset · {{ $r->kode_ruangan }}@if($q) · {{ $r->gedung->kode_gedung }}@endif</small>
                <span class="state {{ $r->kondisi }}">{{ \App\Support\Ref::KONDISI[$r->kondisi]['label'] }}</span>
            </a>
        @empty
            <div class="card" style="grid-column:1/-1"><x-empty icon="building" title="Belum ada ruangan">Tambahkan ruangan untuk gedung ini.</x-empty></div>
        @endforelse
    </div>
@endif

@if ($q || $tampil === 'aset')
    @if ($q)<p class="section-label">Aset</p>@endif
    <div class="tiles">
        @forelse ($aset->when(request('kondisi'), fn ($c) => $c->where('kondisi', '!=', 'baik')) as $a)
            <a href="{{ route('riwayat.show', $a) }}" class="tile">
                <span class="k-icon k-maroon">{{ $emoji[$a->kategori] ?? '📦' }}</span>
                <h3 class="truncate">{{ $a->nama_aset }}</h3>
                <small>{{ $a->kode_inventaris }} · {{ $a->ruangan->nama_ruangan }}</small>
                <span class="state {{ $a->kondisi }}">{{ \App\Support\Ref::KONDISI[$a->kondisi]['label'] }}</span>
            </a>
        @empty
            <div class="card" style="grid-column:1/-1"><x-empty icon="box" title="Tidak ada aset">Tidak ada aset yang cocok.</x-empty></div>
        @endforelse
    </div>
@endif

<div class="cta-float">
    <button type="button" data-modal-open="modal-tambah" class="btn btn-primary btn-block btn-lg"><x-icon name="plus" /> Tambah Data</button>
</div>
@endsection

@push('modals')
<div class="modal" id="modal-tambah" role="dialog" aria-modal="true" aria-labelledby="judul-tambah">
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-sheet">
        <div class="modal-head">
            <div><h2 id="judul-tambah">Tambah Data Master</h2><p>Data berjenjang: gedung → ruangan → aset</p></div>
            <button class="modal-close" data-modal-close aria-label="Tutup"><x-icon name="x" class="ico ico-sm" /></button>
        </div>
        <div class="list">
            <a href="{{ route('admin.gedung.create') }}" class="item card-flat"><span class="k-icon k-maroon"><x-icon name="building" /></span><div class="meta"><h3>Gedung</h3><p>Satuan terbesar fasilitas kampus</p></div><x-icon name="chevron-right" class="ico ico-sm" /></a>
            <a href="{{ route('admin.ruangan.create', ['gedung' => $gedung?->id_gedung]) }}" class="item card-flat"><span class="k-icon k-blue"><x-icon name="door" /></span><div class="meta"><h3>Ruangan</h3><p>Ruang kelas, lab, toilet, kantor, area umum</p></div><x-icon name="chevron-right" class="ico ico-sm" /></a>
            <a href="{{ route('admin.aset.create') }}" class="item card-flat"><span class="k-icon k-amber"><x-icon name="box" /></span><div class="meta"><h3>Aset</h3><p>AC, proyektor, kursi, keran, dan lainnya</p></div><x-icon name="chevron-right" class="ico ico-sm" /></a>
        </div>
    </div>
</div>
@endpush
