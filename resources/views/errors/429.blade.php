<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#8b1a1a">
    <title>Terlalu banyak percobaan · SiFasKam Unhas</title>
    <link rel="icon" href="{{ asset('img/logo-unhas.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php $detik = (int) ($exception->getHeaders()['Retry-After'] ?? 60); @endphp
<div class="auth">
    <div class="auth-inner">
        <div class="card" style="text-align:center">
            <span class="k-icon k-amber" style="width:60px;height:60px;border-radius:20px;margin:4px auto 12px;display:grid;place-items:center"><x-icon name="timer" /></span>
            <h1 style="font-size:20px;font-weight:800">Terlalu banyak percobaan</h1>
            <p style="color:var(--text-2);margin-top:8px;line-height:1.55">Demi keamanan akun, permintaan dari perangkat ini dibatasi sementara.
                Silakan coba lagi dalam <b data-hitung="{{ $detik }}">{{ $detik }} detik</b>.</p>
            <button type="button" class="btn btn-primary btn-block btn-lg" style="margin-top:18px" onclick="history.back()" data-kembali disabled>
                <x-icon name="arrow-left" class="ico ico-sm" /> Kembali ke formulir</button>
        </div>
    </div>
</div>
<script>
(function () {
    const el = document.querySelector('[data-hitung]'), btn = document.querySelector('[data-kembali]');
    let s = parseInt(el.dataset.hitung, 10) || 60;
    const t = setInterval(() => {
        s--;
        el.textContent = s > 0 ? `${s} detik` : 'beberapa saat';
        if (s <= 0) { clearInterval(t); btn.disabled = false; el.parentElement.innerHTML = 'Sekarang Anda dapat mencoba lagi.'; }
    }, 1000);
})();
</script>
</body>
</html>
