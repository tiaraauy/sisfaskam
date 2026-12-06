@extends('layouts.app')
@section('title', $gedung->exists ? 'Ubah Gedung' : 'Tambah Gedung')

@section('header')
    <x-page-header :title="$gedung->exists ? 'Ubah Gedung' : 'Tambah Gedung'" badge="F-07 Data Master Gedung" :back="route('admin.fasilitas.index', $gedung->exists ? ['gedung' => $gedung->id_gedung] : [])" />
@endsection

@section('content')
<div class="narrow stack" style="gap:16px;width:100%;margin:0 auto">
    <form method="POST" action="{{ $gedung->exists ? route('admin.gedung.update', $gedung) : route('admin.gedung.store') }}" class="card form" data-guard>
        @csrf
        @if ($gedung->exists) @method('PUT') @endif
        <div class="field">
            <label class="label" for="nama_gedung">Nama gedung</label>
            <input class="input" id="nama_gedung" name="nama_gedung" value="{{ old('nama_gedung', $gedung->nama_gedung) }}" placeholder="Contoh: Gedung Teknik Informatika" required>
        </div>
        <div class="grid-2">
            <div class="field">
                <label class="label" for="kode_gedung">Kode gedung</label>
                <input class="input" id="kode_gedung" name="kode_gedung" value="{{ old('kode_gedung', $gedung->kode_gedung) }}" placeholder="TI" required style="text-transform:uppercase">
            </div>
            <div class="field">
                <label class="label" for="jumlah_lantai">Jumlah lantai</label>
                <input class="input" type="number" min="1" max="30" id="jumlah_lantai" name="jumlah_lantai" value="{{ old('jumlah_lantai', $gedung->jumlah_lantai) }}" required>
            </div>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Menyimpan…">Simpan</button>
    </form>
    @if ($gedung->exists)
        <form method="POST" action="{{ route('admin.gedung.destroy', $gedung) }}" data-confirm="Hapus gedung {{ $gedung->nama_gedung }}? Gedung hanya dapat dihapus bila tidak memiliki ruangan. Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus gedung ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="bahaya" data-confirm-icon="trash">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-block" type="submit" data-loading-text="Menghapus…"><x-icon name="trash" class="ico ico-sm" /> Hapus gedung</button>
        </form>
    @endif
</div>
@endsection
