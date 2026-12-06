@extends('layouts.app')
@section('title', $ruangan->nama_ruangan)

@section('header')
    <x-page-header :title="$ruangan->nama_ruangan" badge="F-07 Data Ruangan" :sub="$ruangan->gedung->nama_gedung . ' · Lantai ' . $ruangan->lantai . ' · ' . $ruangan->jenis_label" :back="route('admin.fasilitas.index', ['gedung' => $ruangan->id_gedung])" />
@endsection

@section('content')
<div class="cols">
    <div class="stack" style="gap:16px">
        <section class="card">
            <div class="card-title">
                <h2>Aset di Ruangan</h2>
                <a href="{{ route('admin.aset.create', ['ruangan' => $ruangan->id_ruangan]) }}" class="btn btn-soft btn-sm"><x-icon name="plus" class="ico ico-xs" /> Aset</a>
            </div>
            @if ($ruangan->aset->isEmpty())
                <x-empty icon="box" title="Belum ada aset">Daftarkan aset agar dapat dipilih pada formulir pelaporan.</x-empty>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Aset</th><th>Kategori</th><th>Tahun</th><th>Kondisi</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($ruangan->aset as $a)
                            <tr>
                                <td><a href="{{ route('riwayat.show', $a) }}"><b>{{ $a->nama_aset }}</b><br><span class="tiket">{{ $a->kode_inventaris }}</span></a></td>
                                <td>{{ \App\Support\Ref::kategori($a->kategori) }}</td>
                                <td class="num">{{ $a->tahun_perolehan ?? '–' }}</td>
                                <td><span class="state {{ $a->kondisi }}" style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700">{{ \App\Support\Ref::KONDISI[$a->kondisi]['label'] }}</span></td>
                                <td class="right nowrap">
                                    <a href="{{ route('admin.aset.edit', $a) }}" class="btn btn-ghost btn-sm" aria-label="Ubah {{ $a->nama_aset }}"><x-icon name="pencil" class="ico ico-sm" /></a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
    <div class="stack" style="gap:16px">
        <section class="card">
            <div class="card-title"><h2>Info Ruangan</h2><a href="{{ route('admin.ruangan.edit', $ruangan) }}" class="link-more"><x-icon name="pencil" class="ico ico-xs" /> Ubah</a></div>
            <div class="kv">
                <div class="kv-row"><span>Kode</span><b>{{ $ruangan->kode_ruangan }}</b></div>
                <div class="kv-row"><span>Gedung</span><b>{{ $ruangan->gedung->nama_gedung }}</b></div>
                <div class="kv-row"><span>Lantai</span><b>{{ $ruangan->lantai }}</b></div>
                <div class="kv-row"><span>Jenis</span><b>{{ $ruangan->jenis_label }}</b></div>
                <div class="kv-row"><span>Kondisi</span><b>{{ \App\Support\Ref::KONDISI[$ruangan->kondisi]['label'] }}</b></div>
            </div>
        </section>
        <section class="card">
            <div class="card-title"><h2>Laporan Aktif</h2></div>
            @forelse ($laporanAktif as $l)
                <a href="{{ route('admin.antrian.show', $l) }}" class="dup-item" style="border-color:var(--line);margin-bottom:8px">
                    <span class="tiket-pill">#{{ $l->nomor_tiket }}</span>
                    <div class="meta"><b class="truncate" style="display:block">{{ $l->judul }}</b></div>
                    <x-status-badge :status="$l->status" />
                </a>
            @empty
                <p class="muted small">Tidak ada laporan aktif di ruangan ini.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
