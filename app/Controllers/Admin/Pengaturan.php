<?php

namespace App\Controllers\Admin;

use App\Libraries\Ilustrasi;
use App\Models\PengaturanModel;
use RuntimeException;

/** Profil: identitas, hero, tentang aku, kontak, dan ilustrasi 3D */
class Pengaturan extends BaseAdmin
{
    public function index()
    {
        return $this->tampil('pengaturan', [], 'pengaturan');
    }

    public function simpan()
    {
        $url   = static fn (string $label) => ['label' => $label, 'rules' => 'permit_empty|valid_url_strict[https]|max_length[200]'];
        $rules = [
            'nama_situs'       => ['label' => 'Nama tampilan', 'rules' => 'required|max_length[80]'],
            'peran_singkat'    => ['label' => 'Peran singkat', 'rules' => 'permit_empty|max_length[80]'],
            'hero_sapaan'      => ['label' => 'Sapaan', 'rules' => 'permit_empty|max_length[80]'],
            'hero_kata1'       => ['label' => 'Kata besar 1', 'rules' => 'permit_empty|max_length[14]'],
            'hero_kata2'       => ['label' => 'Kata besar 2', 'rules' => 'permit_empty|max_length[14]'],
            'hero_kata3'       => ['label' => 'Kata besar 3', 'rules' => 'permit_empty|max_length[14]'],
            'hero_teks'        => ['label' => 'Teks hero', 'rules' => 'permit_empty|max_length[220]'],
            'tentang_judul'    => ['label' => 'Judul Tentang aku', 'rules' => 'permit_empty|max_length[80]'],
            'bio'              => ['label' => 'Bio', 'rules' => 'permit_empty|max_length[1500]'],
            'keahlian'         => ['label' => 'Keahlian', 'rules' => 'permit_empty|max_length[600]'],
            'kontak_judul1'    => ['label' => 'Judul kontak 1', 'rules' => 'permit_empty|max_length[30]'],
            'kontak_judul2'    => ['label' => 'Judul kontak 2', 'rules' => 'permit_empty|max_length[30]'],
            'kontak_teks'      => ['label' => 'Teks kontak', 'rules' => 'permit_empty|max_length[220]'],
            'email'            => ['label' => 'Email', 'rules' => 'permit_empty|valid_email|max_length[120]'],
            'whatsapp'         => ['label' => 'WhatsApp', 'rules' => 'permit_empty|regex_match[/^62\d{8,13}$/]',
                'errors' => ['regex_match' => 'Tulis seperti 6281234567890 (diawali 62, hanya angka).']],
            'github'           => $url('GitHub'),
            'linkedin'         => $url('LinkedIn'),
            'instagram'        => $url('Instagram'),
            'meta_deskripsi'   => ['label' => 'Deskripsi untuk Google', 'rules' => 'permit_empty|max_length[200]'],
            'footer'           => ['label' => 'Footer', 'rules' => 'permit_empty|max_length[120]'],
        ];
        if (! $this->validate($rules)) {
            return $this->gagal($this->validator->getErrors());
        }

        $data = array_map(static fn ($v) => trim((string) $v), $this->request->getPost(array_keys($rules)));
        foreach (['bio', 'keahlian'] as $k) {
            $data[$k] = str_replace("\r\n", "\n", $data[$k]);
        }
        model(PengaturanModel::class)->update(1, $data);

        return redirect()->to(site_url('admin/pengaturan'))->with('ok', 'Profil disimpan. Website sudah memakai data terbaru.');
    }

    /** Ganti atau kembalikan ilustrasi 3D hero / tentang aku */
    public function ilustrasi()
    {
        $jenis = (string) $this->request->getPost('jenis');
        if (! in_array($jenis, ['hero', 'tentang'], true)) {
            return redirect()->to(site_url('admin/pengaturan'));
        }
        $kolom = 'foto_' . $jenis;
        $model = model(PengaturanModel::class);
        $lama  = $model->ambil()[$kolom] ?? null;

        if ($this->request->getPost('bawaan')) {
            $model->update(1, [$kolom => null]);
            Ilustrasi::hapus($lama);

            return redirect()->to(site_url('admin/pengaturan') . '#ilustrasi')->with('ok', 'Ilustrasi dikembalikan ke gambar bawaan.');
        }

        $ok = $this->validateData([], [
            'gambar' => ['label' => 'Ilustrasi', 'rules' => 'uploaded[gambar]|is_image[gambar]|mime_in[gambar,image/png,image/webp]|max_size[gambar,6144]'],
        ]);
        if (! $ok) {
            return $this->gagal($this->validator->getErrors());
        }
        try {
            $nama = Ilustrasi::simpan($this->request->getFile('gambar'));
        } catch (RuntimeException $e) {
            return $this->gagal(['gambar' => $e->getMessage()]);
        }
        $model->update(1, [$kolom => $nama]);
        Ilustrasi::hapus($lama);

        return redirect()->to(site_url('admin/pengaturan') . '#ilustrasi')->with('ok', 'Ilustrasi ' . ($jenis === 'hero' ? 'hero' : 'Tentang aku') . ' diganti.');
    }
}
