<?php
use App\Controllers\Home;
use App\Models\BeritaModel;
/** @var array $b  @var int $i */
$sampul = Home::sampul($b['sampul'] ?? null);
?>
<a class="kartu-artikel" href="<?= site_url('artikel/' . $b['slug']) ?>" data-muncul style="--tunda:<?= (int) $i * 90 ?>ms">
  <?php if ($sampul): ?><img src="<?= esc($sampul, 'attr') ?>" alt="<?= esc('Sampul artikel: ' . $b['judul'], 'attr') ?>" width="800" height="500" loading="lazy"><?php endif ?>
  <span class="label-kecil mono"><?= esc(mb_strtoupper(trim(($b['kategori'] ?? '') . ' · ' . BeritaModel::menitBaca($b['isi'] ?? '') . ' menit', ' ·'))) ?></span>
  <h3><?= esc($b['judul']) ?></h3>
  <p><?= esc(mb_strimwidth((string) ($b['ringkasan'] ?? ''), 0, 150, '…')) ?></p>
  <span class="baca mono">BACA <span aria-hidden="true">→</span></span>
</a>
