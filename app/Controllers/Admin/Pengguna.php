<?php

namespace App\Controllers\Admin;

use App\Models\PeranModel;
use App\Models\UserModel;

/**
 * Akun tim & peran (khusus Pemilik, dijaga filter AdminAuth).
 * Pengaman: selalu ada minimal satu Pemilik aktif, dan tidak ada yang bisa mengunci akunnya sendiri.
 */
class Pengguna extends BaseAdmin
{
    public function index()
    {
        $peran = model(PeranModel::class)->orderBy("FIELD(kunci, 'pemilik', 'editor', 'penulis')", '', false)->orderBy('nama')->findAll();
        $users = model(UserModel::class)->select('id, nama, email, peran_id, aktif, harus_ganti_pw, totp_aktif, last_login_at, created_at')->orderBy('nama')->findAll();
        $jumlah = array_count_values(array_map('intval', array_column($users, 'peran_id')));

        return $this->tampil('pengguna', [
            'users'  => $users,
            'peran'  => array_column($peran, null, 'id'),
            'jumlah' => $jumlah,
        ], 'pengguna');
    }

    /** Tambah atau ubah akun */
    public function simpan()
    {
        $model = model(UserModel::class);
        $id    = (int) $this->request->getPost('id');
        $lama  = $id ? $model->find($id) : null;
        if ($id && ! $lama) {
            return redirect()->to(site_url('admin/pengguna'));
        }

        $rules = [
            'nama'     => ['label' => 'Nama', 'rules' => 'required|max_length[80]'],
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[120]|is_unique[users.email,id,' . ($id ?: 0) . ']',
                'errors' => ['is_unique' => 'Email ini sudah terdaftar.']],
            'peran_id' => ['label' => 'Peran', 'rules' => 'required|is_not_unique[peran.id]'],
            'password' => ['label' => 'Password awal', 'rules' => ($lama ? 'permit_empty' : 'required') . '|min_length[10]|max_length[200]'],
        ];
        $post = (array) $this->request->getPost();
        if ($lama && $id === (int) session('admin_id')) {
            // Akun sendiri: peran & status tidak boleh diubah (agar tidak terkunci)
            $post['peran_id'] = $lama['peran_id'];
            $post['aktif']    = 1;
        }
        if (! $this->validateData($post, $rules)) {
            return $this->gagal($this->validator->getErrors());
        }

        $data = [
            'nama'     => trim((string) $post['nama']),
            'email'    => strtolower(trim((string) $post['email'])),
            'peran_id' => (int) $post['peran_id'],
            'aktif'    => ! empty($post['aktif']) ? 1 : 0,
        ];
        if ($lama && $this->pemilikAktifTerakhir($lama) && ($data['peran_id'] !== (int) $lama['peran_id'] || ! $data['aktif'])) {
            return $this->gagal(['peran_id' => 'Ini Pemilik aktif terakhir. Jadikan akun lain Pemilik terlebih dahulu.']);
        }

        $pw = (string) ($post['password'] ?? '');
        if ($pw !== '') {
            $data['password_hash']  = password_hash($pw, PASSWORD_DEFAULT);
            $data['harus_ganti_pw'] = 1;
        }

        if ($lama) {
            $model->update($id, $data);
            $pesan = 'Akun ' . $data['email'] . ' diperbarui.' . ($pw !== '' ? ' Password sementara wajib diganti saat masuk berikutnya.' : '');
        } else {
            $model->insert($data);
            $pesan = 'Akun dibuat. Berikan password awal ke anggota tim; mereka wajib menggantinya saat masuk pertama kali.';
        }

