<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Verifikasi 2 langkah · Dashboard <?= esc($pengaturan['nama_situs'] ?? '') ?></title>
<link rel="icon" href="<?= base_url('favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/admin.css') ?>">
</head>
<body>
<div class="nt-login">
  <div class="art" style="background:#4A2C1A url('<?= base_url('images/avatar-berdiri.webp') ?>') right 8% bottom/auto 78% no-repeat">
    <div class="d-flex align-items-center gap-2 mb-3"><?= view('admin/_logo', ['pengaturan' => $pengaturan]) ?><b class="fs-5"><?= esc($pengaturan['nama_situs'] ?? 'profileku') ?></b></div>
    <h1 class="h2 fw-semibold mb-2">Verifikasi 2 langkah</h1>
    <p class="mb-0 opacity-75">Password Anda benar. Satu langkah lagi untuk memastikan ini memang Anda.</p>
  </div>
  <div class="form-side">
    <form action="<?= site_url('admin/login/2fa') ?>" method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="nt-2fa-ikon mb-3"><i class="bi bi-shield-lock"></i></div>
      <h2 class="h4 fw-semibold mb-1">Masukkan kode</h2>
      <p class="text-muted mb-4">Buka aplikasi <b>Google Authenticator</b> (atau Microsoft Authenticator/Authy) di HP Anda, lalu ketik 6 digit kode untuk <?= esc($pengaturan['nama_situs'] ?? 'dashboard') ?>.</p>
      <?php foreach (['error' => 'danger', 'info' => 'info'] as $k => $t): if ($m = session($k)): ?>
        <div class="alert alert-<?= $t ?> nt-alert py-2" role="alert"><?= esc($m) ?></div>
      <?php endif; endforeach ?>
      <div class="mb-3"><label class="form-label" for="kode">Kode 6 digit</label>
        <input class="form-control form-control-lg text-center nt-kode" id="kode" name="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="9" pattern="[0-9 ]{6,7}|[A-Za-z0-9-]{8,9}" placeholder="123 456" required autofocus></div>
      <button class="btn btn-primary w-100 py-2">Verifikasi</button>
      <details class="small text-muted mt-4">
        <summary>HP hilang atau tidak bisa membuka aplikasi?</summary>
        <p class="mt-2 mb-0">Ketik salah satu <b>kode cadangan</b> (format <code>abcd-2345</code>) yang Anda simpan saat memasang 2FA. Setiap kode hanya bisa dipakai sekali. Kalau kode cadangan juga hilang, minta Pemilik dashboard mereset 2FA akun Anda.</p>
        <button type="button" class="btn btn-link btn-sm px-0" onclick="const k=document.getElementById('kode');k.inputMode='text';k.placeholder='abcd-2345';k.focus()">Pakai kode cadangan</button>
      </details>
      <p class="small text-muted mt-4 mb-0"><a href="<?= site_url('admin/login') ?>"><i class="bi bi-arrow-left"></i> Batal, kembali ke halaman masuk</a></p>
    </form>
  </div>
</div>
</body>
</html>
