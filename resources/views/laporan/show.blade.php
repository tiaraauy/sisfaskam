@extends('layouts.app')
@section('title', '#' . $laporan->nomor_tiket)

@section('header')
    <x-page-header :title="$laporan->judul" :badge="'#' . $laporan->nomor_tiket . ' · ' . $laporan->label_status" :back="route(auth()->user()->isPelapor() ? 'laporan.index' : 'beranda')" />
@endsection

@section('content')
<div data-live hidden></div>
@php
    $u = auth()->user();
    $p = $laporan->penugasanAktif;
@endphp
<div class="cols" data-poll-status="{{ route('laporan.status', $laporan) }}" data-status="{{ $laporan->status }}">
    <div class="stack" style="gap:16px">
        @if ($laporan->status === 'selesai' && $laporan->id_pengguna == $u->id_pengguna && $laporan->sumber === 'pelaporan')
            <div class="alert alert-warn">
                <x-icon name="star" />
                <div class="grow">Perbaikan telah selesai. Bagaimana hasilnya?</div>
                <a href="{{ route('penilaian.create', $laporan) }}" class="btn btn-primary btn-sm">Beri Penilaian</a>
            </div>
        @endif
        @if ($u->isAdmin())
            <a href="{{ route('admin.antrian.show', $laporan) }}" class="alert alert-info"><x-icon name="settings" /><div class="grow">Kelola laporan ini di halaman verifikasi &amp; penugasan.</div><x-icon name="chevron-right" class="ico ico-sm" /></a>
        @elseif ($u->isTeknisi() && $p?->id_teknisi == $u->id_pengguna)
            <a href="{{ route('tugas.show', $laporan) }}" class="alert alert-info"><x-icon name="wrench" /><div class="grow">Perbarui progres pengerjaan tugas ini.</div><x-icon name="chevron-right" class="ico ico-sm" /></a>
        @endif

        <section class="card">
            <div class="row" style="align-items:flex-start;gap:14px">
                <x-kategori-icon :kategori="$laporan->jenis_kerusakan" />
                <div class="grow">
                    <div class="item-top"><span class="tiket">#{{ $laporan->nomor_tiket }}</span><x-status-badge :status="$laporan->status" /><x-prioritas-badge :prioritas="$laporan->prioritas" />
                        @if ($laporan->sumber === 'preventif')<span class="badge b-violet">Preventif</span>@endif
                        @if ($laporan->isTerlambat())<span class="badge b-red">Melewati target</span>@endif
                    </div>
                    <h2 style="font-size:19px;font-weight:800;margin-top:8px">{{ $laporan->judul }}</h2>
                    <div class="loc"><x-icon name="map-pin" class="ico ico-sm" /> {{ $laporan->ruangan->nama_ruangan }} · {{ $laporan->lokasi }}</div>
                </div>
            </div>
            <hr class="divider">
            <div class="kv">
                <div class="kv-row"><span>Kategori</span><b>{{ $laporan->label_kategori }}</b></div>
                <div class="kv-row"><span>Aset</span><b>{{ $laporan->aset ? $laporan->aset->nama_aset . ' (' . $laporan->aset->kode_inventaris . ')' : 'Tidak terkait aset tertentu' }}</b></div>
                <div class="kv-row"><span>Dilaporkan</span><b>{{ $laporan->waktu_lapor->translatedFormat('d M Y, H:i') }}</b></div>
                <div class="kv-row"><span>Pelapor</span><b>{{ $laporan->pelapor->nama }}</b></div>
                @if ($laporan->laporanInduk)
                    <div class="kv-row"><span>Duplikat dari</span><b><a class="text-maroon" href="{{ route('laporan.show', $laporan->laporanInduk) }}">#{{ $laporan->laporanInduk->nomor_tiket }}</a></b></div>
                @endif
            </div>
            <hr class="divider">
            <p class="label-caps" style="margin-bottom:6px">Deskripsi</p>
            <p style="white-space:pre-line">{{ $laporan->deskripsi }}</p>

            @if ($laporan->fotoKerusakan()->isNotEmpty())
                <p class="label-caps" style="margin:18px 0 8px">Foto kerusakan</p>
                <div class="gallery">
                    @foreach ($laporan->fotoKerusakan() as $f)
                        <a href="{{ $f->url }}" target="_blank" rel="noopener"><img src="{{ $f->url }}" alt="Foto kerusakan" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
            @if ($laporan->fotoPenyelesaian()->isNotEmpty())
                <p class="label-caps" style="margin:18px 0 8px">Bukti penyelesaian</p>
                <div class="gallery">
                    @foreach ($laporan->fotoPenyelesaian() as $f)
                        <a href="{{ $f->url }}" target="_blank" rel="noopener"><img src="{{ $f->url }}" alt="Foto bukti penyelesaian" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-title"><h2>Penanganan</h2></div>
            @if ($p)
                <div class="tech-row" style="margin-top:0">
                    <span class="avatar">{{ $p->teknisi->inisial }}</span>
                    <div class="meta"><b>{{ $p->teknisi->nama }}</b><small>{{ $p->teknisi->spesialisasi }}</small></div>
                </div>
                <div class="kv mt-2">
                    <div class="kv-row"><span>Waktu penugasan</span><b>{{ $p->waktu_tugas?->translatedFormat('d M Y, H:i') }}</b></div>
                    <div class="kv-row"><span>Target penyelesaian</span><b class="{{ $laporan->isTerlambat() ? 'text-red' : '' }}">{{ $p->target_selesai?->translatedFormat('d M Y, H:i') ?? '–' }}</b></div>
                </div>
            @else
                <p class="muted small">{{ in_array($laporan->status, ['ditolak', 'duplikat']) ? 'Laporan ditutup tanpa penugasan teknisi.' : 'Belum ada teknisi yang ditugaskan. Admin sedang memverifikasi laporan ini.' }}</p>
            @endif
            @if ($notifTerakhir)
                <hr class="divider">
                <p class="label-caps" style="margin-bottom:8px">Notifikasi terakhir</p>
                <div class="row" style="align-items:flex-start">
                    <span class="k-icon k-maroon" style="width:38px;height:38px;border-radius:12px"><x-icon name="bell" class="ico ico-sm" /></span>
                    <div><b class="small">{{ $notifTerakhir->judul }}</b><p class="small muted">{{ $notifTerakhir->isi_pesan }} · {{ $notifTerakhir->waktu_relatif }}</p></div>
                </div>
            @endif
        </section>

        @if ($laporan->penilaian)
            <section class="card">
                <div class="card-title"><h2>Penilaian Pelapor</h2></div>
                <div class="row"><x-stars :nilai="$laporan->penilaian->nilai" /><b>{{ $laporan->penilaian->nilai }}/5</b></div>
                @if ($laporan->penilaian->tag)
                    <div class="row wrap mt-1">@foreach ($laporan->penilaian->tag as $t)<span class="badge b-maroon">{{ $t }}</span>@endforeach</div>
                @endif
                @if ($laporan->penilaian->ulasan)<p class="mt-2">“{{ $laporan->penilaian->ulasan }}”</p>@endif
            </section>
        @endif
    </div>

    <section class="card sticky-side">
        <div class="card-title"><h2>Penelusuran Status</h2></div>
        @include('partials.stepper', ['laporan' => $laporan])
    </section>
</div>
@endsection
