<?php

namespace App\Controllers\Admin;

use App\Libraries\FotoSlide;
use App\Libraries\UnduhFoto;
use App\Models\BeritaModel;
use App\Models\PengaturanModel;
use App\Models\ProyekModel;
use RuntimeException;

/** Proyek / aplikasi yang tampil di portofolio */
class Proyek extends BaseAdmin
{
    public function index()
    {
        $proyek = model(ProyekModel::class)->orderBy('urutan')->orderBy('id', 'DESC')->findAll();

        return $this->tampil('proyek', [
            'proyek'   => $proyek,
            'kategori' => array_values(array_unique(array_filter(array_column($proyek, 'kategori')))),
        ], 'proyek');
    }

    public function simpan()
    {
        $model = model(ProyekModel::class);
        $id    = (int) $this->request->getPost('id');
        $lama  = $id ? $model->find($id) : null;
        if ($id && ! $lama) {
            return redirect()->to(site_url('admin/proyek'));
        }

        $post      = (array) $this->request->getPost();
        $foto      = $this->request->getFile('foto');
        $adaFoto   = $foto && $foto->getError() !== UPLOAD_ERR_NO_FILE;
        $linkFoto  = trim((string) ($post['foto_url'] ?? ''));
        $pakaiLink = ! $adaFoto && $linkFoto !== '';
        $url       = static fn (string $l) => ['label' => $l, 'rules' => 'permit_empty|valid_url_strict|max_length[300]'];

        $rules = [
            'nama'      => ['label' => 'Nama aplikasi', 'rules' => 'required|max_length[80]'],
            'slug'      => ['label' => 'Alamat (slug)', 'rules' => 'permit_empty|max_length[90]|regex_match[/^[a-z0-9]+(?:-[a-z0-9]+)*$/]',
                'errors' => ['regex_match' => 'Alamat hanya boleh huruf kecil, angka, dan tanda minus.']],
            'kategori'  => ['label' => 'Kategori', 'rules' => 'permit_empty|max_length[40]'],
            'tagline'   => ['label' => 'Tagline', 'rules' => 'permit_empty|max_length[160]'],
            'deskripsi' => ['label' => 'Cerita proyek', 'rules' => 'permit_empty|max_length[4000]'],
            'fitur'     => ['label' => 'Fitur utama', 'rules' => 'permit_empty|max_length[1500]'],
            'teknologi' => ['label' => 'Teknologi', 'rules' => 'permit_empty|max_length[300]'],
            'url_demo'  => $url('Link demo'),
            'url_repo'  => $url('Link repositori'),
            'status'    => ['label' => 'Status', 'rules' => 'required|in_list[' . implode(',', array_keys(ProyekModel::STATUS)) . ']'],
            'tahun'     => ['label' => 'Tahun', 'rules' => 'permit_empty|integer|greater_than[1990]|less_than[2100]'],
            'warna'     => ['label' => 'Warna kartu', 'rules' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'urutan'    => ['label' => 'Urutan', 'rules' => 'permit_empty|integer'],
            'foto_url'  => ['label' => 'Link screenshot', 'rules' => 'permit_empty|max_length[500]'],
        ];
        if (! $this->validateData($post, $rules)) {
            return $this->gagal($this->validator->getErrors());
        }
        if ($adaFoto && ! $this->validateData([], ['foto' => ['label' => 'Screenshot', 'rules' => 'uploaded[foto]|is_image[foto]|mime_in[foto,image/jpeg,image/png,image/webp]|max_size[foto,5120]']])) {
            return $this->gagal($this->validator->getErrors());
        }

        $p    = static fn (string $k): string => trim((string) ($post[$k] ?? ''));
        $baris = static fn (string $v): string => implode("\n", array_filter(array_map('trim', preg_split('/\R/', $v) ?: [])));
        $data = [
            'nama'      => $p('nama'),
            'slug'      => $model->slugUnik($p('slug') !== '' ? $p('slug') : $p('nama'), $lama['id'] ?? null),
            'kategori'  => $p('kategori') ?: null,
            'tagline'   => $p('tagline') ?: null,
            'deskripsi' => str_replace("\r\n", "\n", $p('deskripsi')) ?: null,
            'fitur'     => $baris($p('fitur')) ?: null,
            'teknologi' => implode(', ', array_filter(array_map('trim', explode(',', $p('teknologi'))))) ?: null,
            'url_demo'  => $p('url_demo') ?: null,
            'url_repo'  => $p('url_repo') ?: null,
            'status'    => $p('status'),
            'tahun'     => $p('tahun') === '' ? null : (int) $p('tahun'),
            'warna'     => $p('warna') ?: '#4A2C1A',
            'unggulan'  => $this->request->getPost('unggulan') ? 1 : 0,
            'aktif'     => $this->request->getPost('aktif') ? 1 : 0,
            'urutan'    => $this->urutan(),
        ];

        $lib = FotoSlide::proyek();
        try {
            if ($adaFoto) {
                $data['foto'] = $lib->simpan($foto, .5, 0);
            } elseif ($pakaiLink) {
                $tmp = UnduhFoto::unduh($linkFoto);
                try {
                    $data['foto'] = $lib->simpanDari($tmp, .5, 0);
                } finally {
                    @unlink($tmp);
                }
            } elseif ($lama && $this->request->getPost('hapus_foto')) {
                $data['foto'] = null;
            }
        } catch (RuntimeException $e) {
            return $this->gagal([$pakaiLink ? 'foto_url' : 'foto' => $e->getMessage()]);
        }

        if ($lama) {
            $model->update($id, $data);
            if (array_key_exists('foto', $data)) {
                $lib->hapus($lama['foto']);
            }
        } else {
            $model->insert($data);
        }

        return redirect()->to(site_url('admin/proyek'))->with('ok', 'Proyek "' . $data['nama'] . '" disimpan.');
    }

    public function aktif(int $id)
    {
        $model = model(ProyekModel::class);
        if ($pr = $model->find($id)) {
            $model->update($id, ['aktif' => $pr['aktif'] ? 0 : 1]);

            return redirect()->to(site_url('admin/proyek'))->with('ok', 'Proyek "' . $pr['nama'] . '" ' . ($pr['aktif'] ? 'disembunyikan.' : 'ditampilkan.'));
        }

        return redirect()->to(site_url('admin/proyek'));
    }

    public function hapus(int $id)
    {
        $model = model(ProyekModel::class);
        if ($pr = $model->find($id)) {
            $model->delete($id);
            FotoSlide::proyek()->hapus($pr['foto']);
            // Artikel yang terkait tetap ada, hanya kaitannya dilepas
            model(BeritaModel::class)->where('proyek_id', $id)->set(['proyek_id' => null])->update();

            return redirect()->to(site_url('admin/proyek'))->with('ok', 'Proyek "' . $pr['nama'] . '" dihapus.');
        }

        return redirect()->to(site_url('admin/proyek'));
    }

    public function teks()
    {
        $rules = [
            'proyek_judul' => ['label' => 'Judul section', 'rules' => 'permit_empty|max_length[40]'],
            'proyek_teks'  => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[220]'],
        ];
        if (! $this->validate($rules)) {
            return $this->gagal($this->validator->getErrors());
        }
        model(PengaturanModel::class)->update(1, array_map(static fn ($v) => trim((string) $v), $this->request->getPost(array_keys($rules))));

        return redirect()->to(site_url('admin/proyek'))->with('ok', 'Teks section Proyek disimpan.');
    }
}
