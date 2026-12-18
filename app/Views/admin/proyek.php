<?php use App\Models\ProyekModel; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Proyek<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php $o = static fn (string $k, $d = '') => esc(old($k, null, false) ?? $d, 'attr'); ?>
<div class="nt-page-title"><div><h1>Proyek</h1><p>Aplikasi yang sudah kamu buat. Yang bertanda <b>unggulan</b> tampil di beranda, semuanya tampil di halaman <code>/proyek</code>.</p></div>
  <div class="d-flex gap-2">
    <a class="btn btn-soft" href="<?= site_url('proyek') ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Halaman proyek</a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mProyek" data-isi="<?= esc(json_encode(['urutan' => 10, 'status' => 'online', 'warna' => '#4A2C1A', 'tahun' => date('Y'), 'aktif' => 1, 'unggulan' => 1, 'foto_lihat' => '']), 'attr') ?>"><i class="bi bi-plus-lg me-1"></i>Tambah proyek</button></div></div>

<div class="row g-3">
  <div class="col-xl-8"><div class="nt-card h-100">
    <div class="nt-card-title"><h2>Semua proyek <span class="text-muted fw-normal">(<?= count(array_filter($proyek, static fn ($p) => $p['aktif'])) ?> tampil)</span></h2></div>
    <?php if (! $proyek): ?><div class="nt-empty"><i class="bi bi-grid-3x3-gap"></i>Belum ada proyek. Klik <b>Tambah proyek</b>.</div><?php endif ?>
    <?php foreach ($proyek as $pr): $kecil = ProyekModel::foto($pr); ?>
    <div class="nt-list-item align-items-start<?= $pr['aktif'] ? '' : ' opacity-50' ?>">
      <?php if ($kecil): ?><img src="<?= esc($kecil, 'attr') ?>" alt="" width="96" height="60" class="rounded flex-none" style="object-fit:cover"><?php else: ?><span class="flex-none rounded d-grid text-white small fw-semibold" style="width:96px;height:60px;place-items:center;background:<?= esc($pr['warna'], 'attr') ?>"><?= esc(mb_strtoupper(mb_substr($pr['nama'], 0, 2))) ?></span><?php endif ?>
      <div class="min-w-0">
        <b class="fw-medium"><?= esc($pr['nama']) ?></b> <?php if ($pr['kategori']): ?><small class="text-muted">· <?= esc($pr['kategori']) ?></small><?php endif ?>
        <small class="d-block text-truncate text-muted"><?= esc($pr['tagline'] ?? '') ?></small>
        <div class="d-flex flex-wrap gap-1 mt-1">
          <span class="badge <?= $pr['status'] === 'online' ? 'text-bg-success' : 'text-bg-light' ?> fw-medium"><?= esc(ProyekModel::STATUS[$pr['status']] ?? $pr['status']) ?></span>
          <?php if ($pr['unggulan']): ?><span class="badge text-bg-warning fw-medium">Unggulan</span><?php endif ?>
          <?php if (! $pr['aktif']): ?><span class="badge text-bg-secondary fw-medium">Tersembunyi</span><?php endif ?>
          <span class="badge text-bg-light fw-normal text-muted">Urutan <?= (int) $pr['urutan'] ?></span>
        </div>
      </div>
      <div class="ms-auto d-flex gap-1 flex-none">
        <?php if ($pr['aktif']): ?><a class="btn btn-soft btn-sm btn-icon" href="<?= site_url('proyek/' . $pr['slug']) ?>" target="_blank" rel="noopener" aria-label="Lihat di website" title="Lihat di website"><i class="bi bi-box-arrow-up-right"></i></a><?php endif ?>
        <form action="<?= site_url('admin/proyek/' . $pr['id'] . '/aktif') ?>" method="post" class="m-0"><?= csrf_field() ?><button class="btn btn-soft btn-sm btn-icon" aria-label="<?= $pr['aktif'] ? 'Sembunyikan' : 'Tampilkan' ?>" title="<?= $pr['aktif'] ? 'Sembunyikan' : 'Tampilkan' ?>"><i class="bi <?= $pr['aktif'] ? 'bi-eye' : 'bi-eye-slash' ?>"></i></button></form>
        <button class="btn btn-soft btn-sm btn-icon" aria-label="Edit <?= esc($pr['nama'], 'attr') ?>" data-bs-toggle="modal" data-bs-target="#mProyek" data-isi="<?= esc(json_encode(array_intersect_key($pr, array_flip(['id', 'nama', 'slug', 'kategori', 'tagline', 'deskripsi', 'fitur', 'teknologi', 'url_demo', 'url_repo', 'status', 'tahun', 'warna', 'unggulan', 'aktif', 'urutan'])) + ['foto_lihat' => $kecil]), 'attr') ?>"><i class="bi bi-pencil"></i></button>
        <form action="<?= site_url('admin/proyek/' . $pr['id'] . '/hapus') ?>" method="post" class="m-0" data-konfirmasi="Hapus proyek &quot;<?= esc($pr['nama'], 'attr') ?>&quot;? Artikel terkait tidak ikut terhapus."><?= csrf_field() ?><button class="btn btn-soft btn-sm btn-icon" aria-label="Hapus"><i class="bi bi-trash3"></i></button></form>
      </div>
    </div>
    <?php endforeach ?>
  </div></div>

  <div class="col-xl-4"><div class="nt-card h-100">
    <h2 class="nt-section-title"><i class="bi bi-type-h1 text-primary"></i> Teks section</h2>
    <form action="<?= site_url('admin/proyek/teks') ?>" method="post">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="proyek_judul">Judul besar</label><input class="form-control" id="proyek_judul" name="proyek_judul" value="<?= $o('proyek_judul', $pengaturan['proyek_judul'] ?? '') ?>" maxlength="40"><div class="form-text">Tampil dengan huruf raksasa, pakai 1–2 kata.</div></div>
      <div class="mb-3"><label class="form-label" for="proyek_teks">Keterangan <span class="nt-counter" id="cPrT"></span></label><textarea class="form-control" id="proyek_teks" name="proyek_teks" rows="3" maxlength="220" data-hitung="cPrT"><?= $o('proyek_teks', $pengaturan['proyek_teks'] ?? '') ?></textarea></div>
      <button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Simpan teks</button>
    </form>
  </div></div>
