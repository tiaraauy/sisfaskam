@extends('layouts.app')
@section('title', 'Riwayat Perbaikan')

@section('header')
    <x-page-header title="Riwayat Perbaikan" badge="F-06 Riwayat Perbaikan" sub="Rekam jejak perbaikan setiap aset sebagai dasar keputusan pemeliharaan." />
@endsection

@section('content')
<form method="GET" class="filter-bar">
    <div class="filter-top">
        <label class="filter-search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari aset, kode, atau ruangan" aria-label="Cari aset">
        </label>
        <button type="button" class="filter-btn mobile-only" data-filter-toggle aria-controls="panel-filter-riwayat">
            <x-icon name="filter" /> Filter @if(request('gedung'))<span class="n">1</span>@endif
        </button>
    </div>
    <div class="filter-panel" id="panel-filter-riwayat">
        <label class="filter-field"><span>Gedung</span>
            <select name="gedung" class="select select-sm" data-autosubmit>
                <option value="">Semua gedung</option>
                @foreach ($gedung as $g)<option value="{{ $g->id_gedung }}" @selected(request('gedung') == $g->id_gedung)>{{ $g->nama_gedung }}</option>@endforeach
            </select>
        </label>
        <label class="filter-field"><span>Urutkan</span>
            <select name="urut" class="select select-sm" data-autosubmit>
                <option value="sering" @selected($urut === 'sering')>Paling sering</option>
                <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                <option value="nama" @selected($urut === 'nama')>Nama aset</option>
            </select>
        </label>
    </div>
</form>

@if ($aset->isEmpty())
    <div class="card"><x-empty icon="history" title="Tidak ada aset">Coba kata kunci lain.</x-empty></div>
@else
    <div class="list list-2">
        @foreach ($aset as $a)
            <a href="{{ route('riwayat.show', $a) }}" class="item">
                <x-kategori-icon :kategori="$a->kategori" />
                <div class="meta">
                    <h3 class="clip">{{ $a->nama_aset }} — {{ $a->ruangan->nama_ruangan }}</h3>
                    <p class="clip">{{ $a->kode_inventaris }} · {{ $a->riwayat_perbaikan_count }} perbaikan tercatat</p>
                    <div class="time">{{ $a->ruangan->gedung->nama_gedung }}@if($a->riwayat_perbaikan_max_waktu_selesai) · terakhir {{ \Carbon\Carbon::parse($a->riwayat_perbaikan_max_waktu_selesai)->translatedFormat('d M Y') }}@endif</div>
                </div>
                <span class="state {{ $a->kondisi }}" style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700">{{ \App\Support\Ref::KONDISI[$a->kondisi]['label'] }}</span>
            </a>
        @endforeach
    </div>
    @include('partials.pager', ['p' => $aset])
@endif
@endsection
