<?php use App\Models\PeranModel; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?>Tim, akun &amp; peran<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php
$o = static fn (string $k, $d = '') => esc(old($k, null, false) ?? $d, 'attr');
$grupAkses = [];
foreach (PeranModel::AKSES as $k => [$label, $grup]) {
    $grupAkses[$grup][$k] = $label;
}
$warna = ['pemilik' => 'text-bg-primary', 'editor' => 'text-bg-success', 'penulis' => 'text-bg-info'];
?>
<div class="nt-page-title"><div><h1>Tim, akun &amp; peran</h1><p>Siapa yang bisa masuk dashboard, dan menu apa saja yang boleh mereka buka. Halaman ini khusus Pemilik.</p></div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mUser" data-isi="<?= esc(json_encode(['aktif' => 1, 'peran_id' => array_key_first(array_filter($peran, static fn ($p) => $p['kunci'] === 'editor')) ?? '']), 'attr') ?>"><i class="bi bi-person-plus me-1"></i> Tambah anggota</button></div>

<div class="nt-card mb-3">
  <div class="nt-card-title"><h2>Akun <span class="text-muted fw-normal">(<?= count($users) ?>)</span></h2></div>
  <div class="table-responsive"><table class="table nt-table align-middle">
    <thead><tr><th>Nama</th><th>Peran</th><th>Status</th><th>Terakhir masuk</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $pr = $peran[(int) $u['peran_id']] ?? null; $saya = (int) $u['id'] === (int) $adminId; ?>
      <tr class="<?= $u['aktif'] ? '' : 'opacity-50' ?>">
        <td><b class="fw-medium d-block"><?= esc($u['nama']) ?><?= $saya ? ' <span class="nt-badge">Anda</span>' : '' ?></b><small class="text-muted"><?= esc($u['email']) ?></small></td>
        <td><?php if ($pr): ?><span class="badge <?= $warna[$pr['kunci']] ?? 'text-bg-secondary' ?> fw-medium"><?= esc($pr['nama']) ?></span><?php else: ?><span class="badge text-bg-danger">Tanpa peran</span><?php endif ?></td>
        <td><?= $u['aktif'] ? ($u['harus_ganti_pw'] ? '<span class="badge text-bg-warning fw-medium">Belum ganti password awal</span>' : '<span class="badge text-bg-light fw-medium">Aktif</span>') : '<span class="badge text-bg-secondary fw-medium">Nonaktif</span>' ?>
          <?= $u['totp_aktif'] ? '<span class="badge text-bg-success fw-medium" title="Login memakai Google Authenticator"><i class="bi bi-shield-check"></i> 2FA</span>' : '<span class="badge text-bg-light fw-medium text-muted" title="Belum memasang 2FA">Tanpa 2FA</span>' ?></td>
        <td><?= $u['last_login_at'] ? esc(date('d M Y, H:i', strtotime($u['last_login_at']))) : '<span class="text-muted">Belum pernah</span>' ?></td>
        <td class="text-end text-nowrap">
          <button class="btn btn-soft btn-sm btn-icon" aria-label="Edit <?= esc($u['nama'], 'attr') ?>" data-bs-toggle="modal" data-bs-target="#mUser" data-isi="<?= esc(json_encode(['id' => $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'peran_id' => $u['peran_id'], 'aktif' => $u['aktif'], 'saya' => $saya]), 'attr') ?>"><i class="bi bi-pencil"></i></button>
          <?php if (! $saya && $u['totp_aktif']): ?>
          <form action="<?= site_url('admin/pengguna/' . $u['id'] . '/reset2fa') ?>" method="post" class="d-inline" data-konfirmasi="Reset 2FA <?= esc($u['email'], 'attr') ?>? Lakukan hanya bila HP dan kode cadangannya hilang. Ia bisa login dengan password saja sampai memasang ulang."><?= csrf_field() ?>
            <button class="btn btn-soft btn-sm btn-icon" aria-label="Reset 2FA <?= esc($u['nama'], 'attr') ?>" title="Reset 2FA"><i class="bi bi-phone-flip"></i></button></form>
          <?php endif ?>
          <?php if (! $saya): ?>
          <form action="<?= site_url('admin/pengguna/' . $u['id'] . '/hapus') ?>" method="post" class="d-inline" data-konfirmasi="Hapus akun <?= esc($u['email'], 'attr') ?>? Orang ini tidak bisa masuk lagi. (Pilihan lebih aman: nonaktifkan lewat tombol edit.)"><?= csrf_field() ?>
            <button class="btn btn-soft btn-sm btn-icon" aria-label="Hapus"><i class="bi bi-trash3"></i></button></form>
          <?php endif ?>
        </td></tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
