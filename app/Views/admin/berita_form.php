<?php use App\Models\BeritaModel; use App\Libraries\FotoSlide; ?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('judul') ?><?= $b['id'] ? 'Edit artikel' : 'Tulis artikel' ?><?= $this->endSection() ?>
<?= $this->section('konten') ?>
<?php
$o       = static fn (string $k, $d = '') => old($k, null, false) ?? $d;
$status  = $o('status', $b['status']);
$waktu   = $o('terbit_at', $b['terbit_at'] ? date('Y-m-d\TH:i', strtotime($b['terbit_at'])) : '');
$sampul  = $b['sampul'] ? base_url('uploads/berita/' . rawurlencode(FotoSlide::kecil($b['sampul']))) : null;
$terlihat = $b['id'] && $b['status'] === 'terbit' && strtotime((string) $b['terbit_at']) <= time();
$bolehTerbit = \App\Libraries\Akses::boleh('terbit_berita');
$terkunci = ! $bolehTerbit && $b['status'] === 'terbit';
?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/quill/quill.snow.css') ?>">
<div class="nt-page-title">
  <div><a class="nt-back" href="<?= site_url('admin/berita') ?>"><i class="bi bi-arrow-left"></i> Semua artikel</a><h1><?= $b['id'] ? 'Edit artikel' : 'Tulis artikel' ?></h1></div>
  <?php if ($terlihat): ?><a class="btn btn-soft" href="<?= site_url('artikel/' . $b['slug']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat di website</a><?php endif ?>
</div>

