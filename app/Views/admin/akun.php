<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Akun saya<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php $wajib = (bool) session('harus_ganti_pw'); $err = session('errors') ?? []; $inv = static fn (string $k) => isset($err[$k]) ? ' is-invalid' : ''; ?>
<div class="nt-page-title"><div><h1>Akun saya</h1><p><?= esc($user['email']) ?></p></div></div>
<form class="row g-3" action="<?= site_url('admin/akun') ?>" method="post" style="max-width:820px">
  <?= csrf_field() ?>
  <div class="col-12"><div class="nt-card">
    <h2 class="nt-section-title"><i class="bi bi-person text-primary"></i> Profil</h2>
    <label class="form-label" for="nama">Nama tampilan</label><input class="form-control<?= $inv('nama') ?>" id="nama" name="nama" value="<?= esc(old('nama', null, false) ?? $user['nama']) ?>" maxlength="80" required>
  </div></div>
  <div class="col-12"><div class="nt-card">
    <h2 class="nt-section-title"><i class="bi bi-shield-lock text-primary"></i> <?= $wajib ? 'Ganti password awal (wajib)' : 'Ganti password' ?></h2>
    <?php if (! $wajib): ?><p class="small text-muted">Kosongkan jika tidak ingin mengganti password.</p><?php endif ?>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="password_lama">Password saat ini</label><input class="form-control<?= $inv('password_lama') ?>" id="password_lama" name="password_lama" type="password" autocomplete="current-password" <?= $wajib ? 'required' : '' ?>></div>
      <div class="col-md-4"><label class="form-label" for="password_baru">Password baru</label><input class="form-control<?= $inv('password_baru') ?>" id="password_baru" name="password_baru" type="password" minlength="10" autocomplete="new-password" <?= $wajib ? 'required' : '' ?>></div>
      <div class="col-md-4"><label class="form-label" for="password_ulang">Ulangi password baru</label><input class="form-control<?= $inv('password_ulang') ?>" id="password_ulang" name="password_ulang" type="password" minlength="10" autocomplete="new-password" <?= $wajib ? 'required' : '' ?>></div>
    </div>
    <div class="form-text mt-2">Minimal 10 karakter.</div>
  </div></div>
  <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary px-4"><i class="bi bi-check2 me-1"></i>Simpan</button></div>
</form>

