<?php
use App\Models\ProyekModel;
/** @var array $pr  @var int $i */
$foto = ProyekModel::foto($pr);
$tek  = ProyekModel::teknologi($pr);
?>
<article class="kartu-proyek" data-muncul style="--tunda:<?= (int) $i * 90 ?>ms">
  <a class="kartu-proyek-gambar" href="<?= site_url('proyek/' . $pr['slug']) ?>" style="--warna:<?= esc($pr['warna'] ?: '#4A2C1A', 'attr') ?>" tabindex="-1" aria-hidden="true">
    <?php if ($foto): ?><img src="<?= esc($foto, 'attr') ?>" alt="<?= esc(ProyekModel::altFoto($pr), 'attr') ?>" width="960" height="600" loading="lazy"><?php else: ?>
    <span class="label-kecil mono"><?= esc(mb_strtoupper(trim(($pr['kategori'] ?? '') . ($pr['tahun'] ? ' · ' . $pr['tahun'] : ''), ' ·'))) ?></span>
    <span class="nama-besar"><?= esc(mb_strtoupper($pr['nama'])) ?></span><?php endif ?>
  </a>
  <div class="kartu-proyek-kepala">
    <h3><a href="<?= site_url('proyek/' . $pr['slug']) ?>"><?= esc($pr['nama']) ?></a></h3>
    <span class="status mono status-<?= esc($pr['status'], 'attr') ?>"><?= esc(mb_strtoupper(ProyekModel::STATUS[$pr['status']] ?? $pr['status'])) ?></span>
  </div>
  <?php if ($pr['tagline']): ?><p><?= esc($pr['tagline']) ?></p><?php endif ?>
  <?php if ($tek): ?><ul class="tag mono"><?php foreach (array_slice($tek, 0, 4) as $t): ?><li><?= esc(mb_strtoupper($t)) ?></li><?php endforeach ?></ul><?php endif ?>
  <?php if ($pr['url_demo']): ?><a class="tautan mono" href="<?= esc($pr['url_demo'], 'attr') ?>" target="_blank" rel="noopener"><?= esc(mb_strtoupper(ProyekModel::domain($pr['url_demo']))) ?> ↗</a><?php endif ?>
</article>
