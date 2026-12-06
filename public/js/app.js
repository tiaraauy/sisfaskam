/* SiFasKam Unhas — interaksi antarmuka (vanilla JS, tanpa build step) */
(function () {
  'use strict';

  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const csrf = () => $('meta[name="csrf-token"]')?.content;

  /* ---------- Drawer sidebar (mobile) ---------- */
  function initDrawer() {
    const sidebar = $('.sidebar'), backdrop = $('.drawer-backdrop');
    if (!sidebar) return;
    const close = () => { sidebar.classList.remove('is-open'); backdrop?.classList.remove('is-open'); };
    $$('[data-drawer-open]').forEach(b => b.addEventListener('click', () => { sidebar.classList.add('is-open'); backdrop?.classList.add('is-open'); }));
    backdrop?.addEventListener('click', close);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  }

  /* ---------- Modal / bottom sheet ----------
     Tumpukan modal: Esc & backdrop hanya menutup modal teratas, fokus
     terkunci di dalam modal (Tab berputar), dan kembali ke tombol pemicu
     saat ditutup. */
  const tumpukan = [];
  const FOKUSABEL = 'a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  function openModal(id, fokus) {
    const m = typeof id === 'string' ? document.getElementById(id) : id;
    if (!m || m.classList.contains('is-open')) return;
    m._pemicu = document.activeElement;
    m.classList.add('is-open');
    tumpukan.push(m);
    document.body.style.overflow = 'hidden';
    m.querySelector('.modal-sheet')?.scrollTo(0, 0);
    setTimeout(() => (fokus || $('[autofocus]', m) || $('.modal-close', m) || $(FOKUSABEL, m))?.focus({ preventScroll: true }), 60);
  }
  function closeModal(m) {
    if (!m || !m.classList.contains('is-open')) return;
    m.classList.remove('is-open');
    const i = tumpukan.indexOf(m);
    if (i > -1) tumpukan.splice(i, 1);
    if (!tumpukan.length) document.body.style.overflow = '';
    m.dispatchEvent(new CustomEvent('modal:tutup'));
    if (m._pemicu && document.contains(m._pemicu)) m._pemicu.focus({ preventScroll: true });
  }
  function initModals() {
    document.addEventListener('click', e => {
      const opener = e.target.closest('[data-modal-open]');
      if (opener) { e.preventDefault(); openModal(opener.dataset.modalOpen); return; }
      const closer = e.target.closest('[data-modal-close]');
      if (closer) { e.preventDefault(); closeModal(closer.closest('.modal')); }
    });
    document.addEventListener('keydown', e => {
      const atas = tumpukan[tumpukan.length - 1];
      if (!atas) return;
      if (e.key === 'Escape') { e.preventDefault(); closeModal(atas); return; }
      if (e.key === 'Tab') {
        const el = $$(FOKUSABEL, atas).filter(x => x.offsetParent !== null);
        if (!el.length) return;
        const awal = el[0], akhir = el[el.length - 1];
        if (e.shiftKey && document.activeElement === awal) { e.preventDefault(); akhir.focus(); }
        else if (!e.shiftKey && document.activeElement === akhir) { e.preventDefault(); awal.focus(); }
        else if (!atas.contains(document.activeElement)) { e.preventDefault(); awal.focus(); }
      }
    });
    $$('.modal[data-open-on-load]').forEach(m => openModal(m.id));
  }

  /* ---------- Dialog konfirmasi (tanpa dialog bawaan browser) ----------
     konfirmasi({judul, teks, ok, batal, nada, ikon}) → Promise<boolean>.
     nada: 'bahaya' (merah, aksi permanen), 'peringatan' (kuning), 'utama'.
     Untuk aksi berisiko, fokus awal ada di tombol Batal (default aman). */
  let tutupKonfirmasi = null;
  function konfirmasi(o = {}) {
    const modal = $('#modal-konfirmasi');
    if (!modal) return Promise.resolve(true);
    const nada = o.nada || 'utama';
    const ikon = o.ikon || { bahaya: 'trash', peringatan: 'alert', utama: 'info' }[nada] || 'info';
    $('[data-dialog-title]', modal).textContent = o.judul || 'Konfirmasi';
    $('[data-dialog-text]', modal).textContent = o.teks || '';
    $('[data-dialog-note]', modal).textContent = o.catatan || '';
    $('[data-dialog-note]', modal).classList.toggle('hidden', !o.catatan);
    $$('[data-dialog-icon]', modal).forEach(s => s.classList.toggle('hidden', s.dataset.dialogIcon !== ikon));
    modal.dataset.nada = nada;
    const ok = $('[data-dialog-ok]', modal), batal = $('[data-dialog-cancel]', modal);
    $('span', ok).textContent = o.ok || 'Ya, lanjutkan';
    batal.textContent = o.batal || 'Batal';
    ok.className = 'btn ' + (nada === 'bahaya' ? 'btn-danger-solid' : 'btn-primary');

    if (tutupKonfirmasi) tutupKonfirmasi(false);
    return new Promise(selesai => {
      let jawab = false;
      const onOk = () => { jawab = true; closeModal(modal); };
      const onTutup = () => {
        ok.removeEventListener('click', onOk);
        modal.removeEventListener('modal:tutup', onTutup);
        tutupKonfirmasi = null;
        selesai(jawab);
      };
      tutupKonfirmasi = (v) => { jawab = v; closeModal(modal); };
      ok.addEventListener('click', onOk);
      modal.addEventListener('modal:tutup', onTutup);
      openModal(modal, nada === 'utama' ? ok : batal);
    });
  }

  const opsiDari = (el) => ({
    judul: el.dataset.confirmTitle,
    teks: el.dataset.confirm,
    ok: el.dataset.confirmOk,
    batal: el.dataset.confirmCancel,
    nada: el.dataset.confirmTone,
    ikon: el.dataset.confirmIcon,
  });

  function initConfirm() {
    // Formulir bertanda data-confirm (opsional data-confirm-if: selektor
    // yang harus cocok di dalam formulir agar konfirmasi ditampilkan).
    document.addEventListener('submit', async e => {
      const form = e.target;
      if (!form.dataset.confirm || form.dataset.confirmed) return;
      if (form.dataset.confirmIf && !form.querySelector(form.dataset.confirmIf)) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      const submitter = e.submitter;
      const o = opsiDari(form);
      if (form.hasAttribute('data-confirm-dirty') && adaIsianBelumDisimpan()) {
        o.catatan = 'Isian yang belum disimpan di halaman ini akan hilang.';
      }
      if (!(await konfirmasi(o))) return;
      form.dataset.confirmed = '1';
      lepasPenjaga = true;
      if (form.requestSubmit) form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
      else form.submit();
    }, true);

    // Tautan/tombol non-formulir bertanda data-confirm.
    document.addEventListener('click', async e => {
      const a = e.target.closest('a[data-confirm]');
      if (!a || a.dataset.confirmed) return;
      e.preventDefault();
      if (await konfirmasi(opsiDari(a))) { lepasPenjaga = true; location.href = a.href; }
    });
  }

  /* ---------- Penjaga isian belum disimpan ----------
     Formulir [data-guard] yang sudah diubah: berpindah halaman lewat
     tautan memunculkan dialog; menutup tab/muat ulang memunculkan
     peringatan bawaan browser. */
  let lepasPenjaga = false;
  function adaIsianBelumDisimpan() {
    return !lepasPenjaga && $$('form[data-guard]').some(f => f.dataset.kotor);
  }
  function initLeaveGuard() {
    const tandai = e => { const f = e.target.closest?.('form[data-guard]'); if (f) f.dataset.kotor = '1'; };
    document.addEventListener('input', tandai, true);
    document.addEventListener('change', tandai, true);
    document.addEventListener('submit', e => {
      if (!e.defaultPrevented && e.target.matches('form[data-guard]')) lepasPenjaga = true;
    });

    window.addEventListener('beforeunload', e => {
      if (!adaIsianBelumDisimpan()) return;
      e.preventDefault();
      e.returnValue = '';
    });

    document.addEventListener('click', async e => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || !adaIsianBelumDisimpan() || !tautanPindahHalaman(a, e)) return;
      e.preventDefault();
      const ya = await konfirmasi({
        judul: 'Tinggalkan halaman ini?',
        teks: 'Anda memiliki isian yang belum dikirim. Jika keluar dari halaman ini, isian tersebut akan hilang.',
        ok: 'Tinggalkan', batal: 'Tetap di sini', nada: 'peringatan', ikon: 'alert',
      });
      if (ya) { lepasPenjaga = true; location.href = a.href; }
    });
  }

  function tautanPindahHalaman(a, e) {
    if (e && (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey)) return false;
    if (a.target && a.target !== '_self') return false;
    if (a.hasAttribute('download') || a.dataset.modalOpen || a.dataset.confirm) return false;
    const href = a.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('javascript:')) return false;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin) return false;
    return !(url.pathname === location.pathname && url.search === location.search && url.hash);
  }

  /* ---------- Status tombol saat diproses & cegah kirim ganda ----------
     Tombol pengirim menampilkan spinner + teks data-loading-text, tombol
     kirim lain dinonaktifkan, dan kiriman kedua diabaikan. */
  const pulihkan = [];
  function setLoading(btn, teks) {
    if (!btn || btn.classList.contains('is-loading')) return;
    btn._asli = btn.innerHTML;
    btn.classList.add('is-loading');
    btn.setAttribute('aria-busy', 'true');
    if (teks) {
      const ikon = btn.querySelector('.ico');
      btn.innerHTML = '';
      if (ikon) btn.appendChild(ikon);
      btn.appendChild(document.createTextNode(' ' + teks));
    }
    pulihkan.push(btn);
  }
  function resetLoading() {
    while (pulihkan.length) {
      const b = pulihkan.pop();
      b.classList.remove('is-loading');
      b.removeAttribute('aria-busy');
      if (b._asli !== undefined) b.innerHTML = b._asli;
    }
    $$('form[data-submitting]').forEach(f => delete f.dataset.submitting);
    $$('form[data-confirmed]').forEach(f => delete f.dataset.confirmed);
    $$('[data-kirim-lain]').forEach(b => { b.disabled = false; b.removeAttribute('data-kirim-lain'); });
    lepasPenjaga = false;
    progres(false);
  }

  function initSubmitLock() {
    document.addEventListener('submit', e => {
      const form = e.target;
      if (e.defaultPrevented) return;
      if (form.dataset.submitting) { e.preventDefault(); return; }
      if (!navigator.onLine) {
        e.preventDefault();
        toast('Tidak ada koneksi internet. Periksa jaringan Anda, lalu coba lagi.', 'error');
        return;
      }
      if (form.dataset.noLock !== undefined) return;
      form.dataset.submitting = '1';
      const btn = (e.submitter && form.contains(e.submitter) ? e.submitter : null) || form.querySelector('[type=submit]:not([formaction])');
      // Ditunda agar nilai tombol pengirim tetap ikut terkirim.
      setTimeout(() => {
        setLoading(btn, btn?.dataset.loadingText);
        $$('[type=submit]', form).forEach(b => { if (b !== btn && !b.disabled) { b.disabled = true; b.setAttribute('data-kirim-lain', ''); } });
        progres(true);
      }, 0);
      // Unduhan berkas tidak berpindah halaman: pulihkan tombol.
      if (form.hasAttribute('data-download')) setTimeout(resetLoading, 3500);
    });
    // Kembali via tombol Back (bfcache): jangan biarkan tombol macet.
    window.addEventListener('pageshow', e => { if (e.persisted) resetLoading(); });
  }

  /* ---------- Bilah progres navigasi ---------- */
  let timerProgres;
  function progres(on) {
    const bar = $('.nav-progress');
    if (!bar) return;
    clearTimeout(timerProgres);
    if (on) timerProgres = setTimeout(() => bar.classList.add('is-on'), 120);
    else bar.classList.remove('is-on');
  }
  function initNavProgress() {
    if (!$('.nav-progress')) {
      const bar = document.createElement('div');
      bar.className = 'nav-progress';
      bar.setAttribute('aria-hidden', 'true');
      document.body.appendChild(bar);
    }
    document.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (a && !e.defaultPrevented && tautanPindahHalaman(a, e)) progres(true);
    });
  }

  /* ---------- Toast ----------
     Sukses/info hilang otomatis (jeda saat disorot); galat tetap tampil
     sampai ditutup agar sempat dibaca. */
  const IKON_TOAST = {
    success: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
    error: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    warn: '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
  };
  function pasangToast(a) {
    if (a._siap) return;
    a._siap = true;
    const galat = a.classList.contains('alert-error');
    a.setAttribute('role', galat ? 'alert' : 'status');
    if (!$('.toast-close', a)) {
      const x = document.createElement('button');
      x.type = 'button'; x.className = 'toast-close'; x.setAttribute('aria-label', 'Tutup pemberitahuan');
      x.innerHTML = '<svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
      x.addEventListener('click', () => hapus());
      a.appendChild(x);
    }
    const hapus = () => { a.classList.add('is-leaving'); setTimeout(() => a.remove(), 300); };
    if (galat || a.classList.contains('sync-banner') || a.hasAttribute('data-sticky')) return;
    let sisa = 5200, mulai, t;
    const jalan = () => { mulai = Date.now(); t = setTimeout(hapus, sisa); };
    const jeda = () => { clearTimeout(t); sisa -= Date.now() - mulai; };
    a.addEventListener('mouseenter', jeda); a.addEventListener('mouseleave', jalan);
    a.addEventListener('focusin', jeda); a.addEventListener('focusout', jalan);
    jalan();
  }
  function toast(pesan, jenis = 'success', opsi = {}) {
    let wrap = $('.toast-wrap');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
    const kelas = { success: 'alert-success', error: 'alert-error', info: 'alert-info', warn: 'alert-warn' }[jenis] || 'alert-info';
    const el = document.createElement('div');
    el.className = `alert ${kelas}`;
    if (opsi.id) { $(`#${opsi.id}`)?.remove(); el.id = opsi.id; }
    if (opsi.sticky) el.setAttribute('data-sticky', '');
    el.innerHTML = `<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${IKON_TOAST[jenis] || IKON_TOAST.info}</svg><div class="grow"></div>`;
    $('.grow', el).textContent = pesan;
    wrap.appendChild(el);
    pasangToast(el);
    return el;
  }
  function initToasts() {
    $$('.toast-wrap .alert').forEach(pasangToast);
  }

  /* ---------- Status koneksi ---------- */
  function initOffline() {
    const putus = () => toast('Koneksi internet terputus. Data yang ditampilkan mungkin belum terbaru.', 'warn', { id: 'toast-offline', sticky: true });
    window.addEventListener('offline', putus);
    window.addEventListener('online', () => {
      $('#toast-offline')?.remove();
      toast('Koneksi tersambung kembali.', 'success', { id: 'toast-online' });
    });
    if (!navigator.onLine) putus();
  }

  /* ---------- Unggah foto: maks 3, pratinjau, kompresi otomatis ---------- */
  async function compressImage(file, maxSide = 1600, quality = 0.8) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
    try {
      const bmp = await createImageBitmap(file);
      const scale = Math.min(1, maxSide / Math.max(bmp.width, bmp.height));
      if (scale === 1 && file.size < 700 * 1024) return file;
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(bmp.width * scale);
      canvas.height = Math.round(bmp.height * scale);
      canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
      const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', quality));
      if (!blob || blob.size >= file.size) return file;
      return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
    } catch (_) { return file; }
  }

  function initPhotoInputs() {
    $$('[data-photo-input]').forEach(wrap => {
      const input = $('input[type=file]', wrap);
      const thumbs = $('.thumbs', wrap);
      const zone = $('.upload-zone', wrap);
      const msg = $('[data-photo-msg]', wrap);
      const counter = $('[data-photo-count]', wrap);
      const max = parseInt(wrap.dataset.max || '3', 10);
      let files = [];

      const sync = () => {
        const dt = new DataTransfer();
        files.forEach(f => dt.items.add(f));
        input.files = dt.files;
        thumbs.innerHTML = '';
        files.forEach((f, i) => {
          const d = document.createElement('div');
          d.className = 'thumb';
          const url = URL.createObjectURL(f);
          d.innerHTML = `<img src="${url}" alt="Pratinjau foto ${i + 1}"><small>${(f.size / 1024).toFixed(0)} KB</small><button type="button" aria-label="Hapus foto">✕</button>`;
          $('button', d).addEventListener('click', () => { files.splice(i, 1); sync(); flash(''); });
          thumbs.appendChild(d);
        });
        if (counter) counter.textContent = `${files.length}/${max}`;
        zone.style.display = files.length >= max ? 'none' : '';
      };
      const flash = (t, type = 'err') => { if (!msg) return; msg.textContent = t; msg.className = t ? (type === 'err' ? 'err' : 'hint') : ''; };

      // Input tersembunyi menampung pilihan baru, lalu digabung ke daftar
      // (input asli hanya menyimpan hasil akhir yang dikirim ke server).
      const picker = document.createElement('input');
      picker.type = 'file'; picker.accept = input.accept; picker.multiple = true; picker.hidden = true;
      wrap.appendChild(picker);
      zone.addEventListener('click', () => picker.click());
      zone.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); picker.click(); } });

      picker.addEventListener('change', async () => {
        const baru = Array.from(picker.files);
        picker.value = '';
        let ditolak = 0;
        for (const f of baru) {
          if (files.length >= max) { ditolak++; continue; }
          if (!f.type.startsWith('image/')) { flash('Berkas harus berupa gambar (JPG/PNG/WEBP).'); continue; }
          files.push(await compressImage(f));
        }
        sync();
        if (ditolak) flash(`Maksimal ${max} foto per laporan. ${ditolak} foto tidak ditambahkan.`);
        else flash('Foto dikompresi otomatis sebelum diunggah.', 'hint');
      });
      sync();
    });
  }

  /* ---------- Lokasi berjenjang: gedung → ruangan → aset ---------- */
  function initCascade() {
    $$('[data-cascade]').forEach(form => {
      const g = $('[name=id_gedung]', form), r = $('[name=id_ruangan]', form), a = $('[name=id_aset]', form);
      if (!g || !r) return;
      const kat = () => $('[name=jenis_kerusakan]:checked', form)?.value || '';
      const fill = (sel, items, ph, label, val) => {
        sel.innerHTML = `<option value="">${ph}</option>` + items.map(i => `<option value="${i[val]}">${label(i)}</option>`).join('');
        sel.disabled = items.length === 0;
      };
      const loadRuangan = async (keep) => {
        if (!g.value) { fill(r, [], 'Pilih gedung dahulu', null, ''); r.disabled = true; if (a) { fill(a, [], 'Pilih ruangan dahulu', null, ''); a.disabled = true; } return; }
        r.disabled = true;
        const res = await fetch(`${form.dataset.urlRuangan}?gedung=${g.value}`, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        fill(r, data, data.length ? 'Pilih ruangan' : 'Belum ada ruangan', i => `${i.nama_ruangan} · Lt. ${i.lantai}`, 'id_ruangan');
        if (keep) r.value = keep;
        if (a) await loadAset(form.dataset.oldAset);
      };
      const loadAset = async (keep) => {
        if (!a) return;
        if (!r.value) { fill(a, [], 'Pilih ruangan dahulu', null, ''); a.disabled = true; return; }
        const res = await fetch(`${form.dataset.urlAset}?ruangan=${r.value}&kategori=${kat()}`, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        const kondisi = { baik: '', rusak: ' — sedang rusak', diperiksa: ' — sedang diperiksa' };
        fill(a, data, data.length ? 'Tidak terkait aset tertentu' : 'Tidak ada aset terdaftar', i => `${i.nama_aset} (${i.kode_inventaris})${kondisi[i.kondisi] || ''}`, 'id_aset');
        a.disabled = data.length === 0;
        if (keep) a.value = keep;
      };
      g.addEventListener('change', () => loadRuangan());
      r.addEventListener('change', () => loadAset());
      $$('[name=jenis_kerusakan]', form).forEach(x => x.addEventListener('change', () => { if (r.value) loadAset(a?.value); }));
      if (g.value) loadRuangan(form.dataset.oldRuangan);
    });
  }

  /* ---------- Saran prioritas dari kategori (formulir lapor) ---------- */
  function initPrioritySuggest() {
    const out = $('[data-prioritas-saran]');
    if (!out) return;
    const map = JSON.parse(out.dataset.map || '{}');
    const upd = () => {
      const v = $('[name=jenis_kerusakan]:checked')?.value;
      out.textContent = v ? map[v] : '—';
      out.parentElement.style.display = v ? '' : 'none';
    };
    $$('[name=jenis_kerusakan]').forEach(x => x.addEventListener('change', upd));
    upd();
  }

  /* ---------- Penghitung karakter ---------- */
  function initCounters() {
    $$('[data-maxlength-counter]').forEach(t => {
      const c = document.getElementById(t.dataset.maxlengthCounter);
      const upd = () => { c.textContent = `${t.value.length}/${t.maxLength}`; };
      t.addEventListener('input', upd); upd();
    });
  }

  /* ---------- Formulir progres teknisi: tampilkan isian sesuai status ---------- */
  function initProgressForm() {
    const f = $('[data-progress-form]');
    if (!f) return;
    const upd = () => {
      const s = $('[name=status]:checked', f)?.value;
      $$('[data-show-when]', f).forEach(el => {
        const show = el.dataset.showWhen.split(',').includes(s);
        el.classList.toggle('hidden', !show);
        $$('input,textarea', el).forEach(i => { i.disabled = !show; });
      });
    };
    $$('[name=status]', f).forEach(r => r.addEventListener('change', upd));
    upd();
  }

  /* ---------- Penugasan: target otomatis mengikuti prioritas ---------- */
  function initAssign() {
    $$('[data-assign-form]').forEach(f => {
      const target = $('[name=target_selesai]', f), badge = $('[data-target-badge]', f);
      const map = JSON.parse(f.dataset.jam || '{}'), labels = JSON.parse(f.dataset.label || '{}');
      const pad = n => String(n).padStart(2, '0');
      const upd = () => {
        const p = $('[name=prioritas]:checked', f)?.value;
        if (!p) return;
        const d = new Date(Date.now() + map[p] * 3600 * 1000);
        if (target && !target.dataset.touched) target.value = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        if (badge) badge.textContent = labels[p];
      };
      target?.addEventListener('input', () => { target.dataset.touched = '1'; });
      $$('[name=prioritas]', f).forEach(r => r.addEventListener('change', upd));
      upd();
    });
  }

  /* ---------- Ekspor: hitung cakupan laporan secara langsung ---------- */
  function initExportCount() {
    const f = $('[data-export-form]');
    if (!f) return;
    const out = $('[data-export-info]', f);
    let t;
    const upd = () => {
      clearTimeout(t);
      t = setTimeout(async () => {
        const qs = new URLSearchParams(new FormData(f));
        qs.delete('format');
        try {
          const res = await fetch(`${f.dataset.urlHitung}?${qs}`, { headers: { Accept: 'application/json' } });
          if (!res.ok) { out.textContent = 'Periksa kembali rentang tanggal yang dipilih.'; return; }
          const d = await res.json();
          out.innerHTML = `Rekap mencakup <b>${d.jumlah} laporan</b> pada rentang terpilih, lengkap dengan status dan teknisi (${d.teknisi} teknisi terlibat).`;
        } catch (_) { /* abaikan */ }
      }, 250);
    };
    $$('input,select', f).forEach(i => i.addEventListener('change', upd));
    upd();
  }

  /* ---------- Sinkronisasi antar peran (real-time sederhana) ----------
     Setiap ~10 detik halaman menanyakan versi data ke server. Bila ada
     perubahan dari pengguna/peran lain (laporan baru, status berubah,
     notifikasi masuk): badge menu diperbarui, dan halaman bertanda
     [data-live] dimuat ulang otomatis selama pengguna tidak sedang mengisi
     formulir/membuka dialog; selain itu muncul tombol "Muat ulang". */
  function initSync() {
    const url = document.body.dataset.syncUrl;
    if (!url) return;
    let versi = document.body.dataset.syncV;
    let kotor = false;
    let bannerTampil = false;

    // Pulihkan posisi gulir setelah muat ulang otomatis.
    try {
      const simpan = JSON.parse(sessionStorage.getItem('sinkron-scroll') || 'null');
      if (simpan && simpan.path === location.pathname + location.search) window.scrollTo(0, simpan.y);
      sessionStorage.removeItem('sinkron-scroll');
    } catch (_) { /* abaikan */ }

    document.addEventListener('input', e => { if (e.target.closest('form')) kotor = true; }, true);
    document.addEventListener('change', e => { if (e.target.closest('form') && !e.target.hasAttribute('data-autosubmit')) kotor = true; }, true);

    const sibuk = () => {
      const a = document.activeElement;
      return kotor || !!$('.modal.is-open') || !!$('.sidebar.is-open') ||
        (a && ['INPUT', 'TEXTAREA', 'SELECT'].includes(a.tagName));
    };
    const muatUlang = () => {
      try { sessionStorage.setItem('sinkron-scroll', JSON.stringify({ path: location.pathname + location.search, y: window.scrollY })); } catch (_) {}
      location.reload();
    };
    const banner = () => {
      if (bannerTampil) return;
      bannerTampil = true;
      const wrap = $('.toast-wrap') || document.body;
      const el = document.createElement('div');
      el.className = 'alert alert-info sync-banner';
      el.innerHTML = '<div class="grow">Ada pembaruan data dari pengguna lain.</div><button type="button" class="btn btn-primary btn-sm">Muat ulang</button>';
      $('button', el).addEventListener('click', muatUlang);
      wrap.appendChild(el);
    };
    const setBadge = (jenis, n) => {
      $$(`[data-badge="${jenis}"]`).forEach(el => { el.textContent = n > 99 ? '99+' : n; el.classList.toggle('hidden', !n); });
    };

    const tick = async () => {
      if (document.hidden) return;
      try {
        const res = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (res.status === 401 || res.redirected) return;
        if (!res.ok) return;
        const d = await res.json();
        setBadge('notif', d.notif);
        setBadge('antrian', d.antrian);
        setBadge('tugas', d.tugas);
        $$('[data-notif-dot]').forEach(el => el.classList.toggle('hidden', !d.notif));
        if (d.versi && d.versi !== versi) {
          if ($('[data-live]') && !sibuk()) { muatUlang(); return; }
          versi = d.versi;
          banner();
        }
      } catch (_) { /* offline: coba lagi nanti */ }
    };
    setInterval(tick, 10000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });
  }

  /* ---------- Panel filter ringkas (mobile) ---------- */
  function initFilterPanels() {
    $$('[data-filter-toggle]').forEach(btn => {
      const panel = btn.closest('.filter-bar')?.querySelector('.filter-panel');
      if (!panel) return;
      btn.setAttribute('aria-expanded', panel.classList.contains('is-open') ? 'true' : 'false');
      btn.addEventListener('click', () => {
        const open = panel.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    });
  }

  /* ---------- Filter otomatis kirim ---------- */
  function initAutoSubmit() {
    $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
  }

  document.addEventListener('DOMContentLoaded', () => {
    initDrawer(); initModals(); initConfirm(); initLeaveGuard(); initSubmitLock(); initNavProgress(); initToasts(); initOffline(); initPhotoInputs(); initCascade();
    initPrioritySuggest(); initCounters(); initProgressForm(); initAssign(); initExportCount(); initSync(); initAutoSubmit(); initFilterPanels();
  });

  window.SiFasKam = { openModal, closeModal, konfirmasi, toast, setLoading };
})();
