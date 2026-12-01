<?= $this->extend('situs/layout') ?>
<?php $this->setVar('menu', 'artikel') ?>
<?= $this->section('isi') ?>
<section class="wadah bagian bagian-atas">
  <div class="kepala-bagian">
    <h1 class="judul-raksasa" data-huruf data-geser="0.5" aria-label="<?= esc($p['artikel_judul'] ?? 'Artikel', 'attr') ?>"><?= huruf(mb_strtoupper((string) ($p['artikel_judul'] ?? 'Artikel'))) ?></h1>
    <p class="mono kecil"><?= esc(mb_strtoupper((string) ($p['artikel_teks'] ?? ''))) ?></p>
  </div>
  <nav class="filter mono" aria-label="Kategori artikel">
    <a href="<?= site_url('artikel') ?>"<?= $pilih === '' ? ' class="aktif" aria-current="page"' : '' ?>>SEMUA</a>
    <?php foreach ($kategori as $k): ?><a href="<?= site_url('artikel') . '?kategori=' . rawurlencode($k) ?>"<?= $pilih === $k ? ' class="aktif" aria-current="page"' : '' ?>><?= esc(mb_strtoupper($k)) ?></a><?php endforeach ?>
  </nav>
  <?php if (! $daftar): ?><p class="kosong mono">BELUM ADA ARTIKEL<?= $pilih !== '' ? ' DI KATEGORI INI' : '' ?>.</p><?php endif ?>
  <div class="grid-artikel"><?php foreach ($daftar as $i => $b): ?><?= view('situs/_kartu_artikel', ['b' => $b, 'i' => $i % 3]) ?><?php endforeach ?></div>
  <?php if ($pager && $pager->getPageCount() > 1): ?><div class="halaman mono"><?= $pager->links('default', 'default_full') ?></div><?php endif ?>
</section>
<?= $this->endSection() ?>
