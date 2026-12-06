@extends('layouts.app')
@section('title', '#' . $laporan->nomor_tiket . ' · Tugas')

@section('header')
    <x-page-header :title="$laporan->judul" :badge="'#' . $laporan->nomor_tiket . ' · ' . $laporan->label_status" :back="route('tugas.index')" />
@endsection

@section('content')
<div data-live hidden></div>
@php
    $p = $laporan->penugasanAktif;
    $opsi = match ($laporan->status) {
        'ditugaskan' => ['dikerjakan' => ['Mulai kerjakan', 'play']],
        'dikerjakan' => ['selesai' => ['Selesai', 'check'], 'tertunda' => ['Tertunda', 'pause']],
        'tertunda'   => ['dikerjakan' => ['Lanjutkan', 'play']],
        default      => [],
    };
    $pilih = old('status', array_key_first($opsi));
@endphp
<div class="cols">
    <div class="stack" style="gap:16px">
        <section class="card">
            <div class="item-top"><x-prioritas-badge :prioritas="$laporan->prioritas" /><x-status-badge :status="$laporan->status" />
                @if ($laporan->sumber === 'preventif')<span class="badge b-violet">Preventif</span>@endif
                @if ($laporan->isTerlambat())<span class="badge b-red">Melewati target</span>@endif
            </div>
            <div class="loc" style="margin-top:12px;color:var(--text);font-weight:700"><x-icon name="map-pin" class="ico ico-sm text-maroon" /> {{ $laporan->ruangan->nama_ruangan }} — {{ $laporan->lokasi }}</div>
            @if ($laporan->aset)
                <div class="loc"><x-icon name="box" class="ico ico-sm" /> {{ $laporan->aset->nama_aset }} · {{ $laporan->aset->kode_inventaris }}</div>
            @endif
            <p class="mt-2" style="white-space:pre-line">{{ $laporan->deskripsi }}</p>
            <hr class="divider">
            <div class="kv">
                <div class="kv-row"><span>Kategori</span><b>{{ $laporan->label_kategori }}</b></div>
                <div class="kv-row"><span>Pelapor</span><b>{{ $laporan->pelapor->nama }}</b></div>
                <div class="kv-row"><span>Ditugaskan</span><b>{{ $p?->waktu_tugas?->translatedFormat('d M Y, H:i') }}{{ $p?->admin ? ' oleh ' . $p->admin->nama : '' }}</b></div>
                <div class="kv-row"><span>Target selesai</span><b class="{{ $laporan->isTerlambat() ? 'text-red' : '' }}">{{ $p?->target_selesai?->translatedFormat('d M Y, H:i') ?? '–' }}</b></div>
            </div>
            @if ($p?->catatan)
                <div class="alert alert-warn mt-2"><x-icon name="info" /><div><b>Catatan admin:</b> {{ $p->catatan }}</div></div>
            @endif
            @if ($laporan->foto->isNotEmpty())
                <p class="label-caps" style="margin:18px 0 8px">Foto</p>
                <div class="gallery">
                    @foreach ($laporan->foto as $f)
                        <a href="{{ $f->url }}" target="_blank" rel="noopener"><img src="{{ $f->url }}" alt="Foto {{ $f->jenis_foto }}" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($opsi)
            <form method="POST" action="{{ route('tugas.progres', $laporan) }}" enctype="multipart/form-data" class="card form" data-progress-form data-guard
                  data-confirm-if="[name=status][value=selesai]:checked" data-confirm-title="Tandai pekerjaan selesai?"
                  data-confirm="Status #{{ $laporan->nomor_tiket }} menjadi Selesai, pelapor dan admin akan diberi tahu, dan pekerjaan tidak dapat dibuka kembali. Pastikan tindakan dan foto bukti sudah benar."
                  data-confirm-ok="Ya, selesai" data-confirm-cancel="Periksa lagi" data-confirm-icon="check-circle">
                @csrf
                <div class="card-title" style="margin-bottom:0"><h2>Perbarui Pekerjaan</h2></div>
                <div class="radio-cards" style="grid-template-columns:repeat({{ count($opsi) }}, minmax(0,1fr))">
                    @foreach ($opsi as $k => [$label, $ic])
                        <label class="radio-card"><input type="radio" name="status" value="{{ $k }}" @checked($pilih === $k)><span class="rc">{{ $label }}</span></label>
                    @endforeach
                </div>
                <div class="field" data-show-when="dikerjakan,selesai">
                    <label class="label" for="tindakan">Uraian tindakan <span class="opt" data-show-when="dikerjakan">opsional</span></label>
                    <textarea class="textarea" id="tindakan" name="tindakan" maxlength="1000" style="min-height:90px" placeholder="Contoh: Membersihkan saluran pembuangan dan mengisi ulang freon.">{{ old('tindakan') }}</textarea>
                    @error('tindakan')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field hidden" data-show-when="tertunda">
                    <label class="label" for="kendala">Catatan kendala</label>
                    <textarea class="textarea" id="kendala" name="kendala" maxlength="500" style="min-height:80px" placeholder="Contoh: Menunggu suku cadang kapasitor dari vendor.">{{ old('kendala') }}</textarea>
                    @error('kendala')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field hidden" data-show-when="selesai" data-photo-input data-max="3">
                    <label class="label">Foto bukti penyelesaian <span class="opt"><span data-photo-count>0/3</span> · wajib</span></label>
                    <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple hidden>
                    <div class="thumbs"></div>
                    <div class="upload-zone" role="button" tabindex="0">
                        <x-icon name="camera" class="ico ico-lg" />
                        <b>Ambil foto hasil pekerjaan</b>
                        <small>Maksimal 3 foto · dikompresi otomatis</small>
                    </div>
                    <span data-photo-msg></span>
                    @error('foto')<span class="err">{{ $message }}</span>@enderror
                </div>
                <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Menyimpan…"><x-icon name="send" class="ico ico-sm" /> Simpan Pembaruan</button>
            </form>
        @elseif ($laporan->status === 'selesai' || $laporan->status === 'dinilai')
            <div class="alert alert-success"><x-icon name="check-circle" /><div>Pekerjaan ini telah selesai dan tercatat pada riwayat perbaikan aset.</div></div>
        @endif

        @if ($laporan->penilaian)
            <section class="card">
                <div class="card-title"><h2>Penilaian Pelapor</h2></div>
                <div class="row"><x-stars :nilai="$laporan->penilaian->nilai" /> <b>{{ $laporan->penilaian->nilai }}/5</b></div>
                @if ($laporan->penilaian->ulasan)<p class="mt-1">“{{ $laporan->penilaian->ulasan }}”</p>@endif
            </section>
        @endif
    </div>

    <div class="stack" style="gap:16px">
        @if ($laporan->aset)
            <section class="card">
                <div class="card-title"><h2>Riwayat Aset</h2><a href="{{ route('riwayat.show', $laporan->aset) }}" class="link-more">Semua →</a></div>
                @if ($riwayatAset->isEmpty())
                    <p class="muted small">Belum ada riwayat perbaikan untuk aset ini.</p>
                @else
                    <div class="timeline">
                        @foreach ($riwayatAset as $r)
                            <div class="tl-item"><span class="tl-dot"></span><div><b>{{ \Illuminate\Support\Str::limit($r->tindakan, 60) }}</b><small>{{ $r->waktu_selesai?->translatedFormat('d M Y') }} · {{ $r->teknisi?->nama }}</small></div></div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
        <section class="card">
            <div class="card-title"><h2>Penelusuran Status</h2></div>
            @include('partials.stepper', ['laporan' => $laporan])
        </section>
    </div>
</div>
@endsection
