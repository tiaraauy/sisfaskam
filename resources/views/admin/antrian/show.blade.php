@extends('layouts.app')
@section('title', '#' . $laporan->nomor_tiket . ' · Verifikasi')

@section('header')
    <x-page-header title="Verifikasi & Penugasan" :badge="'#' . $laporan->nomor_tiket . ' · ' . $laporan->label_status" :back="route('admin.antrian.index')" />
@endsection

@section('content')
<div data-live hidden></div>
@php
    $p = $laporan->penugasanAktif;
    $bisaVerifikasi = in_array($laporan->status, ['baru', 'terverifikasi'], true);
    $bisaAlihkan = in_array($laporan->status, ['ditugaskan', 'tertunda'], true);
@endphp
<div class="cols">
    <div class="stack" style="gap:16px">
        @if ($duplikat->isNotEmpty())
            <section class="dup-warn" role="alert">
                <h3><x-icon name="alert" class="ico ico-sm" /> Terindikasi duplikat dengan {{ $duplikat->count() }} laporan aktif</h3>
                <p class="small" style="color:#854d0e">Laporan aktif lain pada {{ $laporan->aset ? 'aset yang sama' : 'ruangan yang sama' }} dengan kategori serupa. Peringatan ini tidak menolak laporan secara otomatis — keputusan tetap pada admin.</p>
                @foreach ($duplikat as $d)
                    <a href="{{ route('admin.antrian.show', $d) }}" class="dup-item">
                        <span class="tiket-pill">#{{ $d->nomor_tiket }}</span>
                        <div class="meta"><b class="truncate" style="display:block">{{ $d->judul }}</b><small class="muted">{{ $d->waktu_lapor->translatedFormat('d M H:i') }}@if($d->penugasanAktif) · {{ $d->penugasanAktif->teknisi->nama }}@endif</small></div>
                        <x-status-badge :status="$d->status" />
                    </a>
                @endforeach
            </section>
        @endif

        <section class="card">
            <div class="ticket-card" style="background:transparent;border:0;padding:0">
                <div class="top">
                    <span class="tiket-pill">#{{ $laporan->nomor_tiket }}</span>
                    <span>{{ $laporan->ruangan->gedung->nama_gedung }}, Lt. {{ $laporan->ruangan->lantai }}</span>
                    <span style="margin-left:auto" class="row" >
                        <x-status-badge :status="$laporan->status" />
                        <x-prioritas-badge :prioritas="$laporan->prioritas" />
                    </span>
                </div>
                <h3 style="font-size:20px">{{ $laporan->judul }}</h3>
                <p style="white-space:pre-line">{{ $laporan->deskripsi }}</p>
            </div>
            <hr class="divider">
            <div class="kv">
                <div class="kv-row"><span>Kategori</span><b>{{ $laporan->label_kategori }}</b></div>
                <div class="kv-row"><span>Ruangan</span><b>{{ $laporan->ruangan->nama_ruangan }} ({{ $laporan->ruangan->kode_ruangan }})</b></div>
                <div class="kv-row"><span>Aset</span><b>@if($laporan->aset)<a class="text-maroon" href="{{ route('riwayat.show', $laporan->aset) }}">{{ $laporan->aset->nama_aset }} · {{ $laporan->aset->kode_inventaris }}</a>@else – @endif</b></div>
                <div class="kv-row"><span>Pelapor</span><b>{{ $laporan->pelapor->nama }} · {{ $laporan->pelapor->label_peran }}</b></div>
                <div class="kv-row"><span>Waktu lapor</span><b>{{ $laporan->waktu_lapor->translatedFormat('d M Y, H:i') }} ({{ $laporan->waktu_lapor->diffForHumans() }})</b></div>
                @if ($p)
                    <div class="kv-row"><span>Teknisi</span><b>{{ $p->teknisi->nama }}</b></div>
                    <div class="kv-row"><span>Target selesai</span><b class="{{ $laporan->isTerlambat() ? 'text-red' : '' }}">{{ $p->target_selesai?->translatedFormat('d M Y, H:i') }}</b></div>
                    @if ($p->catatan)<div class="kv-row"><span>Catatan khusus</span><b>{{ $p->catatan }}</b></div>@endif
                @endif
            </div>
            @if ($laporan->foto->isNotEmpty())
                <p class="label-caps" style="margin:18px 0 8px">Foto bukti</p>
                <div class="gallery">
                    @foreach ($laporan->foto as $f)
                        <a href="{{ $f->url }}" target="_blank" rel="noopener" title="{{ $f->jenis_foto === 'penyelesaian' ? 'Bukti penyelesaian' : 'Foto kerusakan' }}"><img src="{{ $f->url }}" alt="Foto {{ $f->jenis_foto }}" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($bisaVerifikasi || $bisaAlihkan)
            <section class="card">
                <div class="card-title"><h2>Tindakan Admin</h2></div>
                <div class="stack">
                    @if ($bisaVerifikasi)
                        <button type="button" class="btn btn-primary btn-block btn-lg" data-modal-open="modal-tugaskan"><x-icon name="check" class="ico ico-sm" /> Verifikasi &amp; Tugaskan Teknisi</button>
                        <div class="grid-2">
                            @if ($laporan->status === 'baru')
                                <form method="POST" action="{{ route('admin.antrian.verifikasi', $laporan) }}"
                                      data-confirm-title="Verifikasi tanpa menugaskan?" data-confirm="#{{ $laporan->nomor_tiket }} akan berstatus Terverifikasi dan pelapor menerima notifikasi. Teknisi dapat ditugaskan kemudian dari antrean."
                                      data-confirm-ok="Ya, verifikasi" data-confirm-icon="check-circle">@csrf
                                    <input type="hidden" name="aksi" value="terverifikasi">
                                    <button class="btn btn-soft btn-block" type="submit" data-loading-text="Memverifikasi…"><x-icon name="badge-check" class="ico ico-sm" /> Verifikasi saja</button>
                                </form>
                            @endif
                            <button type="button" class="btn btn-outline btn-block" data-modal-open="modal-duplikat"><x-icon name="copy" class="ico ico-sm" /> Tandai duplikat</button>
                            <button type="button" class="btn btn-danger btn-block" data-modal-open="modal-tolak"><x-icon name="x-circle" class="ico ico-sm" /> Tolak laporan</button>
                        </div>
                    @endif
                    @if ($bisaAlihkan)
                        <button type="button" class="btn btn-outline btn-block" data-modal-open="modal-tugaskan"><x-icon name="repeat" class="ico ico-sm" /> Alihkan ke teknisi lain</button>
                    @endif
                </div>
            </section>
        @endif

        @if ($laporan->penilaian)
            <section class="card">
                <div class="card-title"><h2>Penilaian Pelapor</h2></div>
                <div class="row"><x-stars :nilai="$laporan->penilaian->nilai" /> <b>{{ $laporan->penilaian->nilai }}/5</b></div>
                @if ($laporan->penilaian->ulasan)<p class="mt-1">“{{ $laporan->penilaian->ulasan }}”</p>@endif
            </section>
        @endif
    </div>

    <section class="card sticky-side">
        <div class="card-title"><h2>Jejak Audit Status</h2></div>
        @include('partials.stepper', ['laporan' => $laporan])
    </section>
