<?php
/**
 * Layout website publik.
 * @var array  $p        profil
 * @var string $judulHal
 * @var string $deskripsi
 * @var string $gambarOg
 */
$nama  = $p['nama_situs'] ?? 'profileku';
$aktif = $menu ?? '';
$v     = static fn (string $f) => base_url($f) . '?v=' . @filemtime(FCPATH . $f);
$sosial = array_filter(['GitHub' => $p['github'] ?? '', 'LinkedIn' => $p['linkedin'] ?? '', 'Instagram' => $p['instagram'] ?? '']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($judulHal) ?></title>
<meta name="description" content="<?= esc($deskripsi, 'attr') ?>">
<link rel="canonical" href="<?= esc(current_url(), 'attr') ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= esc($judulHal, 'attr') ?>">
<meta property="og:description" content="<?= esc($deskripsi, 'attr') ?>">
<meta property="og:url" content="<?= esc(current_url(), 'attr') ?>">
<meta property="og:image" content="<?= esc($gambarOg, 'attr') ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#EFE6D8">
<link rel="icon" href="<?= base_url('favicon.svg') ?>" type="image/svg+xml">
<link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
<link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $v('assets/situs.css') ?>">
<script>document.documentElement.classList.add('js');</script>
<?php
// Data terstruktur "Person": membantu Google mengenali pemilik situs dan akun-akunnya
$orang = array_filter([
    '@context' => 'https://schema.org',
    '@type'    => 'Person',
    'name'     => $nama,
    'url'      => base_url('/'),
    'jobTitle' => $p['peran_singkat'] ?? null,
    'description' => $p['meta_deskripsi'] ?? null,
    'image'    => \App\Models\PengaturanModel::ilustrasi($p, 'hero') ?: null,
    'sameAs'   => array_values($sosial) ?: null,
]);
?>
<script type="application/ld+json"><?= json_encode($orang, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?= $this->renderSection('jsonld') ?>
</head>
<body>
<a class="lewati" href="#isi">Langsung ke isi</a>

<header class="nav" id="nav">
  <div class="wadah nav-dalam">
    <a class="logo" href="<?= base_url('/') ?>" aria-label="<?= esc($nama, 'attr') ?>, ke beranda"><?= esc(mb_strtoupper($nama)) ?><span>.</span></a>
    <nav aria-label="Menu utama">
      <ul class="menu">
        <li><a class="mono<?= $aktif === 'proyek' ? ' aktif' : '' ?>" href="<?= site_url('proyek') ?>"<?= $aktif === 'proyek' ? ' aria-current="page"' : '' ?>>Proyek</a></li>
        <li><a class="mono" href="<?= base_url('/') ?>#tentang">Tentang</a></li>
        <?php if ($adaArtikel): ?><li><a class="mono<?= $aktif === 'artikel' ? ' aktif' : '' ?>" href="<?= site_url('artikel') ?>"<?= $aktif === 'artikel' ? ' aria-current="page"' : '' ?>>Artikel</a></li><?php endif ?>
        <li><a class="mono" href="<?= base_url('/') ?>#kontak">Kontak</a></li>
      </ul>
    </nav>
    <?php if ($sosial): ?>
    <ul class="sosial mono">
      <?php foreach ($sosial as $label => $url): ?><li><a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener me"><?= $label ?></a></li><?php endforeach ?>
    </ul>
    <?php endif ?>
  </div>
</header>

<main id="isi">
<?= $this->renderSection('isi') ?>
</main>

<footer class="kaki">
  <div class="wadah kaki-dalam mono">
    <span>© <?= date('Y') ?> <?= esc(mb_strtoupper(preg_replace('#^https?://#', '', rtrim(base_url(), '/')))) ?></span>
    <?php if ($sosial): ?><span class="kaki-sosial"><?php foreach ($sosial as $label => $url): ?><a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endforeach ?></span><?php endif ?>
    <span><?= esc(mb_strtoupper((string) ($p['footer'] ?? ''))) ?></span>
  </div>
</footer>

<script src="<?= $v('assets/situs.js') ?>" defer></script>
<script type="module" src="<?= $v('assets/hero3d.min.js') ?>"></script>
<?= $this->renderSection('script') ?>
</body>
</html>
