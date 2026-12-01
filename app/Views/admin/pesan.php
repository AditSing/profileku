<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Pesan masuk<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<div class="nt-page-title"><div><h1>Pesan masuk</h1><p>Pesan dari form <b>Kontak</b> di website. Balas lewat email pengirim.</p></div></div>
<div class="nt-card">
  <div class="btn-group btn-group-sm mb-3" role="group" aria-label="Saring pesan">
    <a class="btn <?= $filter === 'baru' ? 'btn-outline-primary' : 'btn-primary' ?>" href="<?= site_url('admin/pesan') ?>">Semua</a>
    <a class="btn <?= $filter === 'baru' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= site_url('admin/pesan?f=baru') ?>">Belum dibaca <span class="opacity-75">(<?= (int) $baru ?>)</span></a>
  </div>
  <?php if (! $daftar): ?><div class="nt-empty"><i class="bi bi-inbox"></i><?= $filter === 'baru' ? 'Semua pesan sudah dibaca.' : 'Belum ada pesan.' ?></div><?php endif ?>
  <?php foreach ($daftar as $m): ?>
  <div class="nt-list-item align-items-start">
    <span class="nt-avatar flex-none"><?= esc(mb_strtoupper(mb_substr($m['nama'], 0, 1))) ?></span>
    <a class="min-w-0 text-reset text-decoration-none flex-fill" href="<?= site_url('admin/pesan/' . $m['id']) ?>">
      <b class="<?= $m['dibaca'] ? 'fw-normal' : 'fw-semibold' ?>"><?= esc($m['nama']) ?></b> <small class="text-muted">&lt;<?= esc($m['email']) ?>&gt;</small>
      <?php if (! $m['dibaca']): ?><span class="badge text-bg-warning fw-medium ms-1">Baru</span><?php endif ?>
      <small class="d-block text-truncate text-muted"><?= esc(mb_strimwidth($m['isi'], 0, 140, '…')) ?></small>
      <small class="text-muted"><?= esc(date('d/m/Y H:i', strtotime((string) $m['created_at']))) ?></small>
    </a>
    <form action="<?= site_url('admin/pesan/' . $m['id'] . '/hapus') ?>" method="post" class="m-0 flex-none" data-konfirmasi="Hapus pesan dari <?= esc($m['nama'], 'attr') ?>?"><?= csrf_field() ?><button class="btn btn-soft btn-sm btn-icon" aria-label="Hapus"><i class="bi bi-trash3"></i></button></form>
  </div>
  <?php endforeach ?>
  <?php if ($pager && $pager->getPageCount() > 1): ?><div class="mt-3"><?= $pager->links('default', 'default_full') ?></div><?php endif ?>
</div>
<?= $this->endSection() ?>
