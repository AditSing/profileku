<?php use App\Models\BeritaModel; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Artikel<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php $o = static fn (string $k, $d = '') => esc(old($k, null, false) ?? $d, 'attr'); $halaman = true; ?>
<div class="nt-page-title"><div><h1>Artikel</h1><p>Berita aplikasimu, tutorial pemakaian, dan catatan pengembangan. Tiga artikel terbaru tampil di beranda.</p></div>
  <div class="d-flex gap-2">
    <?php if ($halaman): ?><a class="btn btn-soft" href="<?= site_url('artikel') ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Halaman artikel</a><?php endif ?>
    <a class="btn btn-primary" href="<?= site_url('admin/berita/baru') ?>"><i class="bi bi-pencil-square me-1"></i>Tulis artikel</a></div></div>


<div class="row g-3">
  <div class="col-xl-8"><div class="nt-card h-100">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <div class="btn-group btn-group-sm" role="group" aria-label="Saring status">
        <?php foreach (['' => 'Semua', 'terbit' => 'Terbit', 'draf' => 'Draf'] as $k => $l): ?>
        <a class="btn <?= $status === $k ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= site_url('admin/berita') . ($k ? '?status=' . $k : '') ?>"><?= $l ?> <span class="opacity-75">(<?= $k ? (int) ($jumlah[$k] ?? 0) : array_sum(array_map('intval', $jumlah)) ?>)</span></a>
        <?php endforeach ?>
      </div>
      <form class="ms-auto d-flex gap-2" method="get" role="search"><?php if ($status): ?><input type="hidden" name="status" value="<?= esc($status, 'attr') ?>"><?php endif ?>
        <select class="form-select form-select-sm" name="kategori" aria-label="Saring kategori" onchange="this.form.submit()"><option value="">Semua kategori</option><?php foreach ($kategoriList as $k): ?><option <?= $kat === $k ? 'selected' : '' ?>><?= esc($k) ?></option><?php endforeach ?></select>
        <input class="form-control form-control-sm" type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari judul…" aria-label="Cari artikel"></form>
    </div>
    <?php if (! $daftar): ?><div class="nt-empty"><i class="bi bi-newspaper"></i><?= $q ? 'Tidak ada artikel yang cocok.' : 'Belum ada artikel. Klik <b>Tulis artikel</b> untuk mulai.' ?></div><?php endif ?>
    <?php foreach ($daftar as $b): $jadwal = $b['status'] === 'terbit' && strtotime((string) $b['terbit_at']) > time(); ?>
    <div class="nt-list-item align-items-start">
      <?php if ($b['sampul']): ?><img src="<?= base_url('uploads/berita/' . rawurlencode(\App\Libraries\FotoSlide::kecil($b['sampul']))) ?>" alt="" width="88" height="56" class="rounded flex-none" style="object-fit:cover"><?php else: ?><span class="nt-thumb-kosong flex-none" style="width:88px;height:56px"><i class="bi bi-image"></i></span><?php endif ?>
      <div class="min-w-0">
        <a class="fw-medium text-reset text-decoration-none d-block" href="<?= site_url('admin/berita/' . $b['id']) ?>"><?= esc($b['judul']) ?></a>
        <small class="d-block text-truncate"><?= esc($b['ringkasan']) ?></small>
        <div class="d-flex flex-wrap gap-1 mt-1">
          <?php if ($b['kategori']): ?><span class="badge text-bg-light fw-medium"><?= esc($b['kategori']) ?></span><?php endif ?>
          <?php if ($b['status'] === 'draf'): ?><span class="badge text-bg-secondary fw-medium">Draf</span>
          <?php elseif ($jadwal): ?><span class="badge text-bg-info fw-medium">Terjadwal <?= esc(BeritaModel::tanggal($b['terbit_at'])) ?></span>
          <?php else: ?><span class="badge text-bg-success fw-medium">Terbit <?= esc(BeritaModel::tanggal($b['terbit_at'])) ?></span><?php endif ?>
        </div>
      </div>
      <div class="ms-auto d-flex gap-1 flex-none">
        <?php if ($b['status'] === 'terbit' && ! $jadwal && $halaman): ?><a class="btn btn-soft btn-sm btn-icon" href="<?= site_url('artikel/' . $b['slug']) ?>" target="_blank" rel="noopener" aria-label="Lihat di website" title="Lihat di website"><i class="bi bi-eye"></i></a><?php endif ?>
        <a class="btn btn-soft btn-sm btn-icon" href="<?= site_url('admin/berita/' . $b['id']) ?>" aria-label="Edit <?= esc($b['judul'], 'attr') ?>" title="Edit"><i class="bi bi-pencil"></i></a>
<?php if ($b['status'] !== 'terbit' || \App\Libraries\Akses::boleh('terbit_berita')): ?>        <form action="<?= site_url('admin/berita/' . $b['id'] . '/hapus') ?>" method="post" class="m-0" data-konfirmasi="Hapus artikel &quot;<?= esc($b['judul'], 'attr') ?>&quot;? Gambar di dalamnya ikut terhapus."><?= csrf_field() ?><button class="btn btn-soft btn-sm btn-icon" aria-label="Hapus"><i class="bi bi-trash3"></i></button></form><?php endif ?>
      </div>
    </div>
    <?php endforeach ?>
    <?php if ($pager && $pager->getPageCount() > 1): ?><div class="mt-3"><?= $pager->links('default', 'default_full') ?></div><?php endif ?>
  </div></div>

  <div class="col-xl-4"><div class="nt-card h-100">
    <h2 class="nt-section-title"><i class="bi bi-type-h1 text-primary"></i> Teks section &amp; kategori</h2>
    <form action="<?= site_url('admin/berita/teks') ?>" method="post">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="artikel_judul">Judul besar</label><input class="form-control" id="artikel_judul" name="artikel_judul" value="<?= $o('artikel_judul', $pengaturan['artikel_judul'] ?? '') ?>" maxlength="40"><div class="form-text">Tampil dengan huruf raksasa, pakai 1–3 kata.</div></div>
      <div class="mb-3"><label class="form-label" for="artikel_teks">Keterangan <span class="nt-counter" id="cBrT"></span></label><textarea class="form-control" id="artikel_teks" name="artikel_teks" rows="3" maxlength="220" data-hitung="cBrT"><?= $o('artikel_teks', $pengaturan['artikel_teks'] ?? '') ?></textarea></div>
      <div class="mb-3"><label class="form-label" for="kategori_artikel">Kategori <span class="text-muted fw-normal">(satu per baris)</span></label><textarea class="form-control" id="kategori_artikel" name="kategori_artikel" rows="4" maxlength="400"><?= $o('kategori_artikel', $pengaturan['kategori_artikel'] ?? '') ?></textarea><div class="form-text">Menjadi tombol filter di halaman artikel.</div></div>
      <button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Simpan</button>
    </form>
  </div></div>
</div>
<?= $this->endSection() ?>
