<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Pesan dari <?= esc($m['nama']) ?><?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php $balas = 'mailto:' . rawurlencode($m['email']) . '?subject=' . rawurlencode('Re: pesan di ' . ($pengaturan['nama_situs'] ?? 'website')); ?>
<div class="nt-page-title">
  <div><a class="nt-back" href="<?= site_url('admin/pesan') ?>"><i class="bi bi-arrow-left"></i> Semua pesan</a><h1><?= esc($m['nama']) ?></h1>
    <p><?= esc($m['email']) ?> · <?= esc(date('d/m/Y H:i', strtotime((string) $m['created_at']))) ?></p></div>
  <div class="d-flex gap-2">
    <a class="btn btn-primary" href="<?= esc($balas, 'attr') ?>"><i class="bi bi-reply me-1"></i>Balas via email</a>
    <form action="<?= site_url('admin/pesan/' . $m['id'] . '/belum') ?>" method="post" class="m-0"><?= csrf_field() ?><button class="btn btn-soft"><i class="bi bi-envelope me-1"></i>Tandai belum dibaca</button></form>
    <form action="<?= site_url('admin/pesan/' . $m['id'] . '/hapus') ?>" method="post" class="m-0" data-konfirmasi="Hapus pesan ini?"><?= csrf_field() ?><button class="btn btn-soft" aria-label="Hapus"><i class="bi bi-trash3"></i></button></form>
  </div>
</div>
<div class="nt-card"><div style="white-space:pre-wrap;font-size:1rem;line-height:1.7"><?= esc($m['isi']) ?></div>
  <hr><small class="text-muted">IP <?= esc($m['ip'] ?? '-') ?> · <?= esc(mb_strimwidth((string) $m['user_agent'], 0, 120, '…')) ?></small></div>
<?= $this->endSection() ?>
