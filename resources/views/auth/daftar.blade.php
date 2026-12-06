<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#8b1a1a">
    <title>Daftar Akun · SiFasKam Unhas</title>
    <link rel="icon" href="{{ asset('img/logo-unhas.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php $jenis = old('jenis_pengguna', 'mahasiswa'); @endphp
<div class="auth">
    <div class="auth-inner">
        <div class="auth-brand">
            <img src="{{ asset('img/logo-unhas.png') }}" alt="Logo Universitas Hasanuddin">
            <h1>Universitas Hasanuddin</h1>
            <p>Sistem Layanan &amp; Pelaporan Fasilitas Kampus</p>
        </div>

        <div class="card">
            <div class="sso-head">
                <span class="k-icon"><x-icon name="user-plus" /></span>
                <div>
                    <b>Daftar Akun Pelapor</b>
                    <small>Untuk mahasiswa, dosen, dan staf Unhas</small>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-error" role="alert" style="margin-bottom:14px"><x-icon name="alert" />
                    <div>Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom yang ditandai merah.</div></div>
            @endif

            <form method="POST" action="{{ route('daftar.proses') }}" class="form" id="form-daftar" data-guard novalidate
                  @if ($errors->any()) data-kotor="1" @endif>
                @csrf

                <div class="field">
                    <span class="label" id="lbl-jenis">Saya adalah</span>
                    <div class="radio-cards radio-cards-3" role="radiogroup" aria-labelledby="lbl-jenis">
                        @foreach (['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'staf' => 'Staf'] as $k => $v)
                            <label class="radio-card"><input type="radio" name="jenis_pengguna" value="{{ $k }}" @checked($jenis === $k)><span class="rc">{{ $v }}</span></label>
                        @endforeach
                    </div>
                    @error('jenis_pengguna')<span class="err">{{ $message }}</span>@enderror
                </div>

                <div class="field">
                    <label class="label" for="nama">Nama lengkap</label>
                    <div class="input-icon">
                        <x-icon name="user" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama') }}"
                               placeholder="Sesuai data akademik/kepegawaian" autocomplete="name" maxlength="100" required autofocus
                               aria-describedby="nama-err">
                    </div>
                    <span class="err" id="nama-err">@error('nama'){{ $message }}@enderror</span>
                </div>

                <div class="field">
                    <label class="label" for="identitas_kampus" data-label-id>{{ $jenis === 'mahasiswa' ? 'NIM' : 'NIP' }}</label>
                    <div class="input-icon">
                        <x-icon name="badge-check" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input @error('identitas_kampus') is-invalid @enderror" id="identitas_kampus" name="identitas_kampus"
                               value="{{ old('identitas_kampus') }}" placeholder="{{ $jenis === 'mahasiswa' ? 'Contoh: D121241073' : '18 digit, contoh: 199001012019031002' }}"
                               autocomplete="username" maxlength="30" required aria-describedby="id-hint id-err" spellcheck="false">
                    </div>
                    <span class="hint" id="id-hint">{{ $jenis === 'mahasiswa' ? 'Huruf fakultas diikuti 9 angka.' : 'NIP terdiri dari 18 angka tanpa spasi.' }} NIM/NIP dipakai untuk masuk.</span>
                    <span class="err" id="id-err">@error('identitas_kampus'){{ $message }}@enderror</span>
                </div>

                <div class="field">
                    <label class="label" for="surel">Surel kampus</label>
                    <div class="input-icon">
                        <x-icon name="mail" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input @error('surel') is-invalid @enderror" type="email" id="surel" name="surel" value="{{ old('surel') }}"
                               placeholder="{{ $jenis === 'mahasiswa' ? 'nama@student.unhas.ac.id' : 'nama@unhas.ac.id' }}" autocomplete="email" maxlength="100" required
                               aria-describedby="surel-err" spellcheck="false">
                    </div>
                    <span class="err" id="surel-err">@error('surel'){{ $message }}@enderror</span>
                </div>

                <div class="field">
                    <label class="label" for="unit">Prodi / unit kerja <span class="opt">opsional</span></label>
                    <div class="input-icon">
                        <x-icon name="building" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input @error('unit') is-invalid @enderror" id="unit" name="unit" value="{{ old('unit') }}" placeholder="Contoh: T. Informatika" maxlength="100" autocomplete="organization">
                    </div>
                    @error('unit')<span class="err">{{ $message }}</span>@enderror
                </div>

                <div class="field">
                    <label class="label" for="password">Kata sandi</label>
                    <div class="input-icon input-pass">
                        <x-icon name="lock" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password"
                               placeholder="Minimal 8 karakter" autocomplete="new-password" required aria-describedby="pass-syarat pass-err">
                        <button type="button" class="pass-toggle" data-toggle-pass="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <x-icon name="eye" class="ico ico-sm" /><x-icon name="eye-off" class="ico ico-sm hidden" />
                        </button>
                    </div>
                    <ul class="pass-syarat" id="pass-syarat" aria-live="polite">
                        <li data-syarat="panjang">Minimal 8 karakter</li>
                        <li data-syarat="huruf">Mengandung huruf</li>
                        <li data-syarat="angka">Mengandung angka</li>
                    </ul>
                    <span class="err" id="pass-err">@error('password'){{ $message }}@enderror</span>
                </div>

                <div class="field">
                    <label class="label" for="password_confirmation">Ulangi kata sandi</label>
                    <div class="input-icon input-pass">
                        <x-icon name="lock" class="ico ico-sm" style="color:var(--muted)" />
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation"
                               placeholder="Ketik ulang kata sandi" autocomplete="new-password" required aria-describedby="konf-info">
                        <button type="button" class="pass-toggle" data-toggle-pass="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <x-icon name="eye" class="ico ico-sm" /><x-icon name="eye-off" class="ico ico-sm hidden" />
                        </button>
                    </div>
                    <span class="hint" id="konf-info" aria-live="polite"></span>
                </div>

                <label class="check" style="align-items:flex-start">
                    <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required>
                    <span>Saya menyatakan data di atas benar dan merupakan milik saya sendiri.</span>
                </label>
                @error('setuju')<span class="err" style="margin-top:-8px">{{ $message }}</span>@enderror

                <div class="alert alert-info" style="font-weight:500;font-size:13px"><x-icon name="info" />
                    <div>Akun baru berperan sebagai <b>Pelapor</b>. Akun admin, teknisi, dan pimpinan dibuat oleh pengelola sistem.</div></div>

                <button class="btn btn-primary btn-block btn-lg" type="submit" data-loading-text="Membuat akun…"><x-icon name="user-plus" class="ico ico-sm" /> Buat Akun</button>
            </form>

            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
        </div>
        <p class="auth-foot">Simulasi SSO untuk pengembangan. Pada penerapan nyata, akun berasal dari layanan akun kampus.</p>
    </div>
</div>
@include('partials.dialog-konfirmasi')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
<script>
(function () {
    const f = document.getElementById('form-daftar');
    const $ = (s) => f.querySelector(s);
    const POLA = { nim: /^[A-Z]\d{9}$/, nip: /^\d{18}$/ };
    const idIn = $('#identitas_kampus'), surel = $('#surel'), nama = $('#nama');
    const pass = $('#password'), konf = $('#password_confirmation');

    const tampilErr = (input, el, pesan) => {
        input.classList.toggle('is-invalid', !!pesan);
        input.setAttribute('aria-invalid', pesan ? 'true' : 'false');
        el.textContent = pesan || '';
    };
    const jenis = () => f.querySelector('[name=jenis_pengguna]:checked')?.value || 'mahasiswa';
    const mhs = () => jenis() === 'mahasiswa';

    // Label, contoh, dan papan ketik menyesuaikan status yang dipilih.
    const aturJenis = (awal) => {
        $('[data-label-id]').textContent = mhs() ? 'NIM' : 'NIP';
        idIn.placeholder = mhs() ? 'Contoh: D121241073' : '18 digit, contoh: 199001012019031002';
        idIn.inputMode = mhs() ? 'text' : 'numeric';
        $('#id-hint').textContent = (mhs() ? 'Huruf fakultas diikuti 9 angka.' : 'NIP terdiri dari 18 angka tanpa spasi.') + ' NIM/NIP dipakai untuk masuk.';
        surel.placeholder = mhs() ? 'nama@student.unhas.ac.id' : 'nama@unhas.ac.id';
        if (idIn.value && awal !== true) cekId();
    };

    // Validasi saat kolom ditinggalkan (bukan saat mengetik), lalu langsung
    // diperbarui begitu isiannya benar.
    const cekNama = () => tampilErr(nama, $('#nama-err'), nama.value.trim().length < 3 ? 'Isi nama lengkap (minimal 3 huruf).' : '');
    const cekId = () => {
        const v = idIn.value.replace(/\s+/g, '').toUpperCase();
        idIn.value = v;
        let p = '';
        if (!v) p = `${mhs() ? 'NIM' : 'NIP'} wajib diisi.`;
        else if (mhs() && !POLA.nim.test(v)) p = 'Format NIM tidak sesuai. Contoh: D121241073 (huruf fakultas + 9 angka).';
        else if (!mhs() && !POLA.nip.test(v)) p = `NIP terdiri dari 18 angka (sekarang ${v.replace(/\D/g, '').length}).`;
        tampilErr(idIn, $('#id-err'), p);
    };
    const cekSurel = () => {
        const v = surel.value.trim().toLowerCase();
        surel.value = v;
        let p = '';
        if (!v) p = 'Surel kampus wajib diisi.';
        else if (!/^[^@\s]+@([a-z0-9-]+\.)*unhas\.ac\.id$/.test(v)) p = 'Gunakan surel kampus (berakhiran unhas.ac.id).';
        tampilErr(surel, $('#surel-err'), p);
    };
    const syarat = () => {
        const v = pass.value;
        const hasil = { panjang: v.length >= 8, huruf: /\p{L}/u.test(v), angka: /\d/.test(v) };
        Object.entries(hasil).forEach(([k, ok]) => f.querySelector(`[data-syarat="${k}"]`).classList.toggle('ok', ok));
        return Object.values(hasil).every(Boolean);
    };
    const cekKonf = () => {
        const info = $('#konf-info');
        if (!konf.value) { info.textContent = ''; info.className = 'hint'; konf.classList.remove('is-invalid'); return true; }
        const sama = konf.value === pass.value;
        info.textContent = sama ? '✓ Kata sandi cocok' : 'Kata sandi belum sama';
        info.className = sama ? 'hint ok-text' : 'err';
        konf.classList.toggle('is-invalid', !sama);
        return sama;
    };

    f.querySelectorAll('[name=jenis_pengguna]').forEach(r => r.addEventListener('change', () => aturJenis()));
    nama.addEventListener('blur', cekNama);
    idIn.addEventListener('blur', cekId);
    surel.addEventListener('blur', cekSurel);
    [nama, idIn, surel].forEach(i => i.addEventListener('input', () => { if (i.classList.contains('is-invalid')) ({ nama: cekNama, identitas_kampus: cekId, surel: cekSurel })[i.id](); }));
    pass.addEventListener('input', () => { syarat(); if (konf.value) cekKonf(); });
    konf.addEventListener('input', cekKonf);

    // Tampilkan / sembunyikan kata sandi.
    f.querySelectorAll('[data-toggle-pass]').forEach(b => b.addEventListener('click', () => {
        const i = document.getElementById(b.dataset.togglePass);
        const lihat = i.type === 'password';
        i.type = lihat ? 'text' : 'password';
        b.setAttribute('aria-pressed', String(lihat));
        b.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        b.querySelectorAll('.ico').forEach(s => s.classList.toggle('hidden'));
        i.focus();
    }));

    // Cegah kirim bila masih ada kesalahan; arahkan ke kolom pertama yang salah.
    f.addEventListener('submit', e => {
        cekNama(); cekId(); cekSurel();
        const passOk = syarat();
        tampilErr(pass, $('#pass-err'), passOk ? '' : 'Kata sandi belum memenuhi semua syarat di bawah.');
        const konfOk = konf.value ? cekKonf() : (konf.classList.add('is-invalid'), $('#konf-info').className = 'err', $('#konf-info').textContent = 'Ulangi kata sandi.', false);
        const setuju = $('[name=setuju]');
        const salah = f.querySelector('.is-invalid') || (!setuju.checked ? setuju : null);
        if (!setuju.checked && !f.querySelector('.is-invalid')) window.SiFasKam?.toast('Centang pernyataan kebenaran data untuk melanjutkan.', 'warn');
        if (salah || !konfOk) {
            e.preventDefault();
            e.stopImmediatePropagation();
            (salah || konf).focus();
            (salah || konf).scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }, true);

    aturJenis(true);
    if (pass.value) syarat();
})();
</script>
</body>
</html>
