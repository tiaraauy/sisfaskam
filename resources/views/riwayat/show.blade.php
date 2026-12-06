@extends('layouts.app')
@section('title', 'Riwayat ' . $aset->nama_aset)

@section('header')
    <x-page-header title="Riwayat Perbaikan" badge="F-06 Riwayat Perbaikan" :back="route('riwayat.index')" />
@endsection

@section('content')
<div data-live hidden></div>
<div class="cols">
    <div class="stack" style="gap:16px">
        <section class="card card-sm row" style="gap:14px">
            <x-kategori-icon :kategori="$aset->kategori" size="56" style="border-radius:16px" />
            <div class="grow">
                <h2 style="font-size:17px;font-weight:800">{{ $aset->nama_aset }} — {{ $aset->ruangan->nama_ruangan }}</h2>
                <p class="muted small">{{ $aset->kode_inventaris }} · {{ $riwayat->count() }} perbaikan tercatat</p>
            </div>
            <span class="state {{ $aset->kondisi }}" style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700">{{ \App\Support\Ref::KONDISI[$aset->kondisi]['label'] }}</span>
        </section>

        <section class="card">
            @if ($riwayat->isEmpty())
                <x-empty icon="history" title="Belum ada riwayat">Aset ini belum pernah diperbaiki melalui sistem.</x-empty>
            @else
                <div class="timeline">
                    @foreach ($riwayat as $r)
                        <div class="tl-item">
                            <span class="tl-dot"></span>
                            <div class="grow">
                                <b>{{ $r->tindakan }}</b>
                                <small>{{ $r->waktu_selesai?->translatedFormat('d M Y') }} · {{ $r->teknisi?->nama ?? 'Vendor' }}
                                    @if ($r->laporan) · <a class="text-maroon" href="{{ auth()->user()->isAdmin() ? route('admin.antrian.show', $r->laporan) : route('laporan.show', $r->laporan) }}">#{{ $r->laporan->nomor_tiket }}</a>@endif
                                    @if ($r->laporan?->sumber === 'preventif') · <span class="badge b-violet" style="padding:1px 8px">Preventif</span>@endif
                                </small>
                                @if ($r->laporan && $r->laporan->sumber === 'pelaporan')
                                    <div class="note">
                                        Laporan: {{ $r->laporan->judul }}
                                        @if ($r->waktu_mulai && $r->waktu_selesai) · durasi {{ \App\Services\StatistikService::formatDurasi($r->waktu_mulai->diffInMinutes($r->waktu_selesai) / 60) }}@endif
                                        @if ($r->laporan->penilaian) · <x-stars :nilai="$r->laporan->penilaian->nilai" />@endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card">
            <p class="{{ $rekomendasi['level'] === 'tinggi' ? 'text-red bold' : 'muted' }}" style="line-height:1.6">
                @if ($rekomendasi['level'] !== 'rendah')<x-icon name="alert" class="ico ico-sm" style="vertical-align:-3px" /> @endif{{ $rekomendasi['teks'] }}
            </p>
        </section>
    </div>

    <div class="stack" style="gap:16px">
        <section class="card">
            <div class="card-title"><h2>Ringkasan Aset</h2></div>
            <div class="kv">
                <div class="kv-row"><span>Lokasi</span><b>{{ $aset->ruangan->gedung->nama_gedung }}, Lt. {{ $aset->ruangan->lantai }}</b></div>
                <div class="kv-row"><span>Kategori</span><b>{{ \App\Support\Ref::kategori($aset->kategori) }}</b></div>
                <div class="kv-row"><span>Tahun perolehan</span><b>{{ $aset->tahun_perolehan ?? '–' }}@if($umur !== null) ({{ $umur }} th)@endif</b></div>
                <div class="kv-row"><span>Total perbaikan</span><b>{{ $riwayat->count() }}</b></div>
                <div class="kv-row"><span>Rata-rata kepuasan</span><b>{{ $nilai->isNotEmpty() ? number_format($nilai->avg(), 1, ',', '') . ' / 5' : '–' }}</b></div>
            </div>
            @if (auth()->user()->isAdmin())
                <div class="grid-2 mt-3">
                    <a href="{{ route('admin.aset.edit', $aset) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="ico ico-xs" /> Ubah aset</a>
                    <a href="{{ route('jadwal.create', ['aset' => $aset->id_aset]) }}" class="btn btn-soft btn-sm"><x-icon name="calendar" class="ico ico-xs" /> Jadwalkan</a>
                </div>
            @endif
        </section>
        <section class="card">
            <div class="card-title"><h2>Laporan Aktif</h2></div>
            @forelse ($laporanAktif as $l)
                <a href="{{ auth()->user()->isAdmin() ? route('admin.antrian.show', $l) : route('laporan.show', $l) }}" class="dup-item" style="border-color:var(--line);margin-bottom:8px">
                    <span class="tiket-pill">#{{ $l->nomor_tiket }}</span>
                    <div class="meta"><b class="truncate" style="display:block">{{ $l->judul }}</b></div>
                    <x-status-badge :status="$l->status" />
                </a>
            @empty
                <p class="muted small">Tidak ada laporan aktif untuk aset ini.</p>
            @endforelse
        </section>
        @if ($jadwal->isNotEmpty())
            <section class="card">
                <div class="card-title"><h2>Jadwal Preventif</h2></div>
                @foreach ($jadwal as $j)
                    <div class="row" style="padding:6px 0"><x-icon name="calendar" class="ico ico-sm text-maroon" /><div class="grow small"><b>{{ $j->judul }}</b><br><span class="muted">{{ $j->label_periode }} · berikutnya {{ $j->tanggal_berikutnya->translatedFormat('d M Y') }} · {{ $j->teknisi?->nama }}</span></div></div>
                @endforeach
            </section>
        @endif
    </div>
</div>
@endsection
