<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Masuk · Dashboard <?= esc($pengaturan['nama_situs'] ?? '') ?></title>
<link rel="icon" href="<?= base_url('favicon.svg') ?>" type="image/svg+xml">
<link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
<link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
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
    <h1 class="h2 fw-semibold mb-2">Dashboard konten</h1>
    <p class="mb-0 opacity-75">Kelola profil, proyek, artikel, dan pesan masuk.</p>
  </div>
  <div class="form-side">
    <form action="<?= site_url('admin/login') ?>" method="post">
      <?= csrf_field() ?>
      <h2 class="h4 fw-semibold mb-1">Masuk</h2>
      <p class="text-muted mb-4">Dashboard konten <?= esc($pengaturan['nama_situs'] ?? '') ?>.</p>
      <?php foreach (['error' => 'danger', 'info' => 'info'] as $k => $t): if ($m = session($k)): ?>
        <div class="alert alert-<?= $t ?> nt-alert py-2" role="alert"><?= esc($m) ?></div>
      <?php endif; endforeach ?>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" name="email" type="email" value="<?= esc(old('email', null, false) ?? '') ?>" autocomplete="username" required autofocus></div>
      <div class="mb-4"><label class="form-label" for="password">Password</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div>
      <?php if (! empty($recaptcha)): ?>
      <div class="mb-4"><div class="g-recaptcha" data-sitekey="<?= esc($recaptcha, 'attr') ?>"></div></div>
      <?php endif ?>
      <button class="btn btn-primary w-100 py-2">Masuk</button>
      <p class="small text-muted mt-4 mb-0"><a href="<?= base_url('/') ?>"><i class="bi bi-arrow-left"></i> Kembali ke website</a></p>
    </form>
  </div>
</div>
<?php if (! empty($recaptcha)): ?><script src="https://www.google.com/recaptcha/api.js?hl=id" async defer></script><?php endif ?>
</body>
</html>
