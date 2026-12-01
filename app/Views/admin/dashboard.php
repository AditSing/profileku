<?php use App\Models\BeritaModel; use App\Models\ProyekModel; use App\Libraries\Akses; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<div class="nt-page-title">
  <div><h1>Halo, <?= esc($adminNama) ?></h1><p>Ringkasan isi website <?= esc($pengaturan['nama_situs'] ?? '') ?>.</p></div>
  <a class="btn btn-primary" href="<?= base_url('/') ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i> Lihat website</a>
</div>

<?php if ($belumDiisi): ?>
<div class="nt-warn mb-4"><i class="bi bi-exclamation-triangle-fill mt-1"></i><div><b>Profil belum lengkap.</b> <?= esc(implode(', ', $belumDiisi)) ?> masih kosong atau berisi contoh. <a href="<?= site_url('admin/pengaturan') ?>">Lengkapi di Profil</a>.</div></div>
<?php endif ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><a class="nt-card nt-stat text-reset text-decoration-none" href="<?= site_url('admin/proyek') ?>"><span class="ico"><i class="bi bi-grid-3x3-gap-fill"></i></span><div><b><?= $jumlahProyek ?></b><span>Proyek tampil</span></div></a></div>
  <div class="col-6 col-xl-3"><a class="nt-card nt-stat text-reset text-decoration-none" href="<?= site_url('admin/berita?status=terbit') ?>"><span class="ico orange"><i class="bi bi-journal-richtext"></i></span><div><b><?= $jumlahTerbit ?></b><span>Artikel terbit</span></div></a></div>
  <div class="col-6 col-xl-3"><a class="nt-card nt-stat text-reset text-decoration-none" href="<?= site_url('admin/berita?status=draf') ?>"><span class="ico"><i class="bi bi-file-earmark-text"></i></span><div><b><?= $jumlahDraf ?></b><span>Draf artikel</span></div></a></div>
  <?php if ($pesanBaru !== null): ?>
  <div class="col-6 col-xl-3"><a class="nt-card nt-stat text-reset text-decoration-none" href="<?= site_url('admin/pesan?f=baru') ?>"><span class="ico orange"><i class="bi bi-envelope-paper-fill"></i></span><div><b><?= $pesanBaru ?></b><span>Pesan belum dibaca</span></div></a></div>
  <?php endif ?>
</div>

<div class="row g-3">
  <div class="col-xl-7">
    <div class="nt-card h-100">
      <div class="nt-card-title"><h2>Proyek</h2><?php if (Akses::boleh('proyek')): ?><a class="btn btn-soft btn-sm" href="<?= site_url('admin/proyek') ?>"><i class="bi bi-pencil me-1"></i>Kelola</a><?php endif ?></div>
      <?php if (! $proyek): ?><div class="nt-empty"><i class="bi bi-grid-3x3-gap"></i>Belum ada proyek.</div><?php endif ?>
      <?php foreach ($proyek as $pr): $f = ProyekModel::foto($pr); ?>
      <div class="nt-list-item<?= $pr['aktif'] ? '' : ' opacity-50' ?>">
        <?php if ($f): ?><img src="<?= esc($f, 'attr') ?>" alt="" width="72" height="45" class="rounded flex-none" style="object-fit:cover"><?php else: ?><span class="flex-none rounded" style="width:72px;height:45px;background:<?= esc($pr['warna'], 'attr') ?>"></span><?php endif ?>
        <div class="min-w-0"><b class="fw-medium d-block"><?= esc($pr['nama']) ?></b><small class="text-muted d-block text-truncate"><?= esc($pr['tagline'] ?? '') ?></small></div>
        <span class="ms-auto badge text-bg-light fw-medium flex-none"><?= esc(ProyekModel::STATUS[$pr['status']] ?? $pr['status']) ?></span>
      </div>
      <?php endforeach ?>
    </div>
  </div>
  <div class="col-xl-5 d-flex flex-column gap-3">
    <?php if ($pesanBaru !== null): ?>
    <div class="nt-card">
      <div class="nt-card-title"><h2>Pesan terbaru</h2><a class="btn btn-soft btn-sm" href="<?= site_url('admin/pesan') ?>">Semua</a></div>
      <?php if (! $pesanTerakhir): ?><div class="nt-empty"><i class="bi bi-inbox"></i>Belum ada pesan dari form kontak.</div><?php endif ?>
      <?php foreach ($pesanTerakhir as $m): ?>
      <a class="nt-list-item text-reset text-decoration-none" href="<?= site_url('admin/pesan/' . $m['id']) ?>">
        <span class="nt-avatar flex-none"><?= esc(mb_strtoupper(mb_substr($m['nama'], 0, 1))) ?></span>
        <div class="min-w-0"><b class="<?= $m['dibaca'] ? 'fw-normal' : 'fw-semibold' ?> d-block"><?= esc($m['nama']) ?><?php if (! $m['dibaca']): ?> <span class="badge text-bg-warning fw-medium">Baru</span><?php endif ?></b><small class="text-muted d-block text-truncate"><?= esc(mb_strimwidth($m['isi'], 0, 90, '…')) ?></small></div>
      </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
    <?php if (Akses::boleh('berita')): ?>
    <div class="nt-card">
      <div class="nt-card-title"><h2>Draf menunggu</h2><a class="btn btn-soft btn-sm" href="<?= site_url('admin/berita/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Tulis</a></div>
      <?php if (! $draf): ?><div class="nt-empty"><i class="bi bi-check2-circle"></i>Tidak ada draf.</div><?php endif ?>
      <?php foreach ($draf as $b): ?>
      <a class="nt-list-item text-reset text-decoration-none" href="<?= site_url('admin/berita/' . $b['id']) ?>"><i class="bi bi-file-earmark-text text-muted"></i><div class="min-w-0"><span class="d-block text-truncate"><?= esc($b['judul']) ?></span><small class="text-muted"><?= esc($b['kategori'] ?? '') ?> · diubah <?= esc(BeritaModel::tanggal($b['updated_at'])) ?></small></div></a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </div>
</div>
<?= $this->endSection() ?>
