@extends('layouts.app')
@section('title', 'Jadwal Pemeliharaan')

@section('header')
    <x-page-header title="Jadwal Pemeliharaan" badge="F-08 Penjadwalan Preventif" />
@endsection

@section('content')
<div data-live hidden></div>
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="cols">
    <div class="stack" style="gap:16px">
        <div class="week-nav">
            <a href="{{ route('jadwal.index', ['tanggal' => $mingguLalu]) }}" class="btn btn-ghost btn-sm" aria-label="Minggu sebelumnya"><x-icon name="chevron-left" class="ico ico-sm" /></a>
            <span>{{ $hari->first()->translatedFormat('d M') }} – {{ $hari->last()->translatedFormat('d M Y') }}</span>
            <a href="{{ route('jadwal.index', ['tanggal' => $mingguDepan]) }}" class="btn btn-ghost btn-sm" aria-label="Minggu berikutnya"><x-icon name="chevron-right" class="ico ico-sm" /></a>
        </div>
        <div class="week">
            @foreach ($hari as $h)
                <a href="{{ route('jadwal.index', ['tanggal' => $h->toDateString()]) }}"
                   class="day {{ $h->isSameDay($tanggal) ? 'active' : '' }} {{ $h->isToday() ? 'today' : '' }}">
                    <small>{{ $h->translatedFormat('D') }}</small>
                    <b>{{ $h->day }}</b>
                    @if (($adaKegiatan[$h->toDateString()] ?? 0) > 0)<span class="has"></span>@endif
                </a>
            @endforeach
        </div>

        <p class="section-label">{{ $tanggal->translatedFormat('l, j F') }} @if($tanggal->isToday())<span class="badge b-maroon" style="vertical-align:2px">Hari ini</span>@endif</p>

        @forelse ($kegiatan as $k)
            @php $tag = $k['url'] ? 'a' : 'div'; @endphp
            <{{ $tag }} @if($k['url']) href="{{ $k['url'] }}" @endif class="item">
                <span class="time-chip {{ $k['selesai'] ? 'done' : '' }}">{{ $k['selesai'] ? 'Selesai' : $k['jam'] }}</span>
                <div class="meta">
                    <h3>{{ $k['judul'] }}</h3>
                    <p class="clip">
                        @if ($k['selesai'])
                            {{ $k['tgl_selesai']?->translatedFormat('j M') }} · {{ $k['teknisi'] }}
                        @else
                            {{ $k['sub'] }}
                        @endif
                    </p>
                </div>
                @if (! $k['selesai'] && $k['status'] !== 'terjadwal')
                    <x-status-badge :status="$k['status']" />
                @elseif ($k['status'] === 'terjadwal')
                    <span class="badge b-slate">Terjadwal</span>
                @endif
            </{{ $tag }}>
        @empty
            <div class="card"><x-empty icon="calendar" title="Tidak ada jadwal">Tidak ada pemeliharaan preventif pada tanggal ini.</x-empty></div>
        @endforelse

        @if ($isAdmin)
            <div class="cta-float">
                <a href="{{ route('jadwal.create', ['tanggal' => $tanggal->toDateString()]) }}" class="btn btn-primary btn-block btn-lg"><x-icon name="plus" /> Tambah Jadwal</a>
            </div>
        @endif
    </div>

    @if ($isAdmin)
        <section class="card">
            <div class="card-title"><div><h2>Jadwal Aktif</h2><p class="sub">Tugas dibangkitkan otomatis pada tanggal pelaksanaan</p></div></div>
            @forelse ($semuaJadwal as $j)
                <a href="{{ route('jadwal.edit', $j) }}" class="row" style="padding:12px 0;border-bottom:1px solid var(--line);align-items:flex-start">
                    <x-kategori-icon :kategori="$j->aset->kategori" size="40" />
                    <div class="grow">
                        <b class="small" style="display:block">{{ $j->judul }}</b>
                        <span class="xs muted">{{ $j->label_periode }} · {{ $j->teknisi?->nama ?? '—' }} · {{ $j->aset->ruangan->gedung->kode_gedung }} {{ $j->aset->ruangan->nama_ruangan }}</span>
                    </div>
                    <span class="badge b-maroon nowrap">{{ $j->tanggal_berikutnya->translatedFormat('d M') }}</span>
                </a>
            @empty
                <p class="muted small">Belum ada jadwal preventif.</p>
            @endforelse
        </section>
    @endif
</div>
@endsection
