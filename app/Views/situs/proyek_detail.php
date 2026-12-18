<?php use App\Models\ProyekModel; $foto = ProyekModel::foto($pr, false); $tek = ProyekModel::teknologi($pr); $fitur = ProyekModel::fitur($pr); ?>
<?= $this->extend('situs/layout') ?>
<?php $this->setVar('menu', 'proyek') ?>
<?= $this->section('isi') ?>
<article class="wadah bagian bagian-atas detail-proyek">
  <a class="kembali mono" href="<?= site_url('proyek') ?>"><span aria-hidden="true">←</span> SEMUA PROYEK</a>
  <p class="label-kecil mono"><?= esc(mb_strtoupper(trim(($pr['kategori'] ?? '') . ($pr['tahun'] ? ' · ' . $pr['tahun'] : '') . ' · ' . (ProyekModel::STATUS[$pr['status']] ?? ''), ' ·'))) ?></p>
  <h1 class="judul-raksasa judul-detail" data-huruf aria-label="<?= esc($pr['nama'], 'attr') ?>"><?= huruf(mb_strtoupper($pr['nama'])) ?></h1>
  <?php if ($pr['tagline']): ?><p class="tagline" data-muncul><?= esc($pr['tagline']) ?></p><?php endif ?>
  <div class="tombol-baris" data-muncul>
    <?php if ($pr['url_demo']): ?><a class="tombol" href="<?= esc($pr['url_demo'], 'attr') ?>" target="_blank" rel="noopener">Buka <?= esc(ProyekModel::domain($pr['url_demo'])) ?> <span aria-hidden="true">↗</span></a><?php endif ?>
    <?php if ($pr['url_repo']): ?><a class="tombol tombol-garis" href="<?= esc($pr['url_repo'], 'attr') ?>" target="_blank" rel="noopener">Kode sumber <span aria-hidden="true">↗</span></a><?php endif ?>
  </div>

  <div class="layar" data-muncul style="--warna:<?= esc($pr['warna'] ?: '#4A2C1A', 'attr') ?>">
    <?php if ($foto): ?><img src="<?= esc($foto, 'attr') ?>" alt="<?= esc(ProyekModel::altFoto($pr), 'attr') ?>" width="1600" height="1000"><?php else: ?><span class="nama-besar"><?= esc(mb_strtoupper($pr['nama'])) ?></span><?php endif ?>
  </div>

  <div class="detail-isi">
    <div class="detail-cerita prosa" data-muncul><?= paragraf($pr['deskripsi'] ?? '') ?></div>
    <aside class="detail-samping" data-muncul>
      <?php if ($fitur): ?><h2 class="mono">FITUR UTAMA</h2><ul class="daftar-fitur"><?php foreach ($fitur as $f): ?><li><?= esc($f) ?></li><?php endforeach ?></ul><?php endif ?>
      <?php if ($tek): ?><h2 class="mono">TEKNOLOGI</h2><ul class="tag mono"><?php foreach ($tek as $t): ?><li><?= esc(mb_strtoupper($t)) ?></li><?php endforeach ?></ul><?php endif ?>
    </aside>
  </div>

  <?php if ($artikel): ?>
  <section class="bagian-kecil">
    <h2 class="judul-sedang">ARTIKEL TENTANG <?= esc(mb_strtoupper($pr['nama'])) ?></h2>
    <div class="grid-artikel"><?php foreach ($artikel as $i => $b): ?><?= view('situs/_kartu_artikel', ['b' => $b, 'i' => $i % 3]) ?><?php endforeach ?></div>
  </section>
  <?php endif ?>

  <?php if ($lanjut): ?>
  <a class="proyek-lanjut" href="<?= site_url('proyek/' . $lanjut['slug']) ?>"><span class="mono">PROYEK BERIKUTNYA</span><span class="judul-sedang"><?= esc(mb_strtoupper($lanjut['nama'])) ?> <span aria-hidden="true">→</span></span></a>
  <?php endif ?>
</article>
<?= $this->endSection() ?>

<?= $this->section('jsonld') ?>
<?php
$pemilik = ['@type' => 'Person', 'name' => $p['nama_situs'] ?? null, 'url' => base_url('/')];
echo json_ld([
    '@context'      => 'https://schema.org',
    '@type'         => 'CreativeWork',
    'name'          => $pr['nama'],
    'headline'      => $pr['nama'] . ($pr['tagline'] ? ': ' . $pr['tagline'] : ''),
    'description'   => $deskripsi,
    'url'           => current_url(),
    'image'         => $foto ?: null,
    'creator'       => $pemilik,
    'author'        => $pemilik,
    'dateCreated'   => $pr['tahun'] ? (string) $pr['tahun'] : null,
    'dateModified'  => $pr['updated_at'] ? date('c', strtotime($pr['updated_at'])) : null,
    'keywords'      => $tek ? implode(', ', $tek) : null,
    'genre'         => $pr['kategori'] ?: null,
    'inLanguage'    => 'id',
    'sameAs'        => array_values(array_filter([$pr['url_demo'] ?: null, $pr['url_repo'] ?: null])),
]);
echo json_ld(remah_roti([['Beranda', base_url('/')], ['Proyek', site_url('proyek')], [$pr['nama'], current_url()]]));
?>
<?= $this->endSection() ?>
