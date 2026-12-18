<?php
use App\Controllers\Home;
use App\Models\BeritaModel;
/** @var array $b  @var int $i */
$sampul = Home::sampul($b['sampul'] ?? null);
?>
<a class="kartu-artikel<?= $sampul ? ' kartu-artikel--gambar' : '' ?>" href="<?= site_url('artikel/' . $b['slug']) ?>" data-muncul style="--tunda:<?= (int) $i * 90 ?>ms">
  <?php if ($sampul): ?><img src="<?= esc($sampul, 'attr') ?>" alt="" width="800" height="500" loading="lazy"><?php endif ?>
  <span class="label-kecil mono"><?= esc(mb_strtoupper(trim(($b['kategori'] ?? '') . ' · ' . BeritaModel::menitBaca($b['isi'] ?? '') . ' menit', ' ·'))) ?></span>
  <?php // Bila ada sampul, judul & ringkasan cukup di gambar; teksnya tetap ada untuk pembaca layar dan mesin pencari ?>
  <h3<?= $sampul ? ' class="tak-tampak"' : '' ?>><?= esc($b['judul']) ?></h3>
  <p<?= $sampul ? ' class="tak-tampak"' : '' ?>><?= esc(mb_strimwidth((string) ($b['ringkasan'] ?? ''), 0, 150, '…')) ?></p>
  <span class="baca mono">BACA <span aria-hidden="true">→</span></span>
</a>
