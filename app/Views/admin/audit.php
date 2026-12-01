<?php use App\Libraries\Audit; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Audit trail<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php
$qs  = static fn (array $tambah = []) => '?' . http_build_query(array_filter(array_merge($f, $tambah), static fn ($v) => $v !== '' && $v !== 0));
$val = static fn (?string $v) => $v === null || $v === '' ? '<span class="kosong">kosong</span>' : nl2br(esc($v));
?>
<div class="nt-page-title"><div><h1>Audit trail</h1><p>Catatan setiap login, logout, dan tombol yang ditekan di dashboard: siapa, kapan, apa yang berubah, dari IP dan perangkat apa. Khusus Pemilik, tidak bisa diubah atau dihapus.</p></div>
  <a class="btn btn-soft" href="<?= site_url('admin/audit/ekspor') . $qs() ?>" data-tombol="Ekspor CSV"><i class="bi bi-filetype-csv me-1"></i>Ekspor CSV</a></div>

<div class="row g-3 mb-3">
  <?php foreach ([
      ['bi-activity', 'Aktivitas 24 jam', $ringkas['hari'], ''],
      ['bi-shield-exclamation', 'Login gagal 24 jam', $ringkas['gagal'], $ringkas['gagal'] >= 10 ? 'orange' : ''],
      ['bi-slash-circle', 'Akses ditolak 24 jam', $ringkas['ditolak'], $ringkas['ditolak'] ? 'orange' : ''],
      ['bi-hdd-network', 'Alamat IP berbeda 24 jam', $ringkas['ip'], ''],
  ] as [$ik, $lbl, $n, $cls]): ?>
  <div class="col-6 col-xl-3"><div class="nt-card nt-stat h-100"><span class="ico <?= $cls ?>"><i class="bi <?= $ik ?>"></i></span><div><b class="d-block fs-5 fw-semibold"><?= (int) $n ?></b><small class="text-muted"><?= $lbl ?></small></div></div></div>
  <?php endforeach ?>
</div>

