@extends('layouts.app')
@section('title', $aset->exists ? 'Ubah Aset' : 'Tambah Aset')

@section('header')
    <x-page-header :title="$aset->exists ? 'Ubah Aset' : 'Tambah Aset'" badge="F-07 Data Master Aset" :back="$aset->id_ruangan ? route('admin.ruangan.show', $aset->id_ruangan) : route('admin.fasilitas.index')" />
@endsection

@section('content')
<div class="narrow stack" style="gap:16px;width:100%;margin:0 auto">
    <form method="POST" action="{{ $aset->exists ? route('admin.aset.update', $aset) : route('admin.aset.store') }}" class="card form" data-guard>
        @csrf
        @if ($aset->exists) @method('PUT') @endif
        <div class="field">
            <label class="label" for="id_ruangan">Lokasi (gedung · ruangan)</label>
            <select class="select" id="id_ruangan" name="id_ruangan" required>
                <option value="">Pilih ruangan</option>
                @foreach ($gedung as $g)
                    <optgroup label="{{ $g->nama_gedung }}">
                        @foreach ($g->ruangan as $r)
                            <option value="{{ $r->id_ruangan }}" @selected(old('id_ruangan', $aset->id_ruangan) == $r->id_ruangan)>{{ $r->nama_ruangan }} · Lt. {{ $r->lantai }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="label" for="nama_aset">Nama aset</label>
            <input class="input" id="nama_aset" name="nama_aset" value="{{ old('nama_aset', $aset->nama_aset) }}" placeholder="Contoh: AC Split 1PK" required>
        </div>
        <div class="field">
            <span class="label">Kategori</span>
            <div class="cat-grid">
                @foreach (\App\Support\Ref::KATEGORI as $kode => $k)
                    <label class="cat-radio">
                        <input type="radio" name="kategori" value="{{ $kode }}" @checked(old('kategori', $aset->kategori) === $kode)>
                        <span class="cat-item"><x-kategori-icon :kategori="$kode" /><b>{{ $k['label'] }}</b></span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label class="label" for="kode_inventaris">Kode inventaris</label>
                <input class="input" id="kode_inventaris" name="kode_inventaris" value="{{ old('kode_inventaris', $kodeSaran) }}" required>
            </div>
            <div class="field">
                <label class="label" for="tahun_perolehan">Tahun perolehan</label>
                <input class="input" type="number" id="tahun_perolehan" name="tahun_perolehan" value="{{ old('tahun_perolehan', $aset->tahun_perolehan) }}" min="1980" max="{{ now()->year + 1 }}">
            </div>
        </div>
        <div class="field">
            <span class="label">Kondisi</span>
            <div class="radio-cards" style="grid-template-columns:repeat(3,minmax(0,1fr))">
                @foreach (\App\Support\Ref::KONDISI as $k => $v)
                    <label class="radio-card"><input type="radio" name="kondisi" value="{{ $k }}" @checked(old('kondisi', $aset->kondisi) === $k)><span class="rc">{{ $v['label'] }}</span></label>
                @endforeach
            </div>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Menyimpan…">Simpan Aset</button>
    </form>
    @if ($aset->exists)
        <form method="POST" action="{{ route('admin.aset.destroy', $aset) }}" data-confirm="Hapus aset {{ $aset->nama_aset }}? Aset yang memiliki riwayat laporan/perbaikan tidak dapat dihapus. Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus aset ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="bahaya" data-confirm-icon="trash">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-block" type="submit" data-loading-text="Menghapus…"><x-icon name="trash" class="ico ico-sm" /> Hapus aset</button>
        </form>
    @endif
</div>
@endsection
