<?php use App\Controllers\Home; use App\Models\BeritaModel; $sampul = Home::sampul($b['sampul'], false); ?>
<?= $this->extend('situs/layout') ?>
<?php $this->setVar('menu', 'artikel') ?>
<?= $this->section('isi') ?>
<div class="garis-baca" aria-hidden="true"></div>
<article class="wadah bagian bagian-atas baca">
  <a class="kembali mono" href="<?= site_url('artikel') ?>"><span aria-hidden="true">←</span> SEMUA ARTIKEL</a>
  <p class="label-kecil mono"><?= esc(mb_strtoupper(trim(($b['kategori'] ?? '') . ' · ' . BeritaModel::tanggal($b['terbit_at']) . ' · ' . BeritaModel::menitBaca($b['isi']) . ' menit baca', ' ·'))) ?></p>
  <h1 class="judul-baca" data-muncul><?= esc($b['judul']) ?></h1>
  <?php if ($b['ringkasan']): ?><p class="tagline" data-muncul><?= esc($b['ringkasan']) ?></p><?php endif ?>
  <?php if ($sampul): ?><img class="sampul-baca" src="<?= esc($sampul, 'attr') ?>" alt="<?= esc('Sampul artikel: ' . $b['judul'], 'attr') ?>" width="1600" height="1000" data-muncul><?php endif ?>
  <div class="prosa isi-artikel"><?= \App\Libraries\BersihHtml::bersihkan((string) $b['isi']) ?></div>
  <?php if ($pr): ?>
  <a class="proyek-lanjut" href="<?= site_url('proyek/' . $pr['slug']) ?>"><span class="mono">PROYEK TERKAIT</span><span class="judul-sedang"><?= esc(mb_strtoupper($pr['nama'])) ?> <span aria-hidden="true">→</span></span></a>
  <?php endif ?>
</article>
<?php if ($lain): ?>
<section class="wadah bagian-kecil">
  <h2 class="judul-sedang">BACA JUGA</h2>
  <div class="grid-artikel"><?php foreach ($lain as $i => $x): ?><?= view('situs/_kartu_artikel', ['b' => $x, 'i' => $i]) ?><?php endforeach ?></div>
</section>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('jsonld') ?>
<?php
$penulis = ['@type' => 'Person', 'name' => $p['nama_situs'] ?? null, 'url' => base_url('/')];
echo json_ld([
    '@context'         => 'https://schema.org',
    '@type'            => 'BlogPosting',
    'headline'         => mb_strimwidth((string) $b['judul'], 0, 110, '…'),
    'description'      => $deskripsi,
    'url'              => current_url(),
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => current_url()],
    'image'            => $sampul ?: null,
    'datePublished'    => $b['terbit_at'] ? date('c', strtotime($b['terbit_at'])) : null,
    'dateModified'     => ! empty($b['updated_at']) ? date('c', strtotime($b['updated_at'])) : null,
    'author'           => $penulis,
    'publisher'        => $penulis,
    'articleSection'   => $b['kategori'] ?: null,
    'wordCount'        => str_word_count(strip_tags((string) $b['isi'])),
    'inLanguage'       => 'id',
]);
echo json_ld(remah_roti([['Beranda', base_url('/')], ['Artikel', site_url('artikel')], [$b['judul'], current_url()]]));
?>
<?= $this->endSection() ?>