<form action="<?= site_url('admin/berita/simpan') ?>" method="post" enctype="multipart/form-data" id="fBerita">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= esc((string) $b['id'], 'attr') ?>"><input type="hidden" name="isi" id="isi">
  <div class="row g-3">
    <div class="col-xl-8">
      <div class="nt-card">
        <label class="visually-hidden" for="judul">Judul</label>
        <input class="form-control nt-judul-besar" id="judul" name="judul" value="<?= esc($o('judul', $b['judul']), 'attr') ?>" maxlength="160" required placeholder="Judul artikel">
        <div class="nt-slug mt-2"><span><?= esc(preg_replace('#^https?://#', '', site_url('artikel/'))) ?></span><input class="form-control form-control-sm" name="slug" id="slug" value="<?= esc($o('slug', $b['slug']), 'attr') ?>" maxlength="150" placeholder="otomatis-dari-judul" aria-label="Alamat artikel" pattern="[a-z0-9]+(-[a-z0-9]+)*"></div>
        <div class="nt-editor mt-3">
          <div id="editor"><?= \App\Libraries\BersihHtml::bersihkan((string) $o('isi', $b['isi'])) ?></div>
        </div>
        <div class="d-flex justify-content-between small text-muted mt-2"><span id="editorInfo">Tips: tempel link YouTube lewat tombol video, gambar diunggah otomatis.</span><span id="kata"></span></div>
      </div>
    </div>

    <div class="col-xl-4 d-flex flex-column gap-3">
      <div class="nt-card">
        <h2 class="nt-section-title"><i class="bi bi-send text-primary"></i> Terbitkan</h2>
        <?php if ($terkunci): ?><div class="alert alert-warning small py-2"><i class="bi bi-lock me-1"></i>Artikel ini sudah terbit. Hanya Editor atau Pemilik yang bisa mengubahnya.</div><?php endif ?>
        <?php if (! $bolehTerbit): ?>
        <input type="hidden" name="status" value="draf">
        <p class="small text-muted"><i class="bi bi-info-circle me-1"></i>Peran Anda menyimpan artikel sebagai <b>draf</b>. Editor atau Pemilik yang akan menerbitkannya.</p>
        <?php else: ?>
        <div class="btn-group w-100 mb-3" role="radiogroup" aria-label="Status">
          <input type="radio" class="btn-check" name="status" id="st-draf" value="draf" <?= $status === 'draf' ? 'checked' : '' ?>><label class="btn btn-outline-secondary" for="st-draf"><i class="bi bi-file-earmark me-1"></i>Draf</label>
          <input type="radio" class="btn-check" name="status" id="st-terbit" value="terbit" <?= $status === 'terbit' ? 'checked' : '' ?>><label class="btn btn-outline-success" for="st-terbit"><i class="bi bi-globe me-1"></i>Terbit</label>
        </div>
        <?php endif ?>
        <label class="form-label" for="terbit_at">Tanggal terbit</label>
        <input class="form-control" type="datetime-local" id="terbit_at" name="terbit_at" value="<?= esc($waktu, 'attr') ?>">
        <div class="form-text">Kosongkan untuk sekarang. Isi tanggal mendatang untuk menjadwalkan.</div>
        <button class="btn btn-primary w-100 mt-3" type="submit"<?= $terkunci ? ' disabled' : '' ?>><i class="bi bi-check2 me-1"></i><?= $bolehTerbit ? 'Simpan' : 'Simpan draf' ?></button>
        <?php if ($b['id']): ?><p class="small text-muted mt-2 mb-0">Terakhir diubah <?= esc(BeritaModel::tanggal($b['updated_at'] ?? null)) ?></p><?php endif ?>
      </div>

      <div class="nt-card">
        <h2 class="nt-section-title"><i class="bi bi-tags text-primary"></i> Kategori &amp; proyek</h2>
        <label class="form-label" for="kategori">Kategori</label>
        <?php $katNow = (string) $o('kategori', $b['kategori'] ?? ''); ?>
        <select class="form-select mb-3" id="kategori" name="kategori"><option value="">Tanpa kategori</option>
          <?php foreach (array_unique(array_merge($kategoriList, $katNow !== '' ? [$katNow] : [])) as $k): ?><option <?= $katNow === $k ? 'selected' : '' ?>><?= esc($k) ?></option><?php endforeach ?></select>
        <label class="form-label" for="proyek_id">Proyek terkait</label>
        <?php $prNow = (int) $o('proyek_id', $b['proyek_id'] ?? 0); ?>
        <select class="form-select" id="proyek_id" name="proyek_id"><option value="">Tidak terkait proyek</option>
          <?php foreach ($proyekList as $pr): ?><option value="<?= (int) $pr['id'] ?>" <?= $prNow === (int) $pr['id'] ? 'selected' : '' ?>><?= esc($pr['nama']) ?></option><?php endforeach ?></select>
        <div class="form-text">Artikel terkait tampil di halaman detail proyek tersebut.</div>
      </div>

      <div class="nt-card">
        <h2 class="nt-section-title"><i class="bi bi-image text-primary"></i> Foto sampul</h2>
        <?php if ($sampul): ?>
        <img src="<?= esc($sampul, 'attr') ?>" alt="Sampul sekarang" class="w-100 rounded mb-2" style="aspect-ratio:16/10;object-fit:cover">
        <label class="form-check small mb-3"><input class="form-check-input" type="checkbox" name="hapus_sampul" value="1"> Hapus sampul</label>
        <?php endif ?>
        <input class="form-control mb-2" type="file" name="sampul" accept="image/jpeg,image/png,image/webp" aria-label="Unggah foto sampul">
        <input class="form-control" name="sampul_url" value="<?= esc($o('sampul_url'), 'attr') ?>" placeholder="…atau tempel link Unsplash / Pexels" aria-label="Link foto sampul">
        <div class="form-text">JPG/PNG/WebP maks. 5 MB. Tampil di kartu artikel dan saat link dibagikan.</div>
      </div>

      <div class="nt-card">
        <h2 class="nt-section-title"><i class="bi bi-card-text text-primary"></i> Ringkasan</h2>
        <textarea class="form-control" name="ringkasan" rows="4" maxlength="300" data-hitung="cRk" placeholder="Kosongkan untuk diambil dari awal isi artikel." aria-label="Ringkasan"><?= esc($o('ringkasan', $b['ringkasan'])) ?></textarea>
        <div class="text-end"><span class="nt-counter" id="cRk"></span></div>
      </div>
    </div>
  </div>
</form>

