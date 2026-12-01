<?php

namespace App\Controllers\Admin;

use App\Filters\AdminAuth;
use App\Libraries\Akses;
use App\Libraries\Audit;
use App\Libraries\Rahasia;
use App\Libraries\Totp;
use App\Models\PengaturanModel;
use App\Models\UserModel;

/** Profil dan password akun yang sedang masuk */
class Akun extends BaseAdmin
{
    public function index()
    {
        $user  = model(UserModel::class)->find(session('admin_id'));
        $setup = session('setup_2fa');
        $p     = model(PengaturanModel::class)->ambil();

        return $this->tampil('akun', [
            'user'       => $user,
            'wajib2fa'   => AdminAuth::wajib2fa(['totp_aktif' => 0], Akses::peran()),
            'setup'      => is_string($setup) ? ['kunci' => Totp::tampil($setup), 'uri' => Totp::uri($setup, $user['email'], $p['nama_situs'] ?? 'Dashboard')] : null,
            'sisaKode'   => count(json_decode((string) $user['kode_cadangan'], true) ?: []),
            'adaKunciEnkripsi' => Rahasia::adaKunci(),
        ], 'akun');
    }

    /** Langkah 1: buat kunci baru (belum aktif sampai kode pertama dicocokkan) */
    public function mulai2fa()
    {
        session()->set('setup_2fa', Totp::kunciBaru());

        return redirect()->to(site_url('admin/akun') . '#dua');
    }

    public function batal2fa()
    {
        session()->remove('setup_2fa');

        return redirect()->to(site_url('admin/akun') . '#dua');
    }

    /** Langkah 2: cocokkan kode dari aplikasi, lalu aktifkan + berikan kode cadangan */
    public function aktifkan2fa()
    {
        $kunci = session('setup_2fa');
        if (! is_string($kunci)) {
            return redirect()->to(site_url('admin/akun') . '#dua')->with('error', 'Sesi pemasangan 2FA habis. Mulai lagi.');
        }
        $langkah = Totp::cocok($kunci, (string) $this->request->getPost('kode'));
        if ($langkah === null) {
            Audit::keamanan('Gagal mengaktifkan 2FA: kode dari aplikasi tidak cocok', 'akun', 'gagal');

            return redirect()->to(site_url('admin/akun') . '#dua')->with('error', 'Kode tidak cocok. Pastikan QR sudah dipindai dan jam HP diatur otomatis, lalu coba kode terbaru.');
        }
        [$asli, $hash] = Totp::kodeCadangan();
        model(UserModel::class)->update(session('admin_id'), [
            'totp_secret' => Rahasia::kunci($kunci), 'totp_aktif' => 1, 'totp_langkah' => $langkah, 'kode_cadangan' => json_encode($hash),
        ]);
        session()->remove('setup_2fa');
        Audit::keamanan('Mengaktifkan verifikasi 2 langkah (Google Authenticator) untuk akun sendiri', 'akun');

        return redirect()->to(site_url('admin/akun') . '#dua')->with('ok', '2FA aktif. Mulai sekarang, login meminta kode dari aplikasi authenticator.')->with('kode_cadangan', $asli);
    }

    /** Buat ulang 10 kode cadangan (kode lama tidak berlaku) */
    public function cadangan2fa()
    {
        $user = model(UserModel::class)->find(session('admin_id'));
        if (! $user['totp_aktif'] || ! $this->kodeBenar($user)) {
            Audit::keamanan('Gagal membuat ulang kode cadangan 2FA: kode authenticator salah', 'akun', 'gagal');

            return redirect()->to(site_url('admin/akun') . '#dua')->with('error', 'Kode authenticator salah.');
        }
        [$asli, $hash] = Totp::kodeCadangan();
        model(UserModel::class)->update($user['id'], ['kode_cadangan' => json_encode($hash)]);
        Audit::keamanan('Membuat ulang 10 kode cadangan 2FA (kode lama tidak berlaku)', 'akun');

        return redirect()->to(site_url('admin/akun') . '#dua')->with('ok', 'Kode cadangan baru dibuat. Kode lama sudah tidak berlaku.')->with('kode_cadangan', $asli);
    }

    public function matikan2fa()
    {
        $user = model(UserModel::class)->find(session('admin_id'));
        if (AdminAuth::wajib2fa(['totp_aktif' => 0], Akses::peran())) {
            return redirect()->to(site_url('admin/akun') . '#dua')->with('error', '2FA diwajibkan untuk akun Anda, jadi tidak bisa dimatikan.');
        }
        if (! password_verify((string) $this->request->getPost('password'), $user['password_hash']) || ! $this->kodeBenar($user)) {
            Audit::keamanan('Gagal mematikan 2FA: password atau kode salah', 'akun', 'gagal');

            return redirect()->to(site_url('admin/akun') . '#dua')->with('error', 'Password atau kode authenticator salah.');
        }
        model(UserModel::class)->update($user['id'], ['totp_secret' => null, 'totp_aktif' => 0, 'totp_langkah' => null, 'kode_cadangan' => null]);
        Audit::keamanan('Mematikan verifikasi 2 langkah untuk akun sendiri', 'akun');

        return redirect()->to(site_url('admin/akun') . '#dua')->with('ok', '2FA dimatikan. Login kembali hanya memakai password.');
    }

    private function kodeBenar(array $user): bool
    {
        $kunci   = Rahasia::buka($user['totp_secret']);
        $langkah = $kunci ? Totp::cocok($kunci, (string) $this->request->getPost('kode'), $user['totp_langkah'] !== null ? (int) $user['totp_langkah'] : null) : null;
        if ($langkah === null) {
            return false;
        }
        model(UserModel::class)->update($user['id'], ['totp_langkah' => $langkah]);

        return true;
    }

    public function simpan()
    {
        $model = model(UserModel::class);
        $user  = $model->find(session('admin_id'));
        $ganti = (string) $this->request->getPost('password_baru') !== '' || session('harus_ganti_pw');

        $rules = ['nama' => ['label' => 'Nama', 'rules' => 'required|max_length[80]']];
        if ($ganti) {
            $rules['password_lama'] = ['label' => 'Password saat ini', 'rules' => 'required'];
            $rules['password_baru'] = ['label' => 'Password baru', 'rules' => 'required|min_length[10]|max_length[200]|differs[password_lama]',
                'errors' => ['differs' => 'Password baru harus berbeda dari password saat ini.']];
            $rules['password_ulang'] = ['label' => 'Ulangi password', 'rules' => 'required|matches[password_baru]',
                'errors' => ['matches' => 'Ulangi password tidak sama dengan password baru.']];
        }
        if (! $this->validate($rules)) {
            return $this->gagal($this->validator->getErrors());
        }

        $data = ['nama' => trim((string) $this->request->getPost('nama'))];
        if ($ganti) {
            if (! password_verify((string) $this->request->getPost('password_lama'), $user['password_hash'])) {
                return $this->gagal(['password_lama' => 'Password saat ini salah.']);
            }
            $data['password_hash']  = password_hash((string) $this->request->getPost('password_baru'), PASSWORD_DEFAULT);
            $data['harus_ganti_pw'] = 0;
        }
        $model->update($user['id'], $data);
        session()->set(['admin_nama' => $data['nama'], 'harus_ganti_pw' => false]);

        return redirect()->to(site_url($ganti ? 'admin' : 'admin/akun'))->with('ok', $ganti ? 'Password berhasil diganti.' : 'Profil disimpan.');
    }
}