</div>
@endsection

@push('modals')
@if ($bisaVerifikasi || $bisaAlihkan)
@php
    $jam = collect(\App\Support\Ref::PRIORITAS)->map(fn ($x) => $x['jam']);
    $lbl = collect(\App\Support\Ref::PRIORITAS)->map(fn ($x) => $x['target']);
    $prio = old('prioritas', $laporan->prioritas);
@endphp
{{-- Modal Konfirmasi Penugasan (referensi UI F-02) --}}
<div class="modal" id="modal-tugaskan" role="dialog" aria-modal="true" aria-labelledby="judul-tugaskan" @if(request('tugaskan') || $errors->has('id_teknisi') || $errors->has('target_selesai')) data-open-on-load @endif>
    <div class="modal-backdrop" data-modal-close></div>
    <form class="modal-sheet" method="POST" action="{{ route($bisaAlihkan ? 'admin.antrian.alihkan' : 'admin.antrian.tugaskan', $laporan) }}"
          data-assign-form data-jam='@json($jam)' data-label='@json($lbl)'>
        @csrf
        <div class="modal-head">
            <div><h2 id="judul-tugaskan">{{ $bisaAlihkan ? 'Alihkan Penugasan' : 'Konfirmasi Penugasan' }}</h2><p>Verifikasi dan delegasikan tiket ke teknisi</p></div>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><x-icon name="x" class="ico ico-sm" /></button>
        </div>

        <div class="ticket-card">
            <div class="top"><span class="tiket-pill">#{{ $laporan->nomor_tiket }}</span> {{ $laporan->ruangan->gedung->nama_gedung }}, Lt. {{ $laporan->ruangan->lantai }}
                <span style="margin-left:auto"><x-prioritas-badge :prioritas="$laporan->prioritas" /></span></div>
            <h3>{{ $laporan->judul }}</h3>
            <p>{{ \Illuminate\Support\Str::limit($laporan->deskripsi, 120) }}</p>
        </div>

        <p class="label-caps" style="margin:18px 0 8px">Teknisi terpilih</p>
        <div class="tech-list">
            @foreach ($teknisi as $i => $t)
                <label class="tech-option">
                    <input type="radio" name="id_teknisi" value="{{ $t->id_pengguna }}" @checked(old('id_teknisi') ? old('id_teknisi') == $t->id_pengguna : ($p ? false : $i === 0)) @disabled($p && $p->id_teknisi == $t->id_pengguna) required>
                    <span class="to">
                        <span class="avatar">{{ $t->inisial }}</span>
                        <span class="meta">
                            <span class="row" style="gap:8px"><b>{{ $t->nama }}</b>
                                <span class="avail {{ $t->tugas_aktif >= 3 ? 'busy' : '' }}">{{ $t->tugas_aktif >= 3 ? 'Sibuk' : 'Tersedia' }}</span></span>
                            <small class="truncate">Spesialisasi: {{ $t->spesialisasi }} · {{ $t->tugas_aktif }} tugas aktif</small>
                        </span>
                        @if ($t->cocok)<span class="badge b-green">Sesuai</span>@endif
                        @if ($p && $p->id_teknisi == $t->id_pengguna)<span class="badge b-slate">Saat ini</span>@endif
                    </span>
                </label>
            @endforeach
        </div>

        <p class="label-caps" style="margin:18px 0 8px">Prioritas pengerjaan</p>
        <div class="radio-cards">
            @foreach (\App\Support\Ref::PRIORITAS as $k => $v)
                <label class="radio-card"><input type="radio" name="prioritas" value="{{ $k }}" @checked($prio === $k)><span class="rc">{{ $k === 'tinggi' ? 'Jadwalkan Hari Ini' : $v['label'] }}</span></label>
            @endforeach
        </div>

        <div class="row-between" style="margin:18px 0 8px">
            <label class="label-caps" for="target_selesai">Target selesai</label>
            <span class="target-badge" data-target-badge></span>
        </div>
        <input class="input" type="datetime-local" id="target_selesai" name="target_selesai" value="{{ old('target_selesai') }}">

        <label class="label-caps" for="catatan" style="display:block;margin:18px 0 8px">Catatan khusus (opsional)</label>
        <textarea class="textarea" id="catatan" name="catatan" style="min-height:70px" placeholder="Contoh: Bawa kabel HDMI cadangan dan remote proyektor pengganti.">{{ old('catatan') }}</textarea>

        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-primary" data-loading-text="Menugaskan…"><x-icon name="check" class="ico ico-sm" /> Kirim &amp; Tugaskan</button>
        </div>
    </form>