        return redirect()->to(site_url('admin/pengguna'))->with('ok', $pesan);
    }

    public function hapus(int $id)
    {
        if ($id === (int) session('admin_id')) {
            return redirect()->back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }
        $model = model(UserModel::class);
        $u     = $model->find($id);
        if (! $u) {
            return redirect()->to(site_url('admin/pengguna'));
        }
        if ($this->pemilikAktifTerakhir($u)) {
            return redirect()->back()->with('error', 'Ini Pemilik aktif terakhir dan tidak bisa dihapus.');
        }
        $model->delete($id);

        return redirect()->to(site_url('admin/pengguna'))->with('ok', 'Akun ' . $u['email'] . ' dihapus.');
    }

    /** Reset 2FA anggota yang kehilangan HP + kode cadangan */
    public function reset2fa(int $id)
    {
        if ($id === (int) session('admin_id')) {
            return redirect()->back()->with('error', 'Atur 2FA akun sendiri lewat halaman Akun saya.');
        }
        $model = model(UserModel::class);
        $u     = $model->find($id);
        if (! $u || ! $u['totp_aktif']) {
            return redirect()->to(site_url('admin/pengguna'));
        }
        $model->update($id, ['totp_secret' => null, 'totp_aktif' => 0, 'totp_langkah' => null, 'kode_cadangan' => null]);
        \App\Libraries\Audit::keamanan('Mereset 2FA akun ' . $u['nama'] . ' (' . $u['email'] . ')', 'pengguna');

        return redirect()->to(site_url('admin/pengguna'))->with('ok', '2FA ' . $u['email'] . ' direset. Minta ia memasang ulang Google Authenticator setelah login.');
    }

    /** Tambah atau ubah peran */
    public function simpanPeran()
    {
        $model = model(PeranModel::class);
        $id    = (int) $this->request->getPost('id');
        $lama  = $id ? $model->find($id) : null;
        if ($id && ! $lama) {
            return redirect()->to(site_url('admin/pengguna'));
        }
        $rules = [
            'nama'       => ['label' => 'Nama peran', 'rules' => 'required|max_length[40]'],
            'keterangan' => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[160]'],
        ];
        if (! $this->validate($rules)) {
            return $this->gagal($this->validator->getErrors());
        }
        $akses = array_values(array_intersect((array) $this->request->getPost('akses'), array_keys(PeranModel::AKSES)));
        if (in_array('terbit_berita', $akses, true) && ! in_array('berita', $akses, true)) {
            $akses[] = 'berita';
        }
        $data = [
            'nama'       => trim((string) $this->request->getPost('nama')),
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
        ];
        if (($lama['kunci'] ?? '') !== 'pemilik') {
            $data['akses'] = json_encode($akses);
        }

        $lama ? $model->update($id, $data) : $model->insert($data);

        return redirect()->to(site_url('admin/pengguna'))->with('ok', 'Peran "' . $data['nama'] . '" disimpan. Perubahan akses langsung berlaku.');
    }

    public function hapusPeran(int $id)
    {
        $model = model(PeranModel::class);
        $p     = $model->find($id);
        if (! $p) {
            return redirect()->to(site_url('admin/pengguna'));
        }
        if ($p['kunci'] === 'pemilik') {
            return redirect()->back()->with('error', 'Peran Pemilik tidak bisa dihapus.');
        }
        if (model(UserModel::class)->where('peran_id', $id)->countAllResults()) {
            return redirect()->back()->with('error', 'Peran "' . $p['nama'] . '" masih dipakai. Pindahkan akunnya ke peran lain dulu.');
        }
        $model->delete($id);

        return redirect()->to(site_url('admin/pengguna'))->with('ok', 'Peran "' . $p['nama'] . '" dihapus.');
    }

    /** Apakah akun ini satu-satunya Pemilik yang aktif */
    private function pemilikAktifTerakhir(array $u): bool
    {
        $pemilik = (int) model(PeranModel::class)->where('kunci', 'pemilik')->first()['id'];
        if ((int) $u['peran_id'] !== $pemilik || ! $u['aktif']) {
            return false;
        }

        return model(UserModel::class)->where(['peran_id' => $pemilik, 'aktif' => 1])->countAllResults() <= 1;
    }
}
