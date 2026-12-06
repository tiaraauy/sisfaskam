<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#8b1a1a">
    <title>Masuk · SiFasKam Unhas</title>
    <link rel="icon" href="{{ asset('img/logo-unhas.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="auth">
    <div class="auth-inner">
        <div class="auth-brand">
            <img src="{{ asset('img/logo-unhas.png') }}" alt="Logo Universitas Hasanuddin">
            <h1>Universitas Hasanuddin</h1>
            <p>Sistem Layanan &amp; Pelaporan Fasilitas Kampus</p>
        </div>

        <div class="card">
            <div class="sso-head">
                <span class="k-icon"><x-icon name="shield" /></span>
                <div>
                    <b>Masuk dengan Akun Kampus</b>
                    <small>Single Sign-On Universitas Hasanuddin</small>
                </div>
            </div>

            @if (session('sukses'))
                <div class="alert alert-success" role="status" style="margin-bottom:14px"><x-icon name="check-circle" /> <div>{{ session('sukses') }}</div></div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" class="form" id="form-masuk">
                @csrf
                <div class="field">
                    <label class="label" for="identitas_kampus">NIM / NIP</label>
                    <div class="input-icon">
                        <x-icon name="user" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input @error('identitas_kampus') is-invalid @enderror" id="identitas_kampus" name="identitas_kampus"
                               value="{{ old('identitas_kampus') }}" placeholder="Contoh: D121241073" autocomplete="username" required autofocus>
                    </div>
                    @error('identitas_kampus')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="password">Kata Sandi</label>
                    <div class="input-icon">
                        <x-icon name="lock" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input" type="password" id="password" name="password" placeholder="Kata sandi akun kampus" autocomplete="current-password" required>
                    </div>
                </div>
                <label class="check"><input type="checkbox" name="ingat" value="1"> Ingat saya di perangkat ini</label>
                <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Memeriksa akun…"><x-icon name="key" class="ico ico-sm" /> Masuk</button>
            </form>
            <p class="auth-switch">Belum punya akun? <a href="{{ route('daftar') }}">Daftar sebagai pelapor</a></p>

            @if ($demo->isNotEmpty())
                <hr class="divider">
                <p class="label-caps" style="margin-bottom:10px">Akun demo <span class="muted xs" style="text-transform:none;letter-spacing:0;font-weight:500">— kata sandi: <code>password</code></span></p>
                <div class="demo-grid">
                    @foreach ($demo as $d)
                        <button type="button" class="demo-btn" data-demo="{{ $d->identitas_kampus }}">
                            <span class="avatar">{{ $d->inisial }}</span>
                            <span class="meta"><b class="truncate">{{ $d->nama }}</b><small>{{ ucfirst($d->nama_peran) }}</small></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        <p class="auth-foot">Simulasi SSO untuk pengembangan. Pada penerapan nyata, autentikasi diarahkan ke layanan akun kampus.</p>
    </div>
</div>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
@if ($demo->isNotEmpty())
<script>
    document.querySelectorAll('[data-demo]').forEach(b => b.addEventListener('click', () => {
        const form = document.getElementById('form-masuk');
        if (form.dataset.submitting) return;
        document.getElementById('identitas_kampus').value = b.dataset.demo;
        document.getElementById('password').value = 'password';
        document.querySelectorAll('[data-demo]').forEach(x => { x.disabled = true; });
        b.classList.add('is-loading');
        form.requestSubmit();
    }));
    window.addEventListener('pageshow', e => {
        if (e.persisted) document.querySelectorAll('[data-demo]').forEach(x => { x.disabled = false; x.classList.remove('is-loading'); });
    });
</script>
@endif
</body>
</html>
