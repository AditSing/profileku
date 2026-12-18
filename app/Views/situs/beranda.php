<?php
use App\Controllers\Home;
use App\Models\BeritaModel;
use App\Models\PengaturanModel;
use App\Models\ProyekModel;

$k1 = (string) ($p['hero_kata1'] ?? '');
$k2 = (string) ($p['hero_kata2'] ?? '');
$k3 = (string) ($p['hero_kata3'] ?? '');
$kontakOk    = session('kontak_ok');
$kontakError = session('kontak_error') ?? [];
?>
<?= $this->extend('situs/layout') ?>
<?= $this->section('isi') ?>

<!-- ============ HERO ============ -->
<section class="wadah">
  <div class="hero animasi" data-3d="hero">
    <div class="scene3d" aria-hidden="true"></div>
    <div class="kubus-css" aria-hidden="true"><i style="--x:21%;--y:44%;--s:84px;--r:-14deg"></i><i style="--x:31%;--y:56%;--s:46px;--r:22deg;--d:-1.5s"></i><i style="--x:66%;--y:48%;--s:64px;--r:12deg;--d:-3s"></i></div>

    <p class="hero-sapa mono"><?= esc(mb_strtoupper((string) ($p['hero_sapaan'] ?? ''))) ?></p>
    <h1 class="hero-judul">
      <?php // Teks utuh untuk Google & pembaca layar; huruf-huruf animasi di bawahnya aria-hidden ?>
      <span class="teks-sr"><?= esc(trim(($p['nama_situs'] ?? '') . ', ' . trim($k1 . ' ' . $k2 . ' ' . $k3), ', ')) ?></span>
      <span class="kata kata-kiri" data-geser="-1"><?= huruf(mb_strtoupper($k1)) ?></span><span class="kata kata-kanan" data-geser="1"><?= huruf(mb_strtoupper($k2), mb_strlen($k1)) ?></span>
    </h1>
    <div class="panggung">
      <div class="figur" data-tilt>
        <img src="<?= esc(PengaturanModel::ilustrasi($p, 'hero'), 'attr') ?>" alt="Ilustrasi 3D <?= esc($p['nama_situs'] ?? '', 'attr') ?>" width="404" height="671" fetchpriority="high">
      </div>
      <span class="kata kata-depan" aria-hidden="true" data-skala><?= huruf(mb_strtoupper($k3), mb_strlen($k1 . $k2)) ?></span>
      <span class="kode-3d" aria-hidden="true">&lt;/&gt;</span>
    </div>

    <div class="hero-aksi">
      <p class="mono"><?= esc(mb_strtoupper((string) ($p['hero_teks'] ?? ''))) ?></p>
      <div class="tombol-baris">
        <a class="tombol" href="#proyek">Lihat proyek <span aria-hidden="true">→</span></a>
        <a class="tombol tombol-garis" href="#kontak">Hubungi</a>
      </div>
    </div>
    <span class="gulir mono" aria-hidden="true">GULIR</span>
  </div>
</section>

<?php if ($keahlian): ?>
<!-- ============ PITA KEAHLIAN ============ -->
<div class="pita" aria-label="Keahlian: <?= esc(implode(', ', $keahlian), 'attr') ?>">
  <div class="pita-jalan" aria-hidden="true">
    <?php for ($u = 0; $u < 4; $u++): foreach ($keahlian as $k): ?><span><?= esc(mb_strtoupper($k)) ?></span><b>✦</b><?php endforeach; endfor ?>
  </div>
</div>
<?php endif ?>

<!-- ============ PROYEK ============ -->
<section class="wadah bagian" id="proyek">
  <div class="kepala-bagian">
    <h2 class="judul-raksasa" data-huruf data-geser="-0.6" aria-label="<?= esc($p['proyek_judul'] ?? 'Karyaku', 'attr') ?>"><?= huruf(mb_strtoupper((string) ($p['proyek_judul'] ?? 'Karyaku'))) ?></h2>
    <p class="mono kecil"><?= esc(mb_strtoupper((string) ($p['proyek_teks'] ?? ''))) ?></p>
  </div>
  <?php if (! $proyek): ?>
  <p class="kosong mono">PROYEK SEDANG DISIAPKAN.</p>
  <?php else: ?>
  <div class="grid-proyek">
    <?php foreach ($proyek as $i => $pr): ?>
    <?= view('situs/_kartu_proyek', ['pr' => $pr, 'i' => $i]) ?>
    <?php endforeach ?>
  </div>
  <?php if ($totalProyek > count($proyek)): ?><p class="tengah"><a class="tombol tombol-garis" href="<?= site_url('proyek') ?>">Semua proyek (<?= $totalProyek ?>) <span aria-hidden="true">→</span></a></p><?php endif ?>
  <?php endif ?>
