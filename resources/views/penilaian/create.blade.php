@extends('layouts.app')
@section('title', 'Beri Penilaian')

@section('header')
    <x-page-header title="Beri Penilaian" badge="F-09 Rating & Ulasan" :back="route('laporan.show', $laporan)" />
@endsection

@section('content')
<form method="POST" action="{{ route('penilaian.store', $laporan) }}" class="stack narrow" style="gap:16px;width:100%;margin:0 auto"
      data-guard data-confirm-title="Kirim penilaian?" data-confirm="Penilaian untuk #{{ $laporan->nomor_tiket }} bersifat final dan tidak dapat diubah setelah dikirim. Teknisi dan admin akan menerima hasilnya."
      data-confirm-ok="Ya, kirim" data-confirm-cancel="Periksa lagi" data-confirm-icon="star">
    @csrf
    <section class="card card-sm row" style="gap:14px">
        <x-kategori-icon :kategori="$laporan->jenis_kerusakan" />
        <div class="grow">
            <h2 style="font-size:16.5px;font-weight:800">{{ $laporan->judul }}</h2>
            <p class="muted small">#{{ $laporan->nomor_tiket }} · Selesai {{ $laporan->waktuStatus('selesai')?->translatedFormat('d M Y') }}</p>
        </div>
    </section>

    <section class="card center">
        <h2 style="font-size:16px;font-weight:800;margin-bottom:16px">Seberapa puas dengan perbaikannya?</h2>
        <div class="stars" role="radiogroup" aria-label="Nilai bintang">
            @for ($i = 5; $i >= 1; $i--)
                <input type="radio" name="nilai" id="bintang{{ $i }}" value="{{ $i }}" @checked(old('nilai') == $i)>
                <label for="bintang{{ $i }}" title="{{ $i }} bintang"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg><span class="sr-only">{{ $i }} bintang</span></label>
            @endfor
        </div>
        @error('nilai')<p class="err mt-1">{{ $message }}</p>@enderror
        <div class="row wrap" style="justify-content:center;margin-top:18px;gap:8px">
            @foreach ($tags as $t)
                <label class="tag-choice"><input type="checkbox" name="tag[]" value="{{ $t }}" @checked(in_array($t, old('tag', [])))><span>{{ $t }}</span></label>
            @endforeach
        </div>
    </section>

    <section class="card">
        <label class="label" for="ulasan" style="margin-bottom:8px">Ulasan <span class="opt">opsional</span></label>
        <textarea class="textarea" id="ulasan" name="ulasan" maxlength="1000" placeholder="Ceritakan pengalamanmu dengan perbaikan ini...">{{ old('ulasan') }}</textarea>
    </section>

    <div class="cta-float">
        <button type="submit" class="btn btn-primary btn-block btn-lg" data-loading-text="Mengirim penilaian…">Kirim Penilaian</button>
    </div>
</form>
@endsection
