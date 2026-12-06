@extends('layouts.app')
@section('title', $ruangan->exists ? 'Ubah Ruangan' : 'Tambah Ruangan')

@section('header')
    <x-page-header :title="$ruangan->exists ? 'Ubah Ruangan' : 'Tambah Ruangan'" badge="F-07 Data Master Ruangan" :back="$ruangan->exists ? route('admin.ruangan.show', $ruangan) : route('admin.fasilitas.index', ['gedung' => $ruangan->id_gedung])" />
@endsection

@section('content')
<div class="narrow stack" style="gap:16px;width:100%;margin:0 auto">
    <form method="POST" action="{{ $ruangan->exists ? route('admin.ruangan.update', $ruangan) : route('admin.ruangan.store') }}" class="card form" data-guard>
        @csrf
        @if ($ruangan->exists) @method('PUT') @endif
        <div class="field">
            <label class="label" for="id_gedung">Gedung</label>
            <select class="select" id="id_gedung" name="id_gedung" required>
                <option value="">Pilih gedung</option>
                @foreach ($gedung as $g)
                    <option value="{{ $g->id_gedung }}" @selected(old('id_gedung', $ruangan->id_gedung) == $g->id_gedung)>{{ $g->nama_gedung }} ({{ $g->jumlah_lantai }} lantai)</option>
                @endforeach
            </select>
        </div>
        <div class="grid-2">
            <div class="field">
                <label class="label" for="nama_ruangan">Nama ruangan</label>
                <input class="input" id="nama_ruangan" name="nama_ruangan" value="{{ old('nama_ruangan', $ruangan->nama_ruangan) }}" placeholder="Ruang 304" required>
            </div>
            <div class="field">
                <label class="label" for="kode_ruangan">Kode ruangan</label>
                <input class="input" id="kode_ruangan" name="kode_ruangan" value="{{ old('kode_ruangan', $ruangan->kode_ruangan) }}" placeholder="RG-TI-304" required>
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label class="label" for="lantai">Lantai</label>
                <input class="input" type="number" min="1" id="lantai" name="lantai" value="{{ old('lantai', $ruangan->lantai) }}" required>
            </div>
            <div class="field">
                <label class="label" for="jenis_ruangan">Jenis ruangan</label>
                <select class="select" id="jenis_ruangan" name="jenis_ruangan">
                    @foreach (\App\Support\Ref::JENIS_RUANGAN as $k => $v)
                        <option value="{{ $k }}" @selected(old('jenis_ruangan', $ruangan->jenis_ruangan) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Menyimpan…">Simpan</button>
    </form>
    @if ($ruangan->exists)
        <form method="POST" action="{{ route('admin.ruangan.destroy', $ruangan) }}" data-confirm="Hapus {{ $ruangan->nama_ruangan }}? Ruangan yang memiliki aset atau riwayat laporan tidak dapat dihapus. Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus ruangan ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="bahaya" data-confirm-icon="trash">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-block" type="submit" data-loading-text="Menghapus…"><x-icon name="trash" class="ico ico-sm" /> Hapus ruangan</button>
        </form>
    @endif
</div>
@endsection
