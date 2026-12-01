<?php use App\Models\PengaturanModel; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Profil<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php
$p = $pengaturan;
$o = static fn (string $k) => esc(old($k, null, false) ?? ($p[$k] ?? ''), 'attr');
$t = static fn (string $k) => esc(old($k, null, false) ?? ($p[$k] ?? ''));
?>
<div class="nt-page-title"><div><h1>Profil</h1><p>Semua teks di halaman depan: hero, tentang aku, keahlian, dan kontak.</p></div>
  <a class="btn btn-soft" href="<?= base_url('/') ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat website</a></div>

<form action="<?= site_url('admin/pengaturan') ?>" method="post">
<?= csrf_field() ?>
<div class="row g-3">
  <div class="col-xl-6 d-flex flex-column gap-3">
    <div class="nt-card">
      <h2 class="nt-section-title"><i class="bi bi-person-badge text-primary"></i> Identitas</h2>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="nama_situs">Nama tampilan</label><input class="form-control" id="nama_situs" name="nama_situs" value="<?= $o('nama_situs') ?>" maxlength="80" required><div class="form-text">Logo teks di menu & judul tab.</div></div>
        <div class="col-md-6"><label class="form-label" for="peran_singkat">Peran singkat</label><input class="form-control" id="peran_singkat" name="peran_singkat" value="<?= $o('peran_singkat') ?>" maxlength="80" placeholder="Full-stack developer"></div>
        <div class="col-12"><label class="form-label" for="meta_deskripsi">Deskripsi untuk Google <span class="nt-counter" id="cMeta"></span></label><textarea class="form-control" id="meta_deskripsi" name="meta_deskripsi" rows="2" maxlength="200" data-hitung="cMeta"><?= $t('meta_deskripsi') ?></textarea></div>
      </div>
    </div>

    <div class="nt-card">
      <h2 class="nt-section-title"><i class="bi bi-type-bold text-primary"></i> Hero (bagian paling atas)</h2>
      <div class="row g-3">
        <div class="col-12"><label class="form-label" for="hero_sapaan">Sapaan</label><input class="form-control" id="hero_sapaan" name="hero_sapaan" value="<?= $o('hero_sapaan') ?>" maxlength="80" placeholder="Hai, aku Singgi"></div>
        <div class="col-4"><label class="form-label" for="hero_kata1">Kata besar 1</label><input class="form-control" id="hero_kata1" name="hero_kata1" value="<?= $o('hero_kata1') ?>" maxlength="14"></div>
        <div class="col-4"><label class="form-label" for="hero_kata2">Kata besar 2</label><input class="form-control" id="hero_kata2" name="hero_kata2" value="<?= $o('hero_kata2') ?>" maxlength="14"></div>
        <div class="col-4"><label class="form-label" for="hero_kata3">Kata besar 3</label><input class="form-control" id="hero_kata3" name="hero_kata3" value="<?= $o('hero_kata3') ?>" maxlength="14"></div>
        <div class="col-12 form-text mt-1">Kata 1 dan 2 mengapit ilustrasi di baris atas, kata 3 melintang di depannya. Pakai kata pendek (maks. 14 huruf).</div>
        <div class="col-12"><label class="form-label" for="hero_teks">Teks pendek <span class="nt-counter" id="cHero"></span></label><textarea class="form-control" id="hero_teks" name="hero_teks" rows="2" maxlength="220" data-hitung="cHero"><?= $t('hero_teks') ?></textarea></div>
      </div>
    </div>

    <div class="nt-card">
      <h2 class="nt-section-title"><i class="bi bi-person-heart text-primary"></i> Tentang aku</h2>
      <div class="mb-3"><label class="form-label" for="tentang_judul">Judul</label><input class="form-control" id="tentang_judul" name="tentang_judul" value="<?= $o('tentang_judul') ?>" maxlength="80"></div>
      <div class="mb-3"><label class="form-label" for="bio">Bio <span class="nt-counter" id="cBio"></span></label><textarea class="form-control" id="bio" name="bio" rows="5" maxlength="1500" data-hitung="cBio"><?= $t('bio') ?></textarea></div>
      <div><label class="form-label" for="keahlian">Keahlian <span class="text-muted fw-normal">(satu per baris)</span></label><textarea class="form-control" id="keahlian" name="keahlian" rows="5" maxlength="600"><?= $t('keahlian') ?></textarea><div class="form-text">Tampil sebagai chip dan pita berjalan.</div></div>
    </div>
  </div>

  <div class="col-xl-6 d-flex flex-column gap-3">
    <div class="nt-card">
      <h2 class="nt-section-title"><i class="bi bi-envelope-at text-primary"></i> Kontak &amp; media sosial</h2>
      <div class="row g-3">
        <div class="col-6"><label class="form-label" for="kontak_judul1">Judul kontak 1</label><input class="form-control" id="kontak_judul1" name="kontak_judul1" value="<?= $o('kontak_judul1') ?>" maxlength="30" placeholder="Punya ide?"></div>
        <div class="col-6"><label class="form-label" for="kontak_judul2">Judul kontak 2</label><input class="form-control" id="kontak_judul2" name="kontak_judul2" value="<?= $o('kontak_judul2') ?>" maxlength="30" placeholder="Ceritakan"></div>
        <div class="col-12"><label class="form-label" for="kontak_teks">Teks kontak</label><textarea class="form-control" id="kontak_teks" name="kontak_teks" rows="2" maxlength="220"><?= $t('kontak_teks') ?></textarea></div>
        <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="<?= $o('email') ?>" maxlength="120" placeholder="kamu@contoh.com"><?php if (PengaturanModel::belumDiisi($p['email'] ?? '')): ?><div class="form-text text-warning-emphasis">Masih contoh: ganti dengan email aslimu.</div><?php endif ?></div>
        <div class="col-md-6"><label class="form-label" for="whatsapp">WhatsApp <span class="text-muted fw-normal">(opsional)</span></label><input class="form-control" id="whatsapp" name="whatsapp" value="<?= $o('whatsapp') ?>" maxlength="20" placeholder="6281234567890" inputmode="numeric"></div>
        <div class="col-md-4"><label class="form-label" for="github">GitHub</label><input class="form-control" id="github" name="github" value="<?= $o('github') ?>" maxlength="200" placeholder="https://github.com/…"></div>
        <div class="col-md-4"><label class="form-label" for="linkedin">LinkedIn</label><input class="form-control" id="linkedin" name="linkedin" value="<?= $o('linkedin') ?>" maxlength="200" placeholder="https://linkedin.com/in/…"></div>
        <div class="col-md-4"><label class="form-label" for="instagram">Instagram</label><input class="form-control" id="instagram" name="instagram" value="<?= $o('instagram') ?>" maxlength="200" placeholder="https://instagram.com/…"></div>
        <div class="col-12"><label class="form-label" for="footer">Footer</label><input class="form-control" id="footer" name="footer" value="<?= $o('footer') ?>" maxlength="120"></div>
      </div>
    </div>
    <div class="nt-card position-sticky" style="top:16px;z-index:2"><button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Simpan profil</button></div>
  </div>
