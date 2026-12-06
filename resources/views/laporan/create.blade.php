@extends('layouts.app')
@section('title', 'Lapor Kerusakan')

@section('header')
    <x-page-header title="Lapor Kerusakan" badge="F-01 Pelaporan Kerusakan" :back="url()->previous() !== url()->current() ? url()->previous() : route('beranda')" />
@endsection

@section('content')
@php
    $kat = old('jenis_kerusakan', $kategori);
    $saran = collect(\App\Support\Ref::KATEGORI)->map(fn ($k) => \App\Support\Ref::prioritas($k['prioritas']));
@endphp
<form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="narrow" style="width:100%;margin:0 auto"
      data-cascade data-url-ruangan="{{ route('lokasi.ruangan') }}" data-url-aset="{{ route('lokasi.aset') }}"
      data-old-ruangan="{{ old('id_ruangan') }}" data-old-aset="{{ old('id_aset') }}"
      data-guard @if ($errors->any()) data-kotor="1" @endif>
    @csrf
    <div class="stack" style="gap:16px">
        <section class="card">
            <div class="card-title"><div><h2>Kategori</h2><p class="sub">Jenis fasilitas yang mengalami kerusakan</p></div></div>
            <div class="cat-grid" role="radiogroup" aria-label="Kategori kerusakan">
                @foreach (\App\Support\Ref::KATEGORI as $kode => $k)
                    <label class="cat-radio">
                        <input type="radio" name="jenis_kerusakan" value="{{ $kode }}" @checked($kat === $kode) required>
                        <span class="cat-item">
                            <x-kategori-icon :kategori="$kode" />
                            <b>{{ $k['label'] }}</b>
                            <small>{{ $k['sub'] }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('jenis_kerusakan')<p class="err mt-1">{{ $message }}</p>@enderror
            <p class="hint mt-2">Prioritas awal yang disarankan sistem: <b class="text-maroon" data-prioritas-saran data-map='@json($saran)'>—</b> <span class="muted">(dapat disesuaikan admin saat verifikasi)</span></p>
        </section>

        <section class="card">
            <div class="card-title"><div><h2>Tempat</h2><p class="sub">Pilih lokasi dari data master fasilitas kampus</p></div></div>
            <div class="form">
                <div class="field">
                    <label class="label" for="id_gedung">Gedung</label>
                    <select class="select @error('id_gedung') is-invalid @enderror" name="id_gedung" id="id_gedung">
                        <option value="">Pilih gedung</option>
                        @foreach ($gedung as $g)
                            <option value="{{ $g->id_gedung }}" @selected(old('id_gedung') == $g->id_gedung)>{{ $g->nama_gedung }}</option>
                        @endforeach
                    </select>
                    @error('id_gedung')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label class="label" for="id_ruangan">Ruangan</label>
                        <select class="select @error('id_ruangan') is-invalid @enderror" name="id_ruangan" id="id_ruangan" disabled>
                            <option value="">Pilih gedung dahulu</option>
                        </select>
                        @error('id_ruangan')<span class="err">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="id_aset">Aset <span class="opt">opsional</span></label>
                        <select class="select" name="id_aset" id="id_aset" disabled>
                            <option value="">Pilih ruangan dahulu</option>
                        </select>
                    </div>
                </div>
                <p class="hint">Aset boleh dikosongkan bila kerusakan tidak melekat pada aset tertentu, misalnya kebocoran plafon.</p>
            </div>
        </section>

        <section class="card">
            <div class="card-title"><div><h2>Detail Kerusakan</h2><p class="sub">Jelaskan singkat agar teknisi menyiapkan peralatan yang tepat</p></div></div>
            <div class="form">
                <div class="field">
                    <label class="label" for="judul">Judul singkat</label>
                    <input class="input @error('judul') is-invalid @enderror" id="judul" name="judul" maxlength="120" value="{{ old('judul') }}" placeholder="Contoh: AC mati & menetes" required>
                    @error('judul')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="deskripsi">Deskripsi <span class="opt" id="cnt-desk"></span></label>
                    <textarea class="textarea @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" maxlength="2000" data-maxlength-counter="cnt-desk" placeholder="Apa yang terjadi? Sejak kapan? Apakah mengganggu perkuliahan?" required>{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field" data-photo-input data-max="3">
                    <label class="label">Foto kerusakan <span class="opt"><span data-photo-count>0/3</span> · wajib minimal 1</span></label>
                    <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple hidden>
                    <div class="thumbs"></div>
                    <div class="upload-zone" role="button" tabindex="0">
                        <x-icon name="camera" class="ico ico-lg" />
                        <b>Ambil / pilih foto</b>
                        <small>JPG, PNG, WEBP · maksimal 3 foto · dikompresi otomatis</small>
                    </div>
                    <span data-photo-msg></span>
                    @error('foto')<span class="err">{{ $message }}</span>@enderror
                    @error('foto.*')<span class="err">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>

        <div class="cta-float">
            <button type="submit" class="btn btn-primary btn-block btn-lg" data-loading-text="Mengirim laporan…"><x-icon name="send" class="ico ico-sm" /> Kirim Laporan</button>
        </div>
    </div>
</form>
@endsection
