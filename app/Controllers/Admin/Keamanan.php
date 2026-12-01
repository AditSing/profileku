<?php

namespace App\Controllers\Admin;

use App\Libraries\Audit;
use App\Libraries\Rahasia;
use App\Libraries\Recaptcha;
use App\Models\PengaturanModel;
use App\Models\UserModel;

/** Pengaturan keamanan login: wajib 2FA dan reCAPTCHA (khusus Pemilik) */
class Keamanan extends BaseAdmin
{
    public const WAJIB = [
        'tidak'   => ['Tidak diwajibkan', 'Setiap anggota boleh memasang 2FA sendiri lewat Akun saya.'],
        'pemilik' => ['Wajib untuk Pemilik', 'Akun Pemilik harus memasang 2FA sebelum bisa memakai dashboard.'],
        'semua'   => ['Wajib untuk semua akun', 'Semua anggota tim harus memasang 2FA sebelum bisa memakai dashboard.'],
    ];

    public function index()
    {
        $p     = model(PengaturanModel::class)->ambil();
        $users = model(UserModel::class)->select('id, nama, email, totp_aktif, aktif')->orderBy('nama')->findAll();

        return $this->tampil('keamanan', [
            'p'          => $p,
            'users'      => $users,
            'secretAda'  => ! empty($p['recaptcha_secret']),
            'kunciEnkripsi' => Rahasia::adaKunci(),
        ], 'keamanan');
    }

    public function simpan2fa()
    {
        $w = (string) $this->request->getPost('wajib_2fa');
        if (! isset(self::WAJIB[$w])) {
            return redirect()->back();
        }
        model(PengaturanModel::class)->update(1, ['wajib_2fa' => $w]);

        return redirect()->to(site_url('admin/keamanan'))->with('ok', 'Aturan 2FA disimpan: ' . self::WAJIB[$w][0] . '.');
    }

    /**
     * reCAPTCHA: simpan kunci (otomatis nonaktif), aktifkan (harus lolos uji widget dulu
     * agar tidak terkunci karena kunci salah), atau matikan.
     */
    public function recaptcha()
    {
        $model = model(PengaturanModel::class);
        $p     = $model->ambil();
        $aksi  = (string) $this->request->getPost('aksi');

        if ($aksi === 'matikan') {
            $model->update(1, ['recaptcha_aktif' => 0]);
            Audit::keamanan('Mematikan reCAPTCHA di halaman login', 'keamanan');

            return redirect()->to(site_url('admin/keamanan') . '#recaptcha')->with('ok', 'reCAPTCHA dimatikan.');
        }

        if ($aksi === 'aktifkan') {
            if (empty($p['recaptcha_site']) || empty($p['recaptcha_secret'])) {
                return redirect()->to(site_url('admin/keamanan') . '#recaptcha')->with('error', 'Simpan site key dan secret key terlebih dahulu.');
            }
            $alasan = Recaptcha::periksa($this->request->getPost('g-recaptcha-response'), (string) Rahasia::buka($p['recaptcha_secret']), $this->request->getIPAddress());
            if ($alasan !== null) {
                Audit::keamanan('Gagal mengaktifkan reCAPTCHA: uji kunci tidak lolos', 'keamanan', 'gagal', $alasan);

                return redirect()->to(site_url('admin/keamanan') . '#recaptcha')->with('error', $alasan . ' Periksa kembali kuncinya.');
            }
            $model->update(1, ['recaptcha_aktif' => 1]);
            Audit::keamanan('Mengaktifkan reCAPTCHA di halaman login (kunci lolos uji)', 'keamanan');

            return redirect()->to(site_url('admin/keamanan') . '#recaptcha')->with('ok', 'reCAPTCHA aktif. Halaman login sekarang menampilkan "Saya bukan robot".');
        }

        // Simpan kunci
        $site   = trim((string) $this->request->getPost('recaptcha_site'));
        $secret = trim((string) $this->request->getPost('recaptcha_secret'));
        $pola   = '/^[A-Za-z0-9_-]{20,100}$/';
        if (! preg_match($pola, $site) || ($secret !== '' && ! preg_match($pola, $secret)) || ($secret === '' && empty($p['recaptcha_secret']))) {
            return redirect()->to(site_url('admin/keamanan') . '#recaptcha')->withInput()->with('error', 'Site key / secret key tidak valid. Salin dari halaman admin reCAPTCHA Google (tipe v2 "Saya bukan robot").');
        }
        $data = ['recaptcha_site' => $site, 'recaptcha_aktif' => 0];
        if ($secret !== '') {
            $data['recaptcha_secret'] = Rahasia::kunci($secret);
        }
        $model->update(1, $data);
        Audit::keamanan('Menyimpan kunci reCAPTCHA (perlu diuji sebelum aktif)', 'keamanan');

        return redirect()->to(site_url('admin/keamanan') . '#recaptcha')->with('ok', 'Kunci disimpan. Centang "Saya bukan robot" di bawah lalu klik Uji & aktifkan.');
    }
}