</div>

<div class="nt-card">
  <div class="nt-card-title"><h2>Peran &amp; akses</h2>
    <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#mPeran" data-isi="<?= esc(json_encode(['akses' => []]), 'attr') ?>"><i class="bi bi-plus-lg me-1"></i>Peran baru</button></div>
  <div class="row g-3">
    <?php foreach ($peran as $p): $akses = PeranModel::daftarAkses($p); $pemilik = $p['kunci'] === 'pemilik'; ?>
    <div class="col-lg-4">
      <div class="nt-peran h-100">
        <div class="d-flex align-items-start gap-2">
          <div class="flex-fill"><span class="badge <?= $warna[$p['kunci']] ?? 'text-bg-secondary' ?> fw-medium mb-1"><?= esc($p['nama']) ?></span>
            <small class="d-block text-muted"><?= esc($p['keterangan'] ?? '') ?></small></div>
          <span class="small text-muted text-nowrap"><i class="bi bi-person"></i> <?= (int) ($jumlah[(int) $p['id']] ?? 0) ?></span>
        </div>
        <ul class="nt-akses">
          <?php if ($pemilik): ?><li class="semua"><i class="bi bi-shield-check"></i>Semua menu + Tim, akun &amp; peran + Backup</li>
          <?php elseif (! $akses): ?><li class="text-muted">Belum ada akses</li>
          <?php else: foreach ($akses as $k): ?><li><i class="bi bi-check2"></i><?= esc(PeranModel::AKSES[$k][0]) ?></li><?php endforeach; endif ?>
        </ul>
        <div class="d-flex gap-2 mt-auto pt-2">
          <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#mPeran" data-isi="<?= esc(json_encode(['id' => $p['id'], 'nama' => $p['nama'], 'keterangan' => $p['keterangan'], 'akses' => $akses, 'pemilik' => $pemilik]), 'attr') ?>"><i class="bi bi-pencil me-1"></i>Atur</button>
          <?php if (! $pemilik && ! ($jumlah[(int) $p['id']] ?? 0)): ?>
          <form action="<?= site_url('admin/peran/' . $p['id'] . '/hapus') ?>" method="post" class="m-0" data-konfirmasi="Hapus peran &quot;<?= esc($p['nama'], 'attr') ?>&quot;?"><?= csrf_field() ?><button class="btn btn-soft btn-sm"><i class="bi bi-trash3"></i></button></form>
          <?php endif ?>
        </div>
      </div>
    </div>
    <?php endforeach ?>
  </div>
  <p class="small text-muted mt-3 mb-0"><i class="bi bi-lock me-1"></i>Tim &amp; akun, peran, dan Backup selalu khusus Pemilik, agar akun lain tidak bisa menaikkan aksesnya sendiri.</p>
</div>