<?php $kodeBaru = session('kode_cadangan'); ?>
<div class="nt-card mt-3" id="dua" style="max-width:820px">
  <h2 class="nt-section-title"><i class="bi bi-phone-vibrate text-primary"></i> Verifikasi 2 langkah (2FA)
    <?= $user['totp_aktif'] ? '<span class="badge text-bg-success fw-medium ms-1">Aktif</span>' : '<span class="badge text-bg-secondary fw-medium ms-1">Belum aktif</span>' ?>
    <?= $wajib2fa ? '<span class="badge text-bg-warning fw-medium ms-1">Wajib</span>' : '' ?></h2>
  <p class="small text-muted">Setelah password, login meminta kode 6 digit dari aplikasi <b>Google Authenticator</b> di HP Anda (Microsoft Authenticator dan Authy juga bisa). Orang yang tahu password Anda tetap tidak bisa masuk tanpa HP Anda.</p>

  <?php if ($kodeBaru): ?>
  <div class="alert alert-warning">
    <b class="d-block mb-1"><i class="bi bi-key me-1"></i>Simpan 10 kode cadangan ini sekarang</b>
    <p class="small mb-2">Kode ini hanya ditampilkan sekali. Pakai salah satunya untuk login bila HP hilang (setiap kode sekali pakai). Simpan di tempat aman, misalnya dicetak atau di password manager.</p>
    <div class="nt-kode-cadangan" id="kodeCadangan"><?php foreach ($kodeBaru as $k): ?><code><?= esc($k) ?></code><?php endforeach ?></div>
    <button type="button" class="btn btn-soft btn-sm mt-2" onclick="navigator.clipboard.writeText([...document.querySelectorAll('#kodeCadangan code')].map(c=>c.textContent).join('\n')).then(()=>this.textContent='Tersalin')"><i class="bi bi-clipboard me-1"></i>Salin semua</button>
  </div>
  <?php endif ?>

  <?php if ($user['totp_aktif']): ?>
    <p class="mb-3"><i class="bi bi-check-circle-fill text-success me-1"></i>Login akun ini dilindungi 2FA. Sisa kode cadangan: <b><?= (int) $sisaKode ?></b><?= $sisaKode <= 3 ? ' <span class="text-danger small">(hampir habis, buat ulang)</span>' : '' ?></p>
    <div class="row g-3">
      <form class="col-md-6" action="<?= site_url('admin/akun/2fa/cadangan') ?>" method="post"><?= csrf_field() ?>
        <div class="nt-sub-card h-100"><b class="d-block mb-2">Buat ulang kode cadangan</b>
          <label class="form-label small" for="kodeC">Kode dari aplikasi</label>
          <input class="form-control mb-2" id="kodeC" name="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123456" required>
          <button class="btn btn-soft btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Buat kode cadangan baru</button></div></form>
      <?php if (! $wajib2fa): ?>
      <form class="col-md-6" action="<?= site_url('admin/akun/2fa/matikan') ?>" method="post" data-konfirmasi="Matikan 2FA? Akun Anda kembali hanya dilindungi password."><?= csrf_field() ?>
        <div class="nt-sub-card h-100"><b class="d-block mb-2">Matikan 2FA</b>
          <div class="row g-2 mb-2"><div class="col-6"><input class="form-control" name="password" type="password" placeholder="Password" autocomplete="current-password" required></div>
            <div class="col-6"><input class="form-control" name="kode" inputmode="numeric" maxlength="7" placeholder="Kode 2FA" autocomplete="one-time-code" required></div></div>
          <button class="btn btn-outline-danger btn-sm"><i class="bi bi-shield-x me-1"></i>Matikan 2FA</button></div></form>
      <?php else: ?>
      <div class="col-md-6"><div class="nt-sub-card h-100 small text-muted"><i class="bi bi-lock me-1"></i>Pemilik dashboard mewajibkan 2FA untuk akun Anda, jadi tidak bisa dimatikan. Kalau HP hilang, pakai kode cadangan atau minta Pemilik mereset 2FA Anda.</div></div>
      <?php endif ?>
    </div>
  <?php elseif ($setup): ?>
    <div class="row g-4 align-items-start">
      <div class="col-md-5 text-center">
        <div class="nt-qr" id="qr" data-uri="<?= esc($setup['uri'], 'attr') ?>" role="img" aria-label="QR code untuk aplikasi authenticator"></div>
        <small class="text-muted d-block mt-2">Tidak bisa memindai? Ketik kunci ini di aplikasi:</small>
        <code class="nt-kunci-2fa"><?= esc($setup['kunci']) ?></code>
      </div>
      <div class="col-md-7">
        <ol class="small ps-3 d-flex flex-column gap-2">
          <li>Pasang <b>Google Authenticator</b> dari Play Store / App Store.</li>
          <li>Di aplikasi, ketuk <b>+</b> lalu <b>Pindai kode QR</b>, arahkan ke QR di samping.</li>
          <li>Ketik 6 digit kode yang muncul di aplikasi ke kotak di bawah.</li>
        </ol>
        <form action="<?= site_url('admin/akun/2fa/aktifkan') ?>" method="post" class="d-flex gap-2 flex-wrap"><?= csrf_field() ?>
          <input class="form-control nt-kode" style="max-width:180px" name="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123456" aria-label="Kode 6 digit" required autofocus>
          <button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Aktifkan 2FA</button>
        </form>
        <form action="<?= site_url('admin/akun/2fa/batal') ?>" method="post" class="mt-2"><?= csrf_field() ?><button class="btn btn-link btn-sm px-0 text-muted">Batal</button></form>
      </div>
    </div>
    <script src="<?= base_url('assets/vendor/qrcode/qrcode.js') ?>"></script>
    <script>{ const el = document.getElementById('qr'); const q = qrcode(0, 'M'); q.addData(el.dataset.uri); q.make(); el.innerHTML = q.createSvgTag({cellSize: 5, margin: 3, scalable: true}); }</script>
  <?php else: ?>
    <?php if (! $adaKunciEnkripsi): ?><div class="alert alert-secondary small py-2"><i class="bi bi-info-circle me-1"></i>Server belum punya <code>encryption.key</code>, kunci 2FA disimpan tanpa enkripsi tambahan. Jalankan ulang <code>setup-vps.sh</code> untuk membuatnya.</div><?php endif ?>
    <form action="<?= site_url('admin/akun/2fa/mulai') ?>" method="post"><?= csrf_field() ?>
      <button class="btn btn-primary"><i class="bi bi-qr-code me-1"></i>Pasang Google Authenticator</button></form>
  <?php endif ?>
</div>
<?= $this->endSection() ?>
