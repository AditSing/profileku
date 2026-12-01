// profileku – animasi tipografi & interaksi halaman publik (tanpa dependensi)
(() => {
  const root = document.documentElement;
  const hemat = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));

  // 1. Hero: huruf naik satu per satu setelah halaman siap
  const hero = document.querySelector('.hero.animasi');
  if (hero) requestAnimationFrame(() => setTimeout(() => hero.classList.add('siap'), 60));

  // 2. Muncul saat digulir: judul raksasa (per huruf) dan elemen [data-muncul]
  const target = $$('[data-huruf], [data-muncul]');
  if ('IntersectionObserver' in window && !hemat) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('tampil'); io.unobserve(e.target); }
    }), {rootMargin: '0px 0px -12% 0px', threshold: .12});
    target.forEach(el => io.observe(el));
  } else {
    target.forEach(el => el.classList.add('tampil'));
  }

  // 3. Navigasi: sembunyi saat menggulir turun, muncul saat naik
  const nav = document.getElementById('nav');
  let yLalu = scrollY;

  // 4. Efek berbasis gulir (satu rAF untuk semua)
  const geser = $$('[data-geser]');
  const skala = $$('[data-skala]');
  const isi = $$('[data-isi-gulir]');
  const pita = document.querySelector('.pita');
  const baca = document.querySelector('.garis-baca');
  const artikel = document.querySelector('.isi-artikel');
  let kecepatan = 0, antre = false;

  const progres = el => { // 0 saat elemen masuk dari bawah, 1 saat keluar di atas
    const r = el.getBoundingClientRect();
    return Math.min(1, Math.max(0, (innerHeight - r.top) / (innerHeight + r.height)));
  };

  const gambar = () => {
    antre = false;
    const y = scrollY, dy = y - yLalu;
    if (nav) {
      nav.classList.toggle('gulir-ada', y > 10);
      if (Math.abs(dy) > 6) nav.classList.toggle('sembunyi', dy > 0 && y > 160);
    }
    kecepatan += (dy - kecepatan) * .2;
    yLalu = y;
    if (!hemat) {
      geser.forEach(el => {
        const m = parseFloat(el.dataset.geser) || 1;
        const p = el.closest('.hero') ? Math.min(1, y / innerHeight) : progres(el) - .5;
        el.style.setProperty('--g', (p * m * (el.closest(".hero") ? 120 : 200)).toFixed(1));
      });
      skala.forEach(el => el.style.setProperty('--s', Math.min(1, y / innerHeight).toFixed(3)));
      if (pita) pita.style.setProperty('--miring', Math.max(-10, Math.min(10, kecepatan * .4)).toFixed(2));
    }
    isi.forEach(el => el.style.setProperty('--isi', (Math.min(1, Math.max(0, (progres(el) - .25) / .4)) * 100).toFixed(1) + '%'));
    if (baca && artikel) {
      const r = artikel.getBoundingClientRect();
      baca.style.setProperty('--baca', Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - innerHeight))).toFixed(3));
    }
    // Pita masih bergoyang sebentar setelah berhenti menggulir
    if (Math.abs(kecepatan) > .05) minta();
  };
  const minta = () => { if (!antre) { antre = true; requestAnimationFrame(gambar); } };
  addEventListener('scroll', minta, {passive: true});
  addEventListener('resize', minta);
  minta();

  // 5. Ilustrasi 3D mengikuti kursor (tilt)
  if (!hemat && matchMedia('(pointer: fine)').matches) {
    $$('[data-tilt]').forEach(el => {
      const img = el.querySelector('img');
      const area = el.closest('.hero, .tentang') || el;
      area.addEventListener('pointermove', e => {
        const r = area.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        img.style.setProperty('--ty', (x * 16).toFixed(2));
        img.style.setProperty('--tx', (-y * 10).toFixed(2));
      });
      area.addEventListener('pointerleave', () => { img.style.setProperty('--ty', 0); img.style.setProperty('--tx', 0); });
    });
  }

  // 6. Form kontak: cegah kirim ganda
  const form = document.querySelector('.form-kontak');
  if (form) form.addEventListener('submit', () => {
    const b = form.querySelector('button[type=submit]');
    setTimeout(() => { b.disabled = true; b.firstChild.textContent = 'Mengirim… '; }, 0);
  });
})();