<!-- Modal akun -->
<div class="modal fade" id="mUser" tabindex="-1" aria-labelledby="mUserT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
  <form action="<?= site_url('admin/pengguna/simpan') ?>" method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="_modal" value="mUser"><input type="hidden" name="id" value="<?= $o('id') ?>">
    <div class="modal-header border-0 pb-0"><h2 class="modal-title h5 fw-semibold" id="mUserT" data-judul="Tambah anggota tim" data-judul-edit="Edit akun">Akun</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label" for="uNama">Nama</label><input class="form-control" id="uNama" name="nama" value="<?= $o('nama') ?>" maxlength="80" required></div>
      <div class="mb-3"><label class="form-label" for="uEmail">Email</label><input class="form-control" id="uEmail" name="email" type="email" value="<?= $o('email') ?>" maxlength="120" required></div>
      <div class="mb-3"><label class="form-label" for="uPeran">Peran</label>
        <select class="form-select" id="uPeran" name="peran_id" required><?php foreach ($peran as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach ?></select>
        <div class="form-text" id="uPeranInfo"></div></div>
      <div class="mb-1"><label class="form-label" for="uPass"><span data-baru>Password awal</span><span data-edit hidden>Reset password <span class="text-muted fw-normal">(opsional)</span></span></label><input class="form-control" id="uPass" name="password" type="text" minlength="10" maxlength="200" autocomplete="new-password"></div>
      <div class="form-text mb-3"><span data-baru>Minimal 10 karakter.</span><span data-edit hidden>Isi untuk membuat password sementara baru; kosongkan bila tidak diubah.</span> Anggota tim wajib menggantinya saat masuk.</div>
      <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="uAktif" name="aktif" value="1" checked><label class="form-check-label" for="uAktif">Akun aktif (bisa masuk)</label></div>
    </div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form>
</div></div></div>

<!-- Modal peran -->
<div class="modal fade" id="mPeran" tabindex="-1" aria-labelledby="mPeranT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content" style="border-radius:16px">
  <form action="<?= site_url('admin/peran/simpan') ?>" method="post">
    <?= csrf_field() ?><input type="hidden" name="_modal" value="mPeran"><input type="hidden" name="id" value="<?= $o('id') ?>">
    <div class="modal-header border-0 pb-0"><h2 class="modal-title h5 fw-semibold" id="mPeranT" data-judul="Peran baru" data-judul-edit="Atur peran">Peran</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">
      <div class="row g-3 mb-3">
        <div class="col-md-5"><label class="form-label" for="pNama">Nama peran</label><input class="form-control" id="pNama" name="nama" value="<?= $o('nama') ?>" maxlength="40" required placeholder="mis. Admin sosial media"></div>
        <div class="col-md-7"><label class="form-label" for="pKet">Keterangan</label><input class="form-control" id="pKet" name="keterangan" value="<?= $o('keterangan') ?>" maxlength="160"></div>
      </div>
      <div id="pPemilik" class="alert alert-info small" hidden><i class="bi bi-shield-check me-1"></i>Pemilik selalu punya semua akses. Hanya nama dan keterangannya yang bisa diubah.</div>
      <div id="pAkses" class="row g-3">
        <?php foreach ($grupAkses as $grup => $isi): ?>
        <div class="col-md-6"><fieldset class="nt-akses-grup"><legend><?= esc($grup) ?></legend>
          <?php foreach ($isi as $k => $label): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="akses[]" value="<?= $k ?>" id="ak-<?= $k ?>"><label class="form-check-label" for="ak-<?= $k ?>"><?= esc($label) ?></label></div><?php endforeach ?>
        </fieldset></div>
        <?php endforeach ?>
      </div>
    </div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan peran</button></div>
  </form>
</div></div></div>

<script>
{
  const keterangan = <?= json_encode(array_map(static fn ($p) => $p['keterangan'] ?? '', $peran), JSON_HEX_TAG) ?>;
  const info = () => { const s = document.getElementById('uPeran'); document.getElementById('uPeranInfo').textContent = keterangan[s.value] || ''; };
  document.getElementById('uPeran').addEventListener('change', info);
  document.getElementById('mUser').addEventListener('show.bs.modal', e => {
    const d = JSON.parse(e.relatedTarget?.dataset.isi || '{}'), edit = !!d.id;
    setTimeout(() => {
      document.querySelectorAll('#mUser [data-baru]').forEach(x => x.hidden = edit);
      document.querySelectorAll('#mUser [data-edit]').forEach(x => x.hidden = !edit);
      document.getElementById('uPass').required = !edit;
      // Akun sendiri: peran & status dikunci agar tidak terkunci dari dashboard
      document.getElementById('uPeran').disabled = !!d.saya; document.getElementById('uAktif').disabled = !!d.saya;
      info();
    });
  });
  document.getElementById('mPeran').addEventListener('show.bs.modal', e => {
    const d = JSON.parse(e.relatedTarget?.dataset.isi || '{}');
    setTimeout(() => {
      document.querySelectorAll('#pAkses input').forEach(c => { c.checked = (d.akses || []).includes(c.value); c.disabled = !!d.pemilik; });
      document.getElementById('pPemilik').hidden = !d.pemilik;
    });
  });
  // "Terbitkan News" otomatis mencentang "Tulis News"
  document.getElementById('ak-terbit_berita').addEventListener('change', e => { if (e.target.checked) document.getElementById('ak-berita').checked = true; });
}
</script>
<?= $this->endSection() ?>
