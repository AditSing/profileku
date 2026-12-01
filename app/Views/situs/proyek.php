<?= $this->extend('situs/layout') ?>
<?php $this->setVar('menu', 'proyek') ?>
<?= $this->section('isi') ?>
<section class="wadah bagian bagian-atas">
  <div class="kepala-bagian">
    <h1 class="judul-raksasa" data-huruf data-geser="-0.5" aria-label="<?= esc($p['proyek_judul'] ?? 'Proyek', 'attr') ?>"><?= huruf(mb_strtoupper((string) ($p['proyek_judul'] ?? 'Proyek'))) ?></h1>
    <p class="mono kecil"><?= esc(mb_strtoupper((string) ($p['proyek_teks'] ?? ''))) ?></p>
  </div>
  <?php if (! $proyek): ?><p class="kosong mono">PROYEK SEDANG DISIAPKAN.</p><?php endif ?>
  <div class="grid-proyek">
    <?php foreach ($proyek as $i => $pr): ?><?= view('situs/_kartu_proyek', ['pr' => $pr, 'i' => $i % 3]) ?><?php endforeach ?>
  </div>
</section>
<?= $this->endSection() ?>