</div>
@endif

@if ($bisaVerifikasi)
<div class="modal" id="modal-tolak" role="dialog" aria-modal="true" @if($errors->has('catatan')) data-open-on-load @endif>
    <div class="modal-backdrop" data-modal-close></div>
    <form class="modal-sheet" method="POST" action="{{ route('admin.antrian.verifikasi', $laporan) }}">
        @csrf
        <input type="hidden" name="aksi" value="ditolak">
        <div class="modal-head">
            <div><h2>Tolak Laporan</h2><p>Pelapor akan menerima notifikasi beserta alasannya.</p></div>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><x-icon name="x" class="ico ico-sm" /></button>
        </div>
        <label class="label" for="alasan">Alasan penolakan</label>
        <textarea class="textarea mt-1" id="alasan" name="catatan" required placeholder="Contoh: Kerusakan tidak ditemukan saat pengecekan lokasi.">{{ old('catatan') }}</textarea>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-danger-solid" data-loading-text="Menolak…"><x-icon name="x-circle" class="ico ico-sm" /> Tolak Laporan</button>
        </div>
    </form>
</div>

<div class="modal" id="modal-duplikat" role="dialog" aria-modal="true" @if($errors->has('duplikat_dari')) data-open-on-load @endif>
    <div class="modal-backdrop" data-modal-close></div>
    <form class="modal-sheet" method="POST" action="{{ route('admin.antrian.verifikasi', $laporan) }}">
        @csrf
        <input type="hidden" name="aksi" value="duplikat">
        <div class="modal-head">
            <div><h2>Tandai Duplikat</h2><p>Pilih laporan induk yang merujuk kerusakan yang sama.</p></div>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><x-icon name="x" class="ico ico-sm" /></button>
        </div>
        @if ($duplikat->isNotEmpty())
            <div class="stack">
                @foreach ($duplikat as $i => $d)
                    <label class="tech-option"><input type="radio" name="duplikat_dari" value="{{ $d->id_laporan }}" @checked($i === 0)>
                        <span class="to"><span class="tiket-pill">#{{ $d->nomor_tiket }}</span><span class="meta"><b class="truncate" style="display:block">{{ $d->judul }}</b><small>{{ $d->waktu_lapor->translatedFormat('d M H:i') }} · {{ $d->label_status }}</small></span></span>
                    </label>
                @endforeach
            </div>
        @else
            <div class="field">
                <label class="label" for="duplikat_dari">Nomor ID laporan induk</label>
                <input class="input" type="number" id="duplikat_dari" name="duplikat_dari" placeholder="Contoh: 231 (untuk #TK-0231)" required>
                <span class="hint">Tidak ada laporan aktif serupa yang terdeteksi otomatis.</span>
            </div>
        @endif
        <label class="label mt-2" for="cat-dup">Catatan (opsional)</label>
        <textarea class="textarea mt-1" id="cat-dup" name="catatan" style="min-height:70px"></textarea>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-primary" data-loading-text="Menandai…"><x-icon name="copy" class="ico ico-sm" /> Tandai Duplikat</button>
        </div>
    </form>
</div>
@endif
@endpush
