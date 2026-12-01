<?php use App\Libraries\Cadangan; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Backup<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php
$telat = $otomatis && (! $otoTerakhir || $otoTerakhir < time() - 36 * 3600);
$label = ['otomatis' => ['Otomatis', 'text-bg-light'], 'manual' => ['Manual', 'text-bg-primary'], 'sebelum-pulih' => ['Sebelum pemulihan', 'text-bg-warning']];
?>
<div class="nt-page-title"><div><h1>Backup</h1><p>Salinan lengkap website: seluruh database dan semua foto yang di-upload, dalam satu file .zip. Khusus Pemilik.</p></div>
  <form action="<?= site_url('admin/backup/buat') ?>" method="post" class="m-0" id="fBuat"><?= csrf_field() ?><button class="btn btn-primary" id="bBuat"><i class="bi bi-cloud-plus me-1"></i>Buat backup sekarang</button></form></div>

<form class="nt-card mb-3 d-flex flex-wrap align-items-center gap-3" action="<?= site_url('admin/backup/otomatis') ?>" method="post" id="fOto"><?= csrf_field() ?>
  <input type="hidden" name="backup_otomatis" value="<?= $otomatis ? '0' : '1' ?>">
  <span class="nt-stat"><span class="ico <?= $otomatis ? '' : 'orange' ?>"><i class="bi <?= $otomatis ? 'bi-calendar-check' : 'bi-calendar-x' ?>"></i></span></span>
  <div class="flex-fill"><b class="fw-medium d-block">Backup otomatis harian <?= $otomatis ? '<span class="badge text-bg-success fw-medium ms-1">Nyala</span>' : '<span class="badge text-bg-secondary fw-medium ms-1">Mati</span>' ?></b>
    <small class="text-muted"><?= $otomatis ? 'Server membuat backup sendiri setiap malam pukul 02.30 dan menyimpan ' . Cadangan::SIMPAN . ' yang terakhir.' : 'Tidak ada backup otomatis. Data yang terhapus atau rusak hanya bisa dipulihkan dari backup manual.' ?></small></div>
  <div class="form-check form-switch fs-5 m-0" title="Nyalakan / matikan backup otomatis">
    <input class="form-check-input" type="checkbox" role="switch" id="swOto" aria-label="Backup otomatis harian" <?= $otomatis ? 'checked' : '' ?>
      onchange="ntUbahOto(this)""></div>
</form>

<div class="row g-3 mb-3">
  <div class="col-md-6"><div class="nt-card nt-stat h-100"><span class="ico <?= $telat ? 'orange' : '' ?>"><i class="bi <?= $telat ? 'bi-exclamation-triangle' : 'bi-clock-history' ?>"></i></span><div>
    <b class="d-block fw-medium fs-6">Backup otomatis terakhir</b><small class="text-muted"><?= $otoTerakhir ? esc(date('d M Y, H:i', $otoTerakhir)) : 'Belum pernah berjalan' ?><?= $otomatis ? '' : ' · dimatikan' ?></small></div></div></div>
  <div class="col-md-6"><div class="nt-card nt-stat h-100"><span class="ico"><i class="bi bi-archive"></i></span><div>
    <b class="d-block fw-medium fs-6"><?= count($daftar) ?> backup tersimpan</b><small class="text-muted">Total <?= esc(Cadangan::ukuran($totalUkuran)) ?></small></div></div></div>
</div>

<?php if ($telat): ?>
<div class="alert alert-warning d-flex gap-2"><i class="bi bi-exclamation-triangle mt-1"></i><div><b>Backup otomatis belum berjalan dalam 36 jam terakhir.</b> Jalankan ulang skrip <code>setup-vps.sh</code> di server untuk memasang jadwal backup harian (pukul 02.30), atau lihat panduan di bawah.</div></div>
<?php endif ?>

