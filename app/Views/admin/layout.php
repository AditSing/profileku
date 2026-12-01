<?php
/**
 * Layout dashboard: sidebar, bar atas, pesan, dan konten halaman.
 * @var string $menu  menu aktif
 * @var array  $pengaturan
 */
$aktif = static fn (string ...$k): string => in_array($menu, $k, true) ? ' active' : '';
$errors = session('errors') ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= esc($this->renderSection('judul')) ?> · Dashboard <?= esc($pengaturan['nama_situs'] ?? '') ?></title>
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
<body data-buka-modal="<?= esc((string) session('modal'), 'attr') ?>">
<div class="nt-app" id="app">
  <aside class="nt-side" aria-label="Menu dashboard">
    <a class="nt-brand text-reset text-decoration-none" href="<?= site_url('admin') ?>">
      <?= view('admin/_logo', ['pengaturan' => $pengaturan]) ?>
      <div><?= esc($pengaturan['nama_situs'] ?? 'profileku') ?><small>Dashboard profil</small></div>
    </a>
    <?php
    // Menu berkategori: grup => [ikon, label, [menu => [ikon, label, url]]]
    $pesanBaru = \App\Libraries\Akses::boleh('pesan') ? model(\App\Models\PesanModel::class)->belumDibaca() : 0;
    $grupMenu = [
        'konten' => ['bi-collection-fill', 'Konten website', [
            'pengaturan' => ['bi-person-badge', 'Profil', 'admin/pengaturan'],
            'proyek'     => ['bi-grid-3x3-gap', 'Proyek', 'admin/proyek'],
            'berita'     => ['bi-journal-richtext', 'Artikel', 'admin/berita'],
            'pesan'      => ['bi-envelope-paper', 'Pesan masuk' . ($pesanBaru ? ' (' . $pesanBaru . ')' : ''), 'admin/pesan'],
        ]],
        'sistem' => ['bi-gear-fill', 'Sistem', [
            'pengguna'   => ['bi-people', 'Akun & peran', 'admin/pengguna'],
            'keamanan'   => ['bi-shield-lock', 'Keamanan & 2FA', 'admin/keamanan'],
            'audit'      => ['bi-journal-text', 'Audit trail', 'admin/audit'],
            'backup'     => ['bi-cloud-arrow-down', 'Backup', 'admin/backup'],
        ]],
    ];
    // Hanya menu yang boleh dibuka peran ini; grup kosong disembunyikan
    foreach ($grupMenu as $gid => &$g) {
        $g[2] = array_filter($g[2], static fn ($m, $k) => \App\Libraries\Akses::bolehRute($k), ARRAY_FILTER_USE_BOTH);
    }
    unset($g);
    $grupMenu = array_filter($grupMenu, static fn ($g) => $g[2] !== []);
    ?>
    <ul class="nt-nav">
      <li><a class="<?= $aktif('dashboard') ?>" href="<?= site_url('admin') ?>"><span class="ico"><i class="bi bi-grid-1x2-fill"></i></span>Dashboard</a></li>
      <?php foreach ($grupMenu as $gid => [$gIkon, $gLabel, $isi]): $adaAktif = isset($isi[$menu]); ?>
      <li class="nt-grup<?= $adaAktif ? ' berisi-aktif' : '' ?>" data-grup="<?= $gid ?>">
        <button class="nt-grup-btn" type="button" aria-expanded="true" aria-controls="grup-<?= $gid ?>">
          <span class="ico"><i class="bi <?= $gIkon ?>"></i></span><span class="flex-fill text-start"><?= esc($gLabel) ?></span>
          <span class="nt-grup-jml"><?= count($isi) ?></span><i class="bi bi-chevron-down nt-grup-panah" aria-hidden="true"></i>
        </button>
        <ul class="nt-sub" id="grup-<?= $gid ?>">
          <?php foreach ($isi as $mid => [$ikon, $label, $url]): ?>
          <li><a class="<?= $aktif($mid) ?>" href="<?= site_url($url) ?>"<?= $menu === $mid ? ' aria-current="page"' : '' ?>><i class="bi <?= $ikon ?>"></i><?= esc($label) ?></a></li>
          <?php endforeach ?>
        </ul>
      </li>
      <?php endforeach ?>
    </ul>
    <div class="nt-side-foot">
      <ul class="nt-nav">
        <li><a href="<?= base_url('/') ?>" target="_blank" rel="noopener"><span class="ico"><i class="bi bi-box-arrow-up-right"></i></span>Lihat website</a></li>
        <li><form action="<?= site_url('admin/logout') ?>" method="post" class="m-0"><?= csrf_field() ?>
          <button class="nt-nav-btn" type="submit"><span class="ico"><i class="bi bi-box-arrow-left"></i></span>Keluar</button></form></li>
      </ul>
    </div>
  </aside>
  <div class="nt-backdrop" onclick="document.getElementById('app').classList.remove('menu-open')"></div>

  <div class="nt-main">
    <header class="nt-top">
      <button class="btn btn-soft btn-icon nt-menu-btn" type="button" aria-label="Buka menu" onclick="document.getElementById('app').classList.toggle('menu-open')"><i class="bi bi-list"></i></button>
      <?php if (\App\Libraries\Akses::boleh('berita')): ?>
      <form class="nt-search" action="<?= site_url('admin/berita') ?>" method="get" role="search">
        <i class="bi bi-search"></i><input class="form-control" type="search" name="q" placeholder="Cari artikel…" aria-label="Cari artikel" value="<?= esc((string) service('request')->getGet('q')) ?>">
      </form>
      <?php else: ?><span class="flex-fill"></span><?php endif ?>
      <?php if ($pesanBaru): ?><a class="nt-chip hide-sm text-reset text-decoration-none" href="<?= site_url('admin/pesan?f=baru') ?>"><span class="dot"><i class="bi bi-envelope-fill"></i></span><?= $pesanBaru ?> pesan baru</a><?php endif ?>
      <a class="nt-user text-reset text-decoration-none" href="<?= site_url('admin/akun') ?>" title="Akun saya">
        <div class="text-end d-none d-sm-block"><b class="d-block" style="font-weight:500"><?= esc($adminNama) ?></b><small class="text-muted"><?= esc($peranSaya['nama'] ?? 'Akun saya') ?></small></div>
        <span class="nt-avatar"><?= esc(mb_strtoupper(mb_substr((string) $adminNama, 0, 1))) ?></span>
      </a>
    </header>

    <main class="nt-content">
      <?php foreach (['ok' => 'success', 'error' => 'danger', 'peringatan' => 'warning', 'info' => 'info'] as $k => $tipe): ?>
        <?php if ($msg = session($k)): ?>
          <div class="alert alert-<?= $tipe ?> alert-dismissible fade show nt-alert" role="alert">
            <i class="bi <?= $tipe === 'success' ? 'bi-check-circle-fill' : 'bi-info-circle-fill' ?> me-1"></i> <?= esc($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        <?php endif ?>
      <?php endforeach ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger nt-alert" role="alert">
          <b><i class="bi bi-exclamation-circle-fill me-1"></i> Data belum tersimpan:</b>
          <ul class="mb-0 mt-1"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul>
        </div>
      <?php endif ?>

      <?= $this->renderSection('konten') ?>
    </main>
  </div>
</div>

<script src="<?= base_url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/admin.js') ?>?v=<?= @filemtime(FCPATH . 'assets/admin.js') ?>"></script>
<?= $this->renderSection('script') ?>
<script>
// Grup menu bisa dibuka/tutup; pilihan diingat di browser. Grup berisi halaman aktif selalu terbuka.
document.querySelectorAll('.nt-grup').forEach(g => {
  const btn = g.querySelector('.nt-grup-btn'), kunci = 'nt-menu-' + g.dataset.grup;
  let tutup = false; try { tutup = localStorage.getItem(kunci) === '0'; } catch (e) {}
  if (g.classList.contains('berisi-aktif')) tutup = false;
  const set = buka => { g.classList.toggle('tutup', !buka); btn.setAttribute('aria-expanded', buka); };
  set(!tutup);
  btn.addEventListener('click', () => { const buka = g.classList.contains('tutup'); set(buka); try { localStorage.setItem(kunci, buka ? '1' : '0'); } catch (e) {} });
});
</script>
</body>
</html>
