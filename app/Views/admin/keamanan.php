<?php use App\Controllers\Admin\Keamanan; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Keamanan login<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php
$jml2fa   = count(array_filter($users, static fn ($u) => $u['totp_aktif'] && $u['aktif']));
$jmlAktif = count(array_filter($users, static fn ($u) => $u['aktif']));
$rcAktif  = ! empty($p['recaptcha_aktif']);
?>
<div class="nt-page-title"><div><h1>Keamanan login</h1><p>Verifikasi 2 langkah (Google Authenticator) dan reCAPTCHA di halaman login. Khusus Pemilik.</p></div>
  <a class="btn btn-soft" href="<?= site_url('admin/audit') ?>"><i class="bi bi-journal-text me-1"></i>Lihat audit trail</a></div>

<div class="row g-3">
  <div class="col-xl-6"><div class="nt-card h-100" id="dua">
    <h2 class="nt-section-title"><i class="bi bi-phone-vibrate text-primary"></i> Verifikasi 2 langkah (2FA)</h2>
    <p class="small text-muted">Login meminta kode 6 digit dari <b>Google Authenticator</b> setelah password. Tiap anggota memasangnya sendiri di <a href="<?= site_url('admin/akun') ?>#dua">Akun saya</a>.</p>
    <form action="<?= site_url('admin/keamanan/2fa') ?>" method="post"><?= csrf_field() ?>
      <div class="d-flex flex-column gap-2 mb-3">
      <?php foreach (Keamanan::WAJIB as $k => [$label, $ket]): ?>
        <label class="nt-sub-card d-flex gap-2 align-items-start" style="cursor:pointer">
          <input class="form-check-input mt-1" type="radio" name="wajib_2fa" value="<?= $k ?>" <?= ($p['wajib_2fa'] ?? 'tidak') === $k ? 'checked' : '' ?>>
          <span><b class="fw-medium d-block"><?= esc($label) ?></b><small class="text-muted"><?= esc($ket) ?></small></span>
        </label>
      <?php endforeach ?>
      </div>
      <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan aturan 2FA</button>
    </form>
    <hr>
    <div class="d-flex justify-content-between align-items-center mb-2"><b class="fw-medium">Status tim</b><span class="small text-muted"><?= $jml2fa ?> dari <?= $jmlAktif ?> akun aktif memakai 2FA</span></div>
    <ul class="list-unstyled small mb-2">
      <?php foreach ($users as $u): if (! $u['aktif']) { continue; } ?>
      <li class="d-flex justify-content-between py-1 border-bottom"><span><?= esc($u['nama']) ?> <span class="text-muted">· <?= esc($u['email']) ?></span></span>
        <?= $u['totp_aktif'] ? '<span class="text-success"><i class="bi bi-shield-check"></i> 2FA</span>' : '<span class="text-muted">Belum</span>' ?></li>
      <?php endforeach ?>
    </ul>
    <p class="small text-muted mb-0">Anggota yang kehilangan HP dan kode cadangan bisa direset dari <a href="<?= site_url('admin/pengguna') ?>">Tim, akun &amp; peran</a>.<?= $kunciEnkripsi ? '' : ' <span class="text-warning-emphasis">Server belum punya <code>encryption.key</code>; jalankan ulang setup-vps.sh agar kunci 2FA tersimpan terenkripsi.</span>' ?></p>
  </div></div>

  <div class="col-xl-6"><div class="nt-card h-100" id="recaptcha">
    <h2 class="nt-section-title"><i class="bi bi-robot text-primary"></i> Google reCAPTCHA
      <?= $rcAktif ? '<span class="badge text-bg-success fw-medium ms-1">Aktif</span>' : '<span class="badge text-bg-secondary fw-medium ms-1">Nonaktif</span>' ?></h2>
    <p class="small text-muted">Menampilkan kotak <b>"Saya bukan robot"</b> di halaman login untuk menahan bot penebak password.</p>
    <ol class="small ps-3 mb-3">
      <li>Buka <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">google.com/recaptcha/admin</a>, login dengan akun Google.</li>
      <li>Pilih tipe <b>reCAPTCHA v2 → "Saya bukan robot"</b>, isi domain <code><?= esc(parse_url(base_url(), PHP_URL_HOST) ?: 'domainanda.com') ?></code>.</li>
      <li>Salin <b>Site key</b> dan <b>Secret key</b> ke form di bawah, simpan, lalu uji.</li>
    </ol>
    <form action="<?= site_url('admin/keamanan/recaptcha') ?>" method="post" class="mb-3" autocomplete="off"><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <div class="mb-2"><label class="form-label small" for="rcSite">Site key</label>
        <input class="form-control" id="rcSite" name="recaptcha_site" value="<?= esc(old('recaptcha_site', null, false) ?? ($p['recaptcha_site'] ?? ''), 'attr') ?>" maxlength="100" spellcheck="false" required></div>
      <div class="mb-2"><label class="form-label small" for="rcSecret">Secret key</label>
        <input class="form-control" id="rcSecret" name="recaptcha_secret" type="password" maxlength="100" spellcheck="false" autocomplete="off" placeholder="<?= $secretAda ? '•••••••• tersimpan (kosongkan bila tidak diganti)' : 'Tempel secret key' ?>" <?= $secretAda ? '' : 'required' ?>></div>
      <button class="btn btn-soft"><i class="bi bi-save me-1"></i>Simpan kunci</button>
      <span class="small text-muted ms-2">Menyimpan kunci membuat reCAPTCHA nonaktif sampai lolos uji.</span>
    </form>

    <?php if (! empty($p['recaptcha_site']) && $secretAda): ?>
      <?php if (! $rcAktif): ?>
      <form action="<?= site_url('admin/keamanan/recaptcha') ?>" method="post" class="nt-sub-card"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="aktifkan">
        <b class="fw-medium d-block mb-2">Uji &amp; aktifkan</b>
        <p class="small text-muted">Centang kotak di bawah. Kalau kuncinya benar, reCAPTCHA langsung aktif di halaman login. Ini mencegah Anda terkunci karena salah kunci.</p>
        <div class="g-recaptcha mb-2" data-sitekey="<?= esc($p['recaptcha_site'], 'attr') ?>"></div>
        <button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Uji &amp; aktifkan</button>
      </form>
      <script src="https://www.google.com/recaptcha/api.js?hl=id" async defer></script>
      <?php else: ?>
      <form action="<?= site_url('admin/keamanan/recaptcha') ?>" method="post" data-konfirmasi="Matikan reCAPTCHA di halaman login?"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="matikan">
        <button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Matikan reCAPTCHA</button></form>
      <?php endif ?>
    <?php endif ?>
    <p class="small text-muted mt-3 mb-0"><i class="bi bi-life-preserver me-1"></i>Terkunci karena reCAPTCHA bermasalah? Di server jalankan <code>php spark keamanan:darurat --recaptcha-mati</code>.</p>
  </div></div>
</div>
<?= $this->endSection() ?>