<div class="row g-3">
  <div class="col-xl-8"><div class="nt-card h-100">
    <div class="nt-card-title"><h2>Daftar backup</h2></div>
    <?php if (! $daftar): ?><div class="nt-empty"><i class="bi bi-archive"></i>Belum ada backup. Klik <b>Buat backup sekarang</b>.</div><?php endif ?>
    <?php foreach ($daftar as $b): [$lbl, $cls] = $label[$b['jenis']] ?? [$b['jenis'], 'text-bg-light']; ?>
    <div class="nt-list-item">
      <span class="nt-stat"><span class="ico"><i class="bi bi-file-earmark-zip"></i></span></span>
      <div class="min-w-0"><b class="fw-medium d-block"><?= esc(date('d M Y, H:i', $b['waktu'])) ?> <span class="badge <?= $cls ?> fw-medium ms-1"><?= esc($lbl) ?></span></b>
        <small class="text-muted d-block text-truncate"><?= esc($b['nama']) ?> · <?= esc(Cadangan::ukuran($b['ukuran'])) ?></small></div>
      <div class="ms-auto d-flex gap-1 flex-none">
        <a class="btn btn-soft btn-sm" href="<?= site_url('admin/backup/unduh/' . $b['nama']) ?>"><i class="bi bi-download me-1"></i>Unduh</a>
        <form action="<?= site_url('admin/backup/hapus/' . $b['nama']) ?>" method="post" class="m-0" data-konfirmasi="Hapus backup <?= esc($b['nama'], 'attr') ?>? Tidak bisa dibatalkan."><?= csrf_field() ?><button class="btn btn-soft btn-sm btn-icon" aria-label="Hapus"><i class="bi bi-trash3"></i></button></form>
      </div>
    </div>
    <?php endforeach ?>
  </div></div>

  <div class="col-xl-4"><div class="nt-card h-100">
    <h2 class="nt-section-title"><i class="bi bi-life-preserver text-primary"></i> Cara kerja</h2>
    <ol class="small ps-3 d-flex flex-column gap-2 mb-3">
      <li><b>Otomatis setiap malam pukul 02.30</b> (bisa dimatikan lewat saklar di atas). <?= Cadangan::SIMPAN ?> backup otomatis terakhir disimpan, yang lebih lama dihapus sendiri.</li>
      <li><b>Manual</b> lewat tombol di atas, misalnya sebelum mengubah banyak konten. Backup manual tidak dihapus otomatis.</li>
      <li><b>Simpan di luar server.</b> Backup di server ikut hilang bila VPS rusak. Unduh minimal seminggu sekali ke laptop atau Google Drive.</li>
      <li><b>Memulihkan</b> dilakukan di server dengan perintah <code>php spark backup:pulihkan</code>. Keadaan sebelumnya otomatis dibackup dulu.</li>
    </ol>
    <div class="alert alert-secondary small mb-0"><i class="bi bi-shield-lock me-1"></i>File backup berisi data akun (password terenkripsi). Simpan di tempat yang aman dan jangan dibagikan.</div>
  </div></div>
</div>
<script>
function ntUbahOto(sw) {
  const kirim = () => { const f = sw.form; let t = f.querySelector('[name=_tombol]'); if (!t) { t = document.createElement('input'); t.type = 'hidden'; t.name = '_tombol'; f.appendChild(t); } t.value = sw.checked ? 'Nyalakan backup otomatis' : 'Matikan backup otomatis'; f.submit(); };
  if (sw.checked) return kirim();
  ntModal({judul: 'Matikan backup otomatis?', pesan: 'Server tidak lagi membuat backup setiap malam. Anda harus membuat backup manual sendiri secara berkala.', ok: 'Ya, matikan', bahaya: true})
    .then(ya => ya ? kirim() : (sw.checked = true));
}
document.getElementById('fBuat').addEventListener('submit', () => { const b = document.getElementById('bBuat'); b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Membuat backup…'; });
</script>
<?= $this->endSection() ?>