<form class="nt-card mb-3 row g-2 align-items-end mx-0" method="get" action="<?= site_url('admin/audit') ?>">
  <div class="col-md-3"><label class="form-label small" for="fq">Cari</label><input class="form-control" id="fq" name="q" value="<?= esc($f['q'], 'attr') ?>" placeholder="Keterangan, IP, email, isi perubahan…"></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="fa">Aksi</label><select class="form-select" id="fa" name="aksi">
    <option value="">Semua aksi</option><option value="login_semua" <?= $f['aksi'] === 'login_semua' ? 'selected' : '' ?>>Login, gagal & logout</option>
    <?php foreach (Audit::AKSI as $k => [$l]): ?><option value="<?= $k ?>" <?= $f['aksi'] === $k ? 'selected' : '' ?>><?= esc($l) ?></option><?php endforeach ?></select></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="fu">Akun</label><select class="form-select" id="fu" name="user">
    <option value="">Semua akun</option><?php foreach ($pengguna as $u): ?><option value="<?= (int) $u['user_id'] ?>" <?= $f['user'] === (int) $u['user_id'] ? 'selected' : '' ?>><?= esc($u['nama'] ?: $u['email']) ?></option><?php endforeach ?></select></div>
  <div class="col-6 col-md-1"><label class="form-label small" for="fh">Hasil</label><select class="form-select" id="fh" name="hasil">
    <option value="">Semua</option><?php foreach (['berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'ditolak' => 'Ditolak'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['hasil'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="fd">Dari</label><input class="form-control" type="date" id="fd" name="dari" value="<?= esc($f['dari'], 'attr') ?>"></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="fs">Sampai</label><input class="form-control" type="date" id="fs" name="sampai" value="<?= esc($f['sampai'], 'attr') ?>"></div>
  <div class="col-12 d-flex gap-2 justify-content-end"><a class="btn btn-link text-muted" href="<?= site_url('admin/audit') ?>">Reset</a><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan filter</button></div>
</form>

<div class="nt-card">
  <div class="nt-card-title"><h2><?= number_format($total, 0, ',', '.') ?> catatan</h2><span class="small text-muted">Halaman <?= $halaman ?> dari <?= $jmlHal ?></span></div>
  <?php if (! $baris): ?><div class="nt-empty"><i class="bi bi-journal"></i>Belum ada catatan<?= array_filter($f) ? ' untuk filter ini' : '' ?>.</div><?php else: ?>
  <div class="table-responsive"><table class="table nt-table nt-audit align-top">
    <thead><tr><th>Waktu</th><th>Akun</th><th>Aksi</th><th>Keterangan</th><th>IP &amp; perangkat</th></tr></thead>
    <tbody>
    <?php foreach ($baris as $r): [$lbl, $ikon, $warna] = Audit::AKSI[$r['aksi']] ?? [$r['aksi'], 'bi-dot', 'light']; $perubahan = json_decode((string) $r['perubahan'], true) ?: []; ?>
      <tr>
        <td class="waktu"><?= esc(date('d M Y', strtotime($r['waktu']))) ?><br><b><?= esc(date('H:i:s', strtotime($r['waktu']))) ?></b></td>
        <td><?php if ($r['user_nama'] || $r['user_email']): ?><b class="fw-medium d-block"><?= esc($r['user_nama'] ?: '—') ?></b><small class="text-muted d-block"><?= esc($r['user_email']) ?></small><?= $r['peran'] ? '<small class="text-muted">' . esc($r['peran']) . '</small>' : '' ?><?php else: ?><span class="text-muted">Tidak dikenal</span><?php endif ?></td>
        <td class="text-nowrap"><span class="badge text-bg-<?= $warna ?> fw-medium"><i class="bi <?= $ikon ?> me-1"></i><?= esc($lbl) ?></span>
          <?php if ($r['modul'] !== null && $r['modul'] !== ''): ?><small class="d-block text-muted mt-1"><?= esc(Audit::MODUL[$r['modul']] ?? $r['modul']) ?></small><?php endif ?></td>
        <td class="ket">
          <span class="<?= $r['hasil'] !== 'berhasil' ? 'nt-hasil-' . esc($r['hasil'], 'attr') : '' ?>"><?= $r['hasil'] === 'gagal' ? '<i class="bi bi-x-circle me-1"></i>' : ($r['hasil'] === 'ditolak' ? '<i class="bi bi-slash-circle me-1"></i>' : '') ?><?= esc($r['keterangan']) ?></span>
          <?php if ($r['tombol']): ?><small class="d-block text-muted">Tombol: <b class="fw-medium">“<?= esc($r['tombol']) ?>”</b></small><?php endif ?>
          <?php if ($r['pesan']): ?><small class="d-block text-muted">Pesan sistem: <?= esc($r['pesan']) ?></small><?php endif ?>
          <details>
            <summary><i class="bi bi-chevron-down me-1"></i><?= $perubahan ? 'Lihat perubahan (' . array_sum(array_map(static fn ($p) => count($p['kolom']), $perubahan)) . ' kolom)' : 'Detail' ?></summary>
            <?php foreach ($perubahan as $p): ?>
              <div class="small fw-medium mt-2"><?= ['tambah' => 'Ditambah', 'ubah' => 'Diubah', 'hapus' => 'Dihapus'][$p['jenis']] ?? '' ?>: <?= esc(Audit::MODUL[$p['tabel']] ?? $p['tabel']) ?><?= $p['nama'] !== '' ? ' “' . esc($p['nama']) . '”' : '' ?><?= $p['id'] ? ' <span class="text-muted">#' . esc((string) $p['id']) . '</span>' : '' ?></div>
              <table class="nt-diff"><thead><tr><th>Kolom</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>
                <?php foreach ($p['kolom'] as $k => [$lama, $baru]): ?>
                <tr><th><?= esc(Audit::labelKolom($k)) ?></th><td class="<?= $lama !== null ? 'lama' : '' ?>"><?= $val(Audit::tampilNilai($k, $lama)) ?></td><td class="<?= $baru !== null ? 'baru' : '' ?>"><?= $val(Audit::tampilNilai($k, $baru)) ?></td></tr>
                <?php endforeach ?>
              </tbody></table>
            <?php endforeach ?>
            <div class="nt-meta mt-2">
              <span>Metode</span><b><?= esc($r['metode'] ?? '—') ?></b>
              <span>Alamat</span><b class="text-break"><?= esc($r['url'] ?? '—') ?></b>
              <span>User agent</span><b class="text-break"><?= esc($r['user_agent'] ?? '—') ?></b>
            </div>
          </details>
        </td>
        <td class="small"><code><?= esc($r['ip']) ?></code><br><span class="text-muted"><?= esc(Audit::perangkat($r['user_agent'])) ?></span></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <?php if ($jmlHal > 1): ?>
  <nav class="d-flex justify-content-between align-items-center mt-2">
    <a class="btn btn-soft btn-sm <?= $halaman <= 1 ? 'disabled' : '' ?>" href="<?= site_url('admin/audit') . $qs(['hal' => $halaman - 1]) ?>"><i class="bi bi-chevron-left"></i> Lebih baru</a>
    <span class="small text-muted"><?= $halaman ?> / <?= $jmlHal ?></span>
    <a class="btn btn-soft btn-sm <?= $halaman >= $jmlHal ? 'disabled' : '' ?>" href="<?= site_url('admin/audit') . $qs(['hal' => $halaman + 1]) ?>">Lebih lama <i class="bi bi-chevron-right"></i></a>
  </nav>
  <?php endif ?>
  <?php endif ?>
  <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Membuka halaman tidak dicatat, hanya tombol yang menyimpan, menghapus, mengunduh, atau mengubah sesuatu. Password, kunci 2FA, dan secret key tidak pernah ditulis ke audit. Catatan lebih dari 1 tahun dihapus otomatis.</p>
</div>
<?= $this->endSection() ?>
