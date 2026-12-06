@extends('layouts.app')
@section('title', 'Profil')

@section('header')
    <x-page-header title="Profil" badge="F-11 Akun Kampus (SSO)" />
@endsection

@section('content')
<div class="narrow stack" style="gap:16px;width:100%;margin:0 auto">
    <section class="card center">
        <span class="avatar avatar-lg" style="margin:0 auto">{{ $user->inisial }}</span>
        <h2 style="font-size:20px;font-weight:800;margin-top:12px">{{ $user->nama }}</h2>
        <p class="muted">{{ $user->identitas_kampus }}</p>
        <span class="badge b-maroon mt-1">{{ $user->label_peran }}</span>
        <div class="grid-2 mt-3">
            @foreach ($ringkas as $label => $n)
                <div class="sum"><b>{{ $n }}</b><small>{{ $label }}</small></div>
            @endforeach
        </div>
    </section>
    <section class="card">
        <div class="card-title"><h2>Data Akun Kampus</h2></div>
        <div class="kv">
            <div class="kv-row"><span>Nama</span><b>{{ $user->nama }}</b></div>
            <div class="kv-row"><span>NIM / NIP</span><b>{{ $user->identitas_kampus }}</b></div>
            <div class="kv-row"><span>Surel</span><b class="truncate">{{ $user->surel }}</b></div>
            <div class="kv-row"><span>Unit</span><b>{{ $user->unit ?? '–' }}</b></div>
            <div class="kv-row"><span>Peran sistem</span><b>{{ ucfirst($user->nama_peran) }}</b></div>
            @if ($user->spesialisasi)<div class="kv-row"><span>Spesialisasi</span><b>{{ $user->spesialisasi }}</b></div>@endif
        </div>
        <p class="hint mt-2"><x-icon name="info" class="ico ico-xs" /> Data akun disinkronkan dari sistem akun kampus (SSO) dan tidak dapat diubah dari aplikasi ini.</p>
    </section>
    <form method="POST" action="{{ route('logout') }}" @include('partials.konfirmasi-keluar')>
        @csrf
        <button class="btn btn-outline btn-block btn-lg" type="submit" data-loading-text="Sedang keluar…"><x-icon name="log-out" class="ico ico-sm" /> Keluar</button>
    </form>
</div>
@endsection