</div>
</form>

<div class="nt-card mt-3" id="ilustrasi">
  <h2 class="nt-section-title"><i class="bi bi-badge-3d text-primary"></i> Ilustrasi 3D</h2>
  <p class="text-muted small">Gunakan PNG atau WebP <b>berlatar transparan</b>, maks. 6 MB. Ilustrasi hero sebaiknya pose berdiri setengah badan; ilustrasi Tentang aku boleh seluruh badan.</p>
  <div class="row g-3">
    <?php foreach (['hero' => 'Hero', 'tentang' => 'Tentang aku'] as $j => $label): ?>
    <div class="col-md-6"><div class="d-flex gap-3 align-items-start p-3 rounded" style="background:var(--nt-soft)">
      <img src="<?= esc(PengaturanModel::ilustrasi($p, $j), 'attr') ?>" alt="Ilustrasi <?= esc($label, 'attr') ?> sekarang" height="150" style="width:auto;max-width:140px;object-fit:contain;background:#EFE6D8;border-radius:12px" class="flex-none">
      <div class="flex-fill">
        <b class="d-block mb-2"><?= $label ?></b>
        <form action="<?= site_url('admin/pengaturan/ilustrasi') ?>" method="post" enctype="multipart/form-data" class="mb-2"><?= csrf_field() ?><input type="hidden" name="jenis" value="<?= $j ?>">
          <input class="form-control form-control-sm mb-2" type="file" name="gambar" accept="image/png,image/webp" required aria-label="Pilih ilustrasi <?= esc($label, 'attr') ?>">
          <button class="btn btn-primary btn-sm"><i class="bi bi-upload me-1"></i>Ganti</button></form>
        <?php if (! empty($p['foto_' . $j])): ?>
        <form action="<?= site_url('admin/pengaturan/ilustrasi') ?>" method="post" data-konfirmasi="Kembalikan ke ilustrasi bawaan?"><?= csrf_field() ?><input type="hidden" name="jenis" value="<?= $j ?>"><input type="hidden" name="bawaan" value="1"><button class="btn btn-soft btn-sm">Pakai gambar bawaan</button></form>
        <?php endif ?>
      </div>
    </div></div>
    <?php endforeach ?>
  </div>
</div>
<?= $this->endSection() ?>
