<?php

namespace App\Controllers\Admin;

use App\Libraries\Akses;
use App\Libraries\BersihHtml;
use App\Libraries\FotoSlide;
use App\Libraries\UnduhFoto;
use App\Models\BeritaModel;
use App\Models\PengaturanModel;
use App\Models\ProyekModel;
use App\Models\UserModel;
use RuntimeException;

/** Artikel: tulis & terbitkan berita, tutorial, dan catatan dev dengan editor WYSIWYG */
class Berita extends BaseAdmin
{
    public function index()
    {
        $model  = model(BeritaModel::class);
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        if (in_array($status, ['draf', 'terbit'], true)) {
            $model->where('status', $status);
        }
        $kat = trim((string) $this->request->getGet('kategori'));
        if ($kat !== '') {
            $model->where('kategori', $kat);
        }
        if ($q !== '') {
            $model->groupStart()->like('judul', $q)->orLike('ringkasan', $q)->groupEnd();
        }
        $daftar = $model->select('id, judul, slug, kategori, ringkasan, sampul, status, terbit_at, updated_at')
            ->orderBy('COALESCE(terbit_at, created_at)', 'DESC', false)->paginate(15);

        $hitung = model(BeritaModel::class)->select('status, COUNT(*) AS n')->groupBy('status')->findAll();

        return $this->tampil('berita', [
            'daftar' => $daftar,
            'pager'  => $model->pager,
            'status' => $status,
            'q'      => $q,
            'kat'    => $kat,
            'kategoriList' => BeritaModel::kategori(model(PengaturanModel::class)->ambil()),
            'jumlah' => array_column($hitung, 'n', 'status'),
        ], 'berita');
    }

    public function form(?int $id = null)
    {
        $b = $id ? model(BeritaModel::class)->find($id) : null;
        if ($id && ! $b) {
            return redirect()->to(site_url('admin/berita'));
        }

        return $this->tampil('berita_form', [
            'b' => $b ?? ['id' => null, 'judul' => '', 'slug' => '', 'kategori' => '', 'proyek_id' => null, 'ringkasan' => '', 'isi' => '', 'sampul' => null, 'status' => 'draf', 'terbit_at' => null],
            'kategoriList' => BeritaModel::kategori(model(PengaturanModel::class)->ambil()),
            'proyekList'   => model(ProyekModel::class)->select('id, nama')->orderBy('urutan')->findAll(),
        ], 'berita');
    }

    public function simpan()
    {
        $model = model(BeritaModel::class);
        $id    = (int) $this->request->getPost('id');
        $lama  = $id ? $model->find($id) : null;
        if ($id && ! $lama) {
            return redirect()->to(site_url('admin/berita'));
        }
        $bolehTerbit = Akses::boleh('terbit_berita');
        if ($lama && $lama['status'] === 'terbit' && ! $bolehTerbit) {
            return redirect()->to(site_url('admin/berita/' . $id))->with('error', 'Artikel ini sudah terbit. Hanya Editor atau Pemilik yang bisa mengubahnya.');
        }
        if (! $bolehTerbit) {
            // Penulis hanya bisa menyimpan draf
            $_POST['status'] = 'draf';
            $this->request->setGlobal('post', $_POST);
        }

        $foto      = $this->request->getFile('sampul');
        $adaFoto   = $foto && $foto->getError() !== UPLOAD_ERR_NO_FILE;
        $linkFoto  = trim((string) $this->request->getPost('sampul_url'));
        $pakaiLink = ! $adaFoto && $linkFoto !== '';

        $rules = [
            'judul'      => ['label' => 'Judul', 'rules' => 'required|max_length[160]'],
            'slug'       => ['label' => 'Alamat (slug)', 'rules' => 'permit_empty|max_length[150]|regex_match[/^[a-z0-9]+(?:-[a-z0-9]+)*$/]',
                'errors' => ['regex_match' => 'Alamat hanya boleh huruf kecil, angka, dan tanda minus.']],
            'kategori'   => ['label' => 'Kategori', 'rules' => 'permit_empty|max_length[40]'],
            'proyek_id'  => ['label' => 'Proyek terkait', 'rules' => 'permit_empty|is_natural_no_zero'],
            'ringkasan'  => ['label' => 'Ringkasan', 'rules' => 'permit_empty|max_length[300]'],
            'isi'        => ['label' => 'Isi', 'rules' => 'permit_empty|max_length[300000]'],
            'status'     => ['label' => 'Status', 'rules' => 'required|in_list[draf,terbit]'],
            'terbit_at'  => ['label' => 'Tanggal terbit', 'rules' => 'permit_empty|valid_date[Y-m-d\TH:i]'],
            'sampul_url' => ['label' => 'Link foto sampul', 'rules' => 'permit_empty|max_length[500]'],
        ];
        if ($adaFoto) {
            $rules['sampul'] = ['label' => 'Foto sampul', 'rules' => 'uploaded[sampul]|is_image[sampul]|mime_in[sampul,image/jpeg,image/png,image/webp]|max_size[sampul,5120]'];
        }
        if (! $this->validate($rules)) {
            return $this->gagal($this->validator->getErrors());
        }

        $judul  = trim((string) $this->request->getPost('judul'));
        $isi    = BersihHtml::bersihkan((string) $this->request->getPost('isi'));
        $status = $bolehTerbit ? (string) $this->request->getPost('status') : 'draf';
        $waktu  = (string) $this->request->getPost('terbit_at');
        $slug   = trim((string) $this->request->getPost('slug'));

        $data = [
            'judul'     => $judul,
            'slug'      => $model->slugUnik($slug !== '' ? $slug : $judul, $lama['id'] ?? null),
            'kategori'  => trim((string) $this->request->getPost('kategori')) ?: null,
            'proyek_id' => (int) $this->request->getPost('proyek_id') ?: null,
            'ringkasan' => trim((string) $this->request->getPost('ringkasan')) ?: BersihHtml::teks($isi, 200),
            'isi'       => $isi,
            'status'    => $status,
            'terbit_at' => $waktu !== '' ? date('Y-m-d H:i:s', strtotime($waktu)) : ($status === 'terbit' ? ($lama['terbit_at'] ?? date('Y-m-d H:i:s')) : null),
        ];
        if (! $lama) {
            $data['penulis_id'] = (int) session('admin_id');
        }

        $lib = FotoSlide::berita();
        try {
            if ($adaFoto) {
                $data['sampul'] = $lib->simpan($foto, .5, .5);
            } elseif ($pakaiLink) {
                $tmp = UnduhFoto::unduh($linkFoto);
                try {
                    $data['sampul'] = $lib->simpanDari($tmp, .5, .5);
                } finally {
                    @unlink($tmp);
                }
            } elseif ($lama && $this->request->getPost('hapus_sampul')) {
                $data['sampul'] = null;
            }
        } catch (RuntimeException $e) {
            return $this->gagal([$pakaiLink ? 'sampul_url' : 'sampul' => $e->getMessage()]);
        }

        if ($lama) {
            $model->update($id, $data);
            if (array_key_exists('sampul', $data)) {
                $lib->hapus($lama['sampul']);
            }
            $this->hapusGambarYatim((string) $lama['isi']);
        } else {
            $id = (int) $model->insert($data);
        }

        $pesan = $status === 'terbit'
            ? (strtotime((string) $data['terbit_at']) > time() ? 'Artikel dijadwalkan terbit ' . BeritaModel::tanggal($data['terbit_at']) . '.' : 'Artikel diterbitkan.')
            : 'Draf disimpan.';

        return redirect()->to(site_url('admin/berita/' . $id))->with('ok', $pesan);
    }