</div>

<datalist id="dlKat"><?php foreach (array_unique(array_merge($kategori, ['Web app', 'Mobile', 'Dashboard', 'Travel', 'Toko online'])) as $k): ?><option value="<?= esc($k, 'attr') ?>"><?php endforeach ?></datalist>
<div class="modal fade" id="mProyek" tabindex="-1" aria-labelledby="mProyekT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content" style="border-radius:16px">
  <form action="<?= site_url('admin/proyek/simpan') ?>" method="post" enctype="multipart/form-data" class="d-flex flex-column" style="min-height:0">
    <?= csrf_field() ?><input type="hidden" name="_modal" value="mProyek"><input type="hidden" name="id" value="<?= $o('id') ?>">
    <div class="modal-header border-0 pb-0"><h2 class="modal-title h5 fw-semibold" id="mProyekT" data-judul="Tambah proyek" data-judul-edit="Edit proyek">Proyek</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body"><div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="pNama">Nama aplikasi</label><input class="form-control" id="pNama" name="nama" value="<?= $o('nama') ?>" maxlength="80" required placeholder="Nusantara Trip"></div>
      <div class="col-md-6"><label class="form-label" for="pSlug">Alamat halaman</label><div class="input-group"><span class="input-group-text">/proyek/</span><input class="form-control" id="pSlug" name="slug" value="<?= $o('slug') ?>" maxlength="90" placeholder="otomatis" pattern="[a-z0-9]+(-[a-z0-9]+)*"></div></div>
      <div class="col-md-8"><label class="form-label" for="pTag">Tagline <span class="nt-counter" id="cTg"></span></label><input class="form-control" id="pTag" name="tagline" value="<?= $o('tagline') ?>" maxlength="160" data-hitung="cTg" placeholder="Satu kalimat: apa aplikasinya dan untuk siapa"></div>
      <div class="col-md-4"><label class="form-label" for="pKat">Kategori</label><input class="form-control" id="pKat" name="kategori" value="<?= $o('kategori') ?>" maxlength="40" list="dlKat"></div>
      <div class="col-12"><label class="form-label" for="pDesk">Cerita proyek <span class="text-muted fw-normal">(masalah, solusi, hasil; pisahkan paragraf dengan baris kosong, "## " untuk subjudul, "- " untuk daftar)</span></label><textarea class="form-control" id="pDesk" name="deskripsi" rows="5" maxlength="4000"><?= $o('deskripsi') ?></textarea></div>
      <div class="col-md-6"><label class="form-label" for="pFitur">Fitur utama <span class="text-muted fw-normal">(satu per baris)</span></label><textarea class="form-control" id="pFitur" name="fitur" rows="4" maxlength="1500"><?= $o('fitur') ?></textarea></div>
      <div class="col-md-6"><label class="form-label" for="pTek">Teknologi <span class="text-muted fw-normal">(pisahkan dengan koma)</span></label><textarea class="form-control" id="pTek" name="teknologi" rows="4" maxlength="300" placeholder="CodeIgniter 4, MariaDB, Nginx"><?= $o('teknologi') ?></textarea></div>
      <div class="col-md-6"><label class="form-label" for="pDemo">Link demo / website</label><input class="form-control" id="pDemo" name="url_demo" value="<?= $o('url_demo') ?>" maxlength="300" placeholder="https://…"></div>
      <div class="col-md-6"><label class="form-label" for="pRepo">Link repositori <span class="text-muted fw-normal">(opsional)</span></label><input class="form-control" id="pRepo" name="url_repo" value="<?= $o('url_repo') ?>" maxlength="300" placeholder="https://github.com/…"></div>
      <div class="col-md-4"><label class="form-label" for="pStatus">Status</label><select class="form-select" id="pStatus" name="status"><?php foreach (ProyekModel::STATUS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach ?></select></div>
      <div class="col-md-3"><label class="form-label" for="pTahun">Tahun</label><input class="form-control" id="pTahun" name="tahun" type="number" min="1991" max="2099" value="<?= $o('tahun') ?>"></div>
      <div class="col-md-3"><label class="form-label" for="pWarna">Warna kartu</label><input class="form-control form-control-color w-100" id="pWarna" name="warna" type="color" value="<?= $o('warna', '#4A2C1A') ?>" title="Dipakai bila belum ada screenshot"></div>
      <div class="col-md-2"><label class="form-label" for="pUrut">Urutan</label><input class="form-control" id="pUrut" name="urutan" type="number" min="0" value="<?= $o('urutan', '10') ?>"></div>
      <div class="col-12"><label class="form-label" for="pFoto">Screenshot</label>
        <div class="d-flex gap-3 align-items-start">
          <div id="pFotoNow" class="flex-none" hidden><img src="" alt="Screenshot sekarang" width="120" height="75" class="rounded" style="object-fit:cover;display:block"><label class="form-check small mt-1"><input class="form-check-input" type="checkbox" name="hapus_foto" value="1"> Hapus</label></div>
          <div class="flex-fill"><input class="form-control mb-2" type="file" id="pFoto" name="foto" accept="image/jpeg,image/png,image/webp"><input class="form-control" name="foto_url" value="<?= $o('foto_url') ?>" placeholder="…atau tempel link gambar" aria-label="Link screenshot"><div class="form-text">JPG/PNG/WebP maks. 5 MB, idealnya 1600 × 1000 px. Bagian atas gambar yang dipakai di kartu.</div></div>
        </div></div>
      <div class="col-12 d-flex flex-wrap gap-4">
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="pUng" name="unggulan" value="1" checked><label class="form-check-label" for="pUng">Unggulan (tampil di beranda)</label></div>
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="pAktif" name="aktif" value="1" checked><label class="form-check-label" for="pAktif">Tampil di website</label></div>
      </div>
    </div></div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form>
</div></div></div>
<script>
document.getElementById('mProyek').addEventListener('show.bs.modal', e => {
  const isi = JSON.parse(e.relatedTarget?.dataset.isi || '{}'), box = document.getElementById('pFotoNow');
  box.hidden = !isi.foto_lihat; box.querySelector('img').src = isi.foto_lihat || ''; box.querySelector('input').checked = false;
});
</script>
<?= $this->endSection() ?>
