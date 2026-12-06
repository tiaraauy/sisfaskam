@extends('layouts.app')
@section('title', 'Ekspor Rekap')

@section('header')
    <x-page-header title="Ekspor Rekap" badge="F-10 Ekspor Laporan" :back="route('dashboard')" />
@endsection

@section('content')
<form method="GET" action="{{ route('ekspor.unduh') }}" class="stack narrow" style="gap:16px;width:100%;margin:0 auto" data-export-form data-url-hitung="{{ route('ekspor.hitung') }}" data-download>
    <section class="card">
        <div class="grid-2">
            <div class="field">
                <label class="label" for="dari">Dari</label>
                <input class="input" type="date" id="dari" name="dari" value="{{ $dari }}" required>
            </div>
            <div class="field">
                <label class="label" for="sampai">Sampai</label>
                <input class="input" type="date" id="sampai" name="sampai" value="{{ $sampai }}" required>
            </div>
        </div>
        <div class="grid-2 mt-2">
            <div class="field">
                <label class="label" for="gedung">Gedung</label>
                <select class="select" id="gedung" name="gedung">
                    <option value="">Semua gedung</option>
                    @foreach ($gedung as $g)<option value="{{ $g->id_gedung }}" @selected($gedungId == $g->id_gedung)>{{ $g->nama_gedung }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label class="label" for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($status === 'aktif')>Masih aktif</option>
                    @foreach (\App\Support\Ref::STATUS as $k => $s)<option value="{{ $k }}" @selected($status === $k)>{{ $s['label'] }}</option>@endforeach
                </select>
            </div>
        </div>
    </section>

    <div class="radio-cards">
        <label class="radio-card big">
            <input type="radio" name="format" value="pdf" checked>
            <span class="rc"><x-icon name="file-text" class="ico" style="width:34px;height:34px;color:#94a3b8" /> PDF</span>
        </label>
        <label class="radio-card big">
            <input type="radio" name="format" value="excel">
            <span class="rc"><x-icon name="sheet" class="ico" style="width:34px;height:34px;color:#16a34a" /> Excel</span>
        </label>
    </div>

    <section class="card">
        <p class="muted" data-export-info>Menghitung cakupan rekap…</p>
    </section>

    <div class="cta-float">
        <button type="submit" class="btn btn-primary btn-block btn-lg" data-loading-text="Menyiapkan berkas…"><x-icon name="download" class="ico ico-sm" /> Unduh Rekap</button>
    </div>
</form>
@endsection