    public function hapus(int $id)
    {
        $model = model(BeritaModel::class);
        if ($b = $model->find($id)) {
            if ($b['status'] === 'terbit' && ! Akses::boleh('terbit_berita')) {
                return redirect()->to(site_url('admin/berita'))->with('error', 'Artikel yang sudah terbit hanya bisa dihapus oleh Editor atau Pemilik.');
            }
            $model->delete($id);
            FotoSlide::berita()->hapus($b['sampul']);
            $this->hapusGambarYatim((string) $b['isi']);

            return redirect()->to(site_url('admin/berita'))->with('ok', 'Artikel "' . $b['judul'] . '" dihapus.');
        }

        return redirect()->to(site_url('admin/berita'));
    }

    /** Unggah gambar dari dalam editor (AJAX). Mengembalikan alamat gambar. */
    public function gambar()
    {
        $foto = $this->request->getFile('gambar');
        $ok   = $this->validateData([], [
            'gambar' => ['label' => 'Gambar', 'rules' => 'uploaded[gambar]|is_image[gambar]|mime_in[gambar,image/jpeg,image/png,image/webp]|max_size[gambar,5120]'],
        ]);
        if (! $ok || ! $foto) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => implode(' ', $this->validator->getErrors()) ?: 'Gambar tidak valid.']);
        }
        try {
            $nama = FotoSlide::berita()->simpan($foto, .5, .5);
        } catch (RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => $e->getMessage()]);
        }

        return $this->response->setJSON(['url' => base_url('uploads/berita/' . $nama)]);
    }

    public function teks()
    {
        $rules = [
            'artikel_judul'    => ['label' => 'Judul section', 'rules' => 'permit_empty|max_length[40]'],
            'artikel_teks'     => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[220]'],
            'kategori_artikel' => ['label' => 'Daftar kategori', 'rules' => 'permit_empty|max_length[400]'],
        ];
        if (! $this->validate($rules)) {
            return $this->gagal($this->validator->getErrors());
        }
        model(PengaturanModel::class)->update(1, array_map(static fn ($v) => trim((string) $v), $this->request->getPost(array_keys($rules))));

        return redirect()->to(site_url('admin/berita'))->with('ok', 'Teks section & kategori Artikel disimpan.');
    }

    /** Hapus gambar isi yang tidak dipakai lagi oleh cerita mana pun */
    private function hapusGambarYatim(string $isiLama): void
    {
        preg_match_all('#/uploads/berita/([A-Za-z0-9._-]+\.(?:jpe?g|png|webp))#i', $isiLama, $m);
        $lib = FotoSlide::berita();
        foreach (array_unique($m[1]) as $f) {
            $dipakai = model(BeritaModel::class)->groupStart()->like('isi', '/uploads/berita/' . $f)->orWhere('sampul', $f)->groupEnd()->countAllResults();
            if (! $dipakai) {
                $lib->hapus($f);
            }
        }
    }
}