</section>

<!-- ============ TENTANG ============ -->
<section class="wadah bagian" id="tentang">
  <div class="tentang" data-3d="tentang">
    <div class="scene3d" aria-hidden="true"></div>
    <div class="tentang-figur" data-tilt>
      <div class="kubus-css" aria-hidden="true"><i style="--x:6%;--y:10%;--s:70px;--r:-18deg"></i><i style="--x:84%;--y:76%;--s:40px;--r:25deg;--d:-2s"></i></div>
      <img src="<?= esc(PengaturanModel::ilustrasi($p, 'tentang'), 'attr') ?>" alt="Ilustrasi 3D <?= esc($p['nama_situs'] ?? '', 'attr') ?>" width="517" height="667" loading="lazy">
    </div>
    <div class="tentang-teks">
      <span class="label mono">Tentang aku</span>
      <h2 class="judul-tentang" data-muncul><?= esc(mb_strtoupper((string) ($p['tentang_judul'] ?? ''))) ?></h2>
      <div class="bio" data-muncul><?= paragraf($p['bio'] ?? '') ?></div>
      <?php if ($keahlian): ?>
      <ul class="chip mono" data-muncul><?php foreach ($keahlian as $k): ?><li><?= esc(mb_strtoupper($k)) ?></li><?php endforeach ?></ul>
      <?php endif ?>
    </div>
  </div>
</section>

<?php if ($artikel): ?>
<!-- ============ ARTIKEL ============ -->
<section class="wadah bagian" id="artikel">
  <div class="kepala-bagian">
    <h2 class="judul-raksasa" data-huruf data-geser="0.6" aria-label="<?= esc($p['artikel_judul'] ?? 'Artikel', 'attr') ?>"><?= huruf(mb_strtoupper((string) ($p['artikel_judul'] ?? 'Artikel'))) ?></h2>
    <a class="tombol tombol-garis" href="<?= site_url('artikel') ?>">Semua artikel <span aria-hidden="true">→</span></a>
  </div>
  <div class="grid-artikel">
    <?php foreach ($artikel as $i => $b): ?><?= view('situs/_kartu_artikel', ['b' => $b, 'i' => $i]) ?><?php endforeach ?>
  </div>
</section>
<?php endif ?>

<!-- ============ KONTAK ============ -->
<section class="wadah bagian" id="kontak">
  <div class="kontak">
    <div class="kontak-kiri">
      <h2 class="judul-kontak">
        <span class="baris" data-muncul><?= esc(mb_strtoupper((string) ($p['kontak_judul1'] ?? ''))) ?></span>
        <span class="baris garis-isi" data-isi-gulir><?= esc(mb_strtoupper((string) ($p['kontak_judul2'] ?? ''))) ?></span>
      </h2>
      <p class="kontak-teks"><?= esc($p['kontak_teks'] ?? '') ?></p>
      <ul class="mono kontak-daftar">
        <?php if (! PengaturanModel::belumDiisi($p['email'] ?? '')): ?><li>EMAIL: <a href="mailto:<?= esc($p['email'], 'attr') ?>"><?= esc(mb_strtoupper($p['email'])) ?></a></li><?php endif ?>
        <?php if (! empty($p['whatsapp'])): ?><li>WHATSAPP: <a href="https://wa.me/<?= esc($p['whatsapp'], 'attr') ?>" target="_blank" rel="noopener">+<?= esc($p['whatsapp']) ?></a></li><?php endif ?>
      </ul>
    </div>
    <form class="form-kontak" action="<?= site_url('kontak') ?>" method="post" novalidate>
      <?= csrf_field() ?>
      <?php if ($kontakOk): ?><div class="info info-ok" role="status">Pesan terkirim. Terima kasih, aku akan segera membalas lewat email.</div><?php endif ?>
      <?php if ($kontakError): ?><div class="info info-galat" role="alert"><?php foreach ($kontakError as $e): ?><div><?= esc($e) ?></div><?php endforeach ?></div><?php endif ?>
      <label class="mono">Nama<input type="text" name="nama" value="<?= esc(old('nama') ?? '', 'attr') ?>" maxlength="80" required autocomplete="name"></label>
      <label class="mono">Email<input type="email" name="email" value="<?= esc(old('email') ?? '', 'attr') ?>" maxlength="160" required autocomplete="email"></label>
      <label class="mono">Pesan<textarea name="isi" rows="5" maxlength="3000" required><?= esc(old('isi') ?? '') ?></textarea></label>
      <label class="madu" aria-hidden="true">Situs web<input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label>
      <button class="tombol tombol-penuh" type="submit">Kirim pesan <span aria-hidden="true">→</span></button>
    </form>
  </div>
</section>
<?= $this->endSection() ?>
