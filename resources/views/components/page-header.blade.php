@props(['title' => null, 'badge' => null, 'back' => null, 'sub' => null])
{{-- Pita header merah marun dengan sudut bawah membulat (sesuai referensi UI). --}}
<header class="page-header">
    <div class="container">
        <div class="ph-top">
            @if ($back)
                <a href="{{ $back }}" class="ph-btn" aria-label="Kembali"><x-icon name="arrow-left" /></a>
            @else
                <button type="button" class="ph-btn drawer-toggle" data-drawer-open aria-label="Buka menu"><x-icon name="menu" /></button>
                <span class="only-desktop"></span>
            @endif
            <div class="ph-actions">
                {{ $actions ?? '' }}
                <img src="{{ asset('img/logo-unhas.png') }}" alt="Logo Universitas Hasanuddin" class="ph-logo">
            </div>
        </div>
        {{ $slot }}
        @if ($title)
            <h1 class="ph-title">{{ $title }}</h1>
        @endif
        @if ($sub)
            <p class="ph-sub">{{ $sub }}</p>
        @endif
        @if ($badge)
            <span class="badge-gold">{{ $badge }}</span>
        @endif
    </div>
</header>
