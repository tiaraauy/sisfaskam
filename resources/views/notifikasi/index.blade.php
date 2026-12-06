@extends('layouts.app')
@section('title', 'Notifikasi')

@section('header')
    <x-page-header title="Notifikasi" badge="F-04 Notifikasi & Pengingat" :back="route('beranda')" />
@endsection

@section('content')
<div data-live hidden></div>
@php
    $emoji = [
        'hard-hat' => '👷', 'check' => '✅', 'party' => '🎉', 'settings' => '⚙️', 'badge-check' => '🔎', 'x-circle' => '❌',
        'copy' => '📑', 'pause' => '⏸️', 'star' => '⭐', 'wrench' => '🛠️', 'inbox' => '📥', 'alert' => '⏰', 'clock' => '⏰',
        'calendar' => '📅', 'repeat' => '🔁', 'user-check' => '🧑‍🔧', 'bell' => '🔔',
    ];
@endphp
<div class="row-between wrap">
    <div class="chips">
        @foreach (['semua' => 'Semua', 'belum' => 'Belum dibaca', 'laporan' => 'Laporan', 'pengingat' => 'Pengingat'] as $k => $label)
            <a href="{{ route('notifikasi.index', ['tab' => $k]) }}" class="chip {{ $tab === $k ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
    @if (auth()->user()->notifikasi()->where('status_baca', false)->exists())
        <form method="POST" action="{{ route('notifikasi.bacaSemua') }}">@csrf
            <button class="btn btn-ghost btn-sm" type="submit" data-loading-text="Menandai…"><x-icon name="check" class="ico ico-sm" /> Tandai semua dibaca</button>
        </form>
    @endif
</div>

@if ($notifikasi->isEmpty())
    <div class="card"><x-empty icon="bell" title="Tidak ada notifikasi">Pemberitahuan perubahan status laporan akan muncul di sini.</x-empty></div>
@else
    <div class="list narrow" style="width:100%">
        @foreach ($notifikasi as $n)
            <a href="{{ route('notifikasi.buka', $n) }}" class="item {{ $n->status_baca ? 'is-read' : '' }}">
                <span class="notif-ic" aria-hidden="true">{{ $emoji[$n->ikon] ?? '🔔' }}</span>
                <div class="meta">
                    <h3>{{ $n->judul }} @if($n->tipe === 'pengingat')<span class="badge b-gold" style="vertical-align:2px;margin-left:4px">Pengingat</span>@endif</h3>
                    <p>{{ $n->isi_pesan }}</p>
                    <div class="time">{{ $n->waktu_relatif }}</div>
                </div>
                @unless ($n->status_baca)<span class="unread" aria-label="Belum dibaca"></span>@endunless
            </a>
        @endforeach
    </div>
    @include('partials.pager', ['p' => $notifikasi])
@endif
@endsection
