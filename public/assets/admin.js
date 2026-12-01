// Dashboard profileku – perilaku kecil di semua halaman
{
  // Modal pengganti alert/confirm/prompt bawaan browser.
  //   await ntModal({pesan, judul, ok, batal, bahaya, isian: {placeholder}})  -> true/false atau teks/null
  //   ntPesan('Teks')  -> pemberitahuan dengan satu tombol OK
  const el = document.createElement('div');
  el.className = 'modal fade nt-dialog'; el.tabIndex = -1; el.setAttribute('aria-hidden', 'true');
  el.innerHTML = `<div class="modal-dialog modal-dialog-centered"><form class="modal-content" novalidate>
    <div class="modal-body d-flex gap-3 align-items-start">
      <span class="nt-dialog-ikon"><i class="bi"></i></span>
      <div class="flex-fill min-w-0"><h2 class="h6 fw-semibold mb-1 nt-dialog-judul"></h2><p class="mb-0 nt-dialog-pesan"></p>
        <input class="form-control mt-3 nt-dialog-isian d-none" autocomplete="off"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-soft nt-dialog-batal" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn nt-dialog-ok">OK</button></div>
  </form></div>`;
  document.body.appendChild(el);
  const m = bootstrap.Modal.getOrCreateInstance(el);
  const $ = s => el.querySelector(s);
  let selesai = null;
  window.ntModal = (o = {}) => new Promise(res => {
    if (selesai) selesai(o.isian ? null : false);
    const isian = $('.nt-dialog-isian');
    const bahaya = o.bahaya ?? /^(hapus|matikan|reset)/i.test(o.pesan || '');
    $('.nt-dialog-judul').textContent = o.judul || (o.info ? 'Informasi' : o.isian ? 'Masukkan data' : bahaya ? 'Yakin?' : 'Konfirmasi');
    $('.nt-dialog-pesan').textContent = o.pesan || '';
    $('.nt-dialog-ikon').className = 'nt-dialog-ikon ' + (o.info ? 'info' : bahaya ? 'bahaya' : '');
    $('.nt-dialog-ikon i').className = 'bi ' + (o.info ? 'bi-info-circle' : bahaya ? 'bi-exclamation-triangle' : o.isian ? 'bi-pencil-square' : 'bi-question-circle');
    $('.nt-dialog-ok').className = 'btn nt-dialog-ok ' + (bahaya && !o.info ? 'btn-danger' : 'btn-primary');
    const kata = ((o.pesan || '').match(/^(hapus|matikan|reset)/i) || [])[1];
    $('.nt-dialog-ok').textContent = o.ok || (o.info ? 'OK' : kata ? 'Ya, ' + kata.toLowerCase() : bahaya ? 'Ya, lanjutkan' : 'Lanjutkan');
    $('.nt-dialog-batal').textContent = o.batal || 'Batal';
    $('.nt-dialog-batal').classList.toggle('d-none', !!o.info);
    isian.classList.toggle('d-none', !o.isian); isian.value = (o.isian && o.isian.nilai) || ''; isian.placeholder = (o.isian && o.isian.placeholder) || '';
    let jawab = o.info ? true : (o.isian ? null : false);
    selesai = v => { selesai = null; res(v); };
    el._ok = () => { jawab = o.isian ? isian.value.trim() : true; m.hide(); };
    el._tutup = () => { if (selesai) selesai(jawab); };
    m.show();
  });
  window.ntPesan = (pesan, judul) => ntModal({pesan, judul, info: true});
  el.querySelector('form').addEventListener('submit', e => { e.preventDefault(); el._ok && el._ok(); });
  el.addEventListener('shown.bs.modal', () => ($('.nt-dialog-isian:not(.d-none)') || $('.nt-dialog-ok')).focus());
  el.addEventListener('hidden.bs.modal', () => el._tutup && el._tutup());

  // Konfirmasi sebelum menghapus: <form data-konfirmasi="Hapus …?">
  document.addEventListener('submit', e => {
    const f = e.target.closest('form[data-konfirmasi]');
    if (!f || f === el.querySelector('form')) return;
    if (f.dataset.dikonfirmasi === '1') { delete f.dataset.dikonfirmasi; return; }
    e.preventDefault(); e.stopImmediatePropagation();
    const tombol = e.submitter;
    ntModal({pesan: f.dataset.konfirmasi, ok: f.dataset.konfirmasiOk}).then(ya => {
      if (!ya) return;
      f.dataset.dikonfirmasi = '1';
      if (f.requestSubmit) f.requestSubmit(tombol && tombol.form === f ? tombol : undefined); else f.submit();
    });
  }, true);

  // Audit trail: kirim nama tombol yang ditekan bersama form
  document.addEventListener('submit', e => {
    if (e.defaultPrevented || (e.target.method || '').toLowerCase() !== 'post') return;
    const b = e.submitter;
    const teks = (b && (b.dataset.tombol || b.getAttribute('aria-label') || b.textContent || b.value || b.title) || e.target.dataset.tombol || '').replace(/\s+/g, ' ').trim();
    if (!teks) return;
    let i = e.target.querySelector('input[name="_tombol"]');
    if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = '_tombol'; e.target.appendChild(i); }
    i.value = teks.slice(0, 80);
  });

  // Penghitung karakter: <textarea data-hitung="nt-c1" maxlength="220">
  document.querySelectorAll('[data-hitung]').forEach(el => {
    const out = document.getElementById(el.dataset.hitung);
    const up = () => { if (out) out.textContent = `${el.value.length} / ${el.maxLength}`; };
    el.addEventListener('input', up); up();
  });

  // Modal edit: tombol dengan data-isi='{"id":1,"nama":"Jawa"}' mengisi form di modal
  document.querySelectorAll('[data-bs-toggle="modal"][data-isi]').forEach(btn => btn.addEventListener('click', () => {
    const modal = document.querySelector(btn.dataset.bsTarget);
    const form = modal.querySelector('form');
    const data = JSON.parse(btn.dataset.isi || '{}');
    form.reset();
    form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),textarea,select,input[name=id]').forEach(i => {
      if (i.name in data) i.value = data[i.name] ?? '';
      else if (i.name === 'id') i.value = '';
    });
    form.querySelectorAll('input[type=checkbox]').forEach(c => { if (c.name in data) c.checked = !!+data[c.name]; });
    form.querySelectorAll('input[type=radio]').forEach(r => { if (r.name in data) r.checked = r.value === String(data[r.name]); });
    const t = modal.querySelector('[data-judul]');
    if (t) t.textContent = data.id ? t.dataset.judulEdit : t.dataset.judul;
    form.querySelectorAll('[data-hitung]').forEach(el => el.dispatchEvent(new Event('input')));
  }));

  // Buka kembali modal yang gagal disimpan (validasi)
  const buka = document.body.dataset.bukaModal;
  if (buka && document.getElementById(buka)) bootstrap.Modal.getOrCreateInstance(document.getElementById(buka)).show();
}
