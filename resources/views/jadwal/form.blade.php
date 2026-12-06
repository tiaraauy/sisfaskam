@extends('layouts.app')
@section('title', $jadwal->exists ? 'Ubah Jadwal' : 'Tambah Jadwal')

@section('header')
    <x-page-header :title="$jadwal->exists ? 'Ubah Jadwal' : 'Tambah Jadwal'" badge="F-08 Penjadwalan Preventif" :back="route('jadwal.index')" />
@endsection

@section('content')
<div class="narrow stack" style="gap:16px;width:100%;margin:0 auto">
    <form method="POST" action="{{ $jadwal->exists ? route('jadwal.update', $jadwal) : route('jadwal.store') }}" class="card form" data-guard>
        @csrf
        @if ($jadwal->exists) @method('PUT') @endif
        <div class="field">
            <label class="label" for="judul">Nama kegiatan</label>
            <input class="input" id="judul" name="judul" value="{{ old('judul', $jadwal->judul) }}" placeholder="Contoh: Servis AC — Lantai 3 TI" required>
        </div>
        <div class="field">
            <label class="label" for="id_aset">Aset</label>
            <select class="select" id="id_aset" name="id_aset" required>
                <option value="">Pilih aset</option>
                @foreach ($gedung as $g)
                    @foreach ($g->ruangan as $r)
                        @if ($r->aset->isNotEmpty())
                            <optgroup label="{{ $g->kode_gedung }} · {{ $r->nama_ruangan }}">
                                @foreach ($r->aset as $a)
                                    <option value="{{ $a->id_aset }}" @selected(old('id_aset', $jadwal->id_aset) == $a->id_aset)>{{ $a->nama_aset }} ({{ $a->kode_inventaris }})</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="label" for="id_teknisi">Teknisi pelaksana</label>
            <select class="select" id="id_teknisi" name="id_teknisi" required>
                <option value="">Pilih teknisi</option>
                @foreach ($teknisi as $t)
                    <option value="{{ $t->id_pengguna }}" @selected(old('id_teknisi', $jadwal->id_teknisi) == $t->id_pengguna)>{{ $t->nama }} — {{ $t->spesialisasi }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <span class="label">Periode</span>
            <div class="row wrap" style="gap:8px">
                @foreach (\App\Support\Ref::PERIODE as $k => $p)
                    <label class="tag-choice"><input type="radio" name="periode" value="{{ $k }}" @checked(old('periode', $jadwal->periode) === $k)><span>{{ ucfirst($k) }}</span></label>
                @endforeach
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label class="label" for="tanggal_berikutnya">Tanggal pelaksanaan {{ $jadwal->exists ? 'berikutnya' : 'pertama' }}</label>
                <input class="input" type="date" id="tanggal_berikutnya" name="tanggal_berikutnya" value="{{ old('tanggal_berikutnya', optional($jadwal->tanggal_berikutnya)->toDateString()) }}" required>
            </div>
            <div class="field">
                <label class="label" for="jam">Jam</label>
                <input class="input" type="time" id="jam" name="jam" value="{{ old('jam', $jadwal->jam_singkat ?: '08:00') }}" required>
            </div>
        </div>
        <div class="field">
            <label class="label" for="keterangan">Keterangan <span class="opt">opsional</span></label>
            <textarea class="textarea" id="keterangan" name="keterangan" style="min-height:80px" placeholder="Langkah pemeriksaan, peralatan yang perlu dibawa, dsb.">{{ old('keterangan', $jadwal->keterangan) }}</textarea>
        </div>
        <div class="alert alert-info"><x-icon name="info" /><div>Pada tanggal pelaksanaan, sistem otomatis membuat tugas pemeliharaan untuk teknisi dan memajukan jadwal ke periode berikutnya.</div></div>
        <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Menyimpan…">Simpan Jadwal</button>
    </form>
    @if ($jadwal->exists)
        <form method="POST" action="{{ route('jadwal.destroy', $jadwal) }}" data-confirm="Hentikan jadwal &quot;{{ $jadwal->judul }}&quot;? Riwayat pelaksanaan sebelumnya tetap tersimpan." data-confirm-title="Hentikan jadwal ini?" data-confirm-ok="Ya, hentikan" data-confirm-tone="bahaya" data-confirm-icon="x-circle">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-block" type="submit" data-loading-text="Menghentikan…"><x-icon name="trash" class="ico ico-sm" /> Hentikan jadwal</button>
        </form>
    @endif
</div>
@endsection