<script src="<?= base_url('assets/vendor/quill/quill.js') ?>"></script>
<script>
{
  const csrfNama = <?= json_encode(csrf_token()) ?>, csrfHash = <?= json_encode(csrf_hash()) ?>;
  const info = document.getElementById('editorInfo');
  const quill = new Quill('#editor', {
    theme: 'snow',
    placeholder: 'Mulai menulis artikel…',
    modules: {
      toolbar: {
        container: [[{header: [2, 3, false]}], ['bold', 'italic', 'underline', 'strike'], [{list: 'ordered'}, {list: 'bullet'}], ['blockquote', 'link', 'image', 'video'], [{align: []}], ['clean']],
        handlers: {
          image() {
            const f = document.createElement('input'); f.type = 'file'; f.accept = 'image/jpeg,image/png,image/webp';
            f.onchange = async () => {
              const file = f.files[0]; if (!file) return;
              if (file.size > 5 * 1024 * 1024) { ntPesan('Ukuran gambar lebih dari 5 MB. Pilih gambar yang lebih kecil.', 'Gambar terlalu besar'); return; }
              const fd = new FormData(); fd.append('gambar', file); fd.append(csrfNama, csrfHash);
              info.textContent = 'Mengunggah gambar…';
              try {
                const r = await fetch(<?= json_encode(site_url('admin/berita/gambar')) ?>, {method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'});
                const j = await r.json();
                if (!r.ok || !j.url) throw new Error(j.pesan || 'Gagal mengunggah.');
                const pos = (quill.getSelection(true) || {index: quill.getLength()}).index;
                quill.insertEmbed(pos, 'image', j.url, 'user'); quill.setSelection(pos + 1);
                info.textContent = 'Gambar ditambahkan.';
              } catch (e) { info.textContent = e.message; ntPesan(e.message, 'Gambar gagal diunggah'); }
            };
            f.click();
          },
          async video() {
            const simpanPos = (quill.getSelection() || {index: quill.getLength()}).index;
            const link = await ntModal({judul: 'Sisipkan video YouTube', pesan: 'Tempel link video, misalnya https://youtu.be/abc123 atau https://www.youtube.com/watch?v=abc123', isian: {placeholder: 'https://youtu.be/…'}, ok: 'Sisipkan'});
            if (!link) return;
            const m = link.match(/(?:youtu\.be\/|v=|embed\/|shorts\/)([A-Za-z0-9_-]{6,20})/);
            if (!m) { ntPesan('Link YouTube tidak dikenali. Salin link dari tombol Bagikan di YouTube.', 'Link tidak valid'); return; }
            const pos = simpanPos;
            quill.insertEmbed(pos, 'video', 'https://www.youtube-nocookie.com/embed/' + m[1], 'user'); quill.setSelection(pos + 1);
          }
        }
      }
    }
  });

  // Hitung kata & simpan isi ke form
  const kata = document.getElementById('kata');
  const hitung = () => { const n = (quill.getText().match(/\S+/g) || []).length; kata.textContent = `${n} kata · ±${Math.max(1, Math.round(n / 200))} menit baca`; };
  quill.on('text-change', hitung); hitung();
  const form = document.getElementById('fBerita');
  let berubah = false; quill.on('text-change', () => { berubah = true; }); form.addEventListener('input', () => { berubah = true; });
  form.addEventListener('submit', () => { document.getElementById('isi').value = quill.getLength() > 1 ? quill.root.innerHTML : ''; berubah = false; });
  addEventListener('beforeunload', e => { if (berubah) { e.preventDefault(); e.returnValue = ''; } });

  // Slug otomatis dari judul (hanya saran; boleh diubah)
  const judul = document.getElementById('judul'), slug = document.getElementById('slug');
  let slugManual = slug.value !== '';
  slug.addEventListener('input', () => { slugManual = slug.value !== ''; });
  judul.addEventListener('input', () => { if (!slugManual) slug.placeholder = judul.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 150) || 'otomatis-dari-judul'; });
}
</script>
<?= $this->endSection() ?>
