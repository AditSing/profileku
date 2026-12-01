<?php

namespace App\Controllers\Admin;

use App\Libraries\Audit;
use App\Libraries\Rahasia;
use App\Libraries\Recaptcha;
use App\Libraries\Totp;
use App\Models\PengaturanModel;
use App\Models\PeranModel;
use App\Models\UserModel;
use Config\Services;

class Auth extends BaseAdmin
{
    /** Batas waktu mengisi kode 2FA setelah password benar */
    private const BATAS_2FA = 300;

    public function login()
    {
        if (session('admin_id')) {
            return redirect()->to(site_url('admin'));
        }
        $p = model(PengaturanModel::class)->ambil();

        return view('admin/login', ['pengaturan' => $p, 'recaptcha' => Recaptcha::aktif($p) ? $p['recaptcha_site'] : null]);
    }

    public function masuk()
    {
        $ip    = $this->request->getIPAddress();
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $gagal = function (string $alasan, ?array $user = null, string $pesan = 'Email atau password salah.') use ($email) {
            Audit::catat('login_gagal', 'Login gagal: ' . $alasan, ['modul' => 'login', 'hasil' => 'gagal', 'user' => $user, 'email' => mb_substr($email, 0, 254), 'peran' => null, 'tombol' => 'Masuk']);

            return redirect()->back()->withInput()->with('error', $pesan);
        };

        // Batasi percobaan login: 5 kali per menit per alamat IP
        $throttler = Services::throttler();
        if (! $throttler->check('login-' . md5($ip), 5, MINUTE)) {
            return $gagal('terlalu banyak percobaan dari IP ini', null, 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        }

        $p = model(PengaturanModel::class)->ambil();
        if (Recaptcha::aktif($p)) {
            $alasan = Recaptcha::periksa($this->request->getPost('g-recaptcha-response'), (string) Rahasia::buka($p['recaptcha_secret']), $ip);
            if ($alasan !== null) {
                return $gagal('reCAPTCHA tidak lolos', null, $alasan);
            }
        }

        $pass = (string) $this->request->getPost('password');
        if ($email === '' || $pass === '' || strlen($email) > 254 || strlen($pass) > 200) {
            return $gagal('email/password kosong atau terlalu panjang');
        }
        // Batas tambahan per akun (melawan tebak password dari banyak IP): 20 kali per jam
        if (! $throttler->check('login-akun-' . md5($email), 20, HOUR)) {
            return $gagal('terlalu banyak percobaan untuk akun ini', null, 'Terlalu banyak percobaan untuk akun ini. Coba lagi nanti.');
        }
        $users = model(UserModel::class);
        $user  = $users->where('email', $email)->first();

        // Selalu jalankan password_verify agar waktu respons sama, baik email terdaftar maupun tidak
        $hash  = $user['password_hash'] ?? '$2y$10$09XoLH9UT23LFB0I9q.EPecsmd12ED8iIWuPFbaiQ6i6b8u28fIqS';
        $cocok = password_verify($pass, $hash);
        if (! $user || ! $cocok || ! $user['aktif']) {
            log_message('warning', 'Login dashboard gagal untuk {email} dari {ip}', ['email' => $email, 'ip' => $ip]);

            return $gagal(! $user ? 'email tidak terdaftar' : (! $cocok ? 'password salah' : 'akun nonaktif'), $user ?: null);
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->update($user['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
        }

        // Akun dengan 2FA: password benar, lanjut minta kode dari aplikasi authenticator
        if ($user['totp_aktif'] && $user['totp_secret']) {
            session()->regenerate(true);
            session()->set('pra2fa', ['id' => (int) $user['id'], 'waktu' => time(), 'salah' => 0]);

            return redirect()->to(site_url('admin/login/2fa'));
        }

        return $this->selesai($user, 'password');
    }

    /** Halaman kode 2FA */
    public function dua()
    {
        if (! $this->pra2fa()) {
            return redirect()->to(site_url('admin/login'))->with('info', 'Waktu memasukkan kode habis. Silakan masuk lagi.');
        }

        return view('admin/login_2fa', ['pengaturan' => model(PengaturanModel::class)->ambil()]);
    }

    public function verifikasiDua()
    {
        $pra = $this->pra2fa();
        if (! $pra) {
            return redirect()->to(site_url('admin/login'))->with('info', 'Waktu memasukkan kode habis. Silakan masuk lagi.');
        }
        $users = model(UserModel::class);
        $user  = $users->find($pra['id']);
        if (! $user || ! $user['aktif'] || ! $user['totp_aktif']) {
            session()->remove('pra2fa');

            return redirect()->to(site_url('admin/login'));
        }
        if (! Services::throttler()->check('login-2fa-' . $user['id'], 5, MINUTE)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan. Tunggu satu menit.');
        }

        $kode  = trim((string) $this->request->getPost('kode'));
        $cara  = null;
        $kunci = Rahasia::buka($user['totp_secret']);
        if (preg_match('/^\d[\d ]{5,7}$/', $kode) && $kunci) {
            $langkah = Totp::cocok($kunci, $kode, $user['totp_langkah'] !== null ? (int) $user['totp_langkah'] : null);
            if ($langkah !== null) {
                $users->update($user['id'], ['totp_langkah' => $langkah]);
                $cara = 'password + Google Authenticator';
            }
        } elseif ($kode !== '') {
            $sisa = Totp::pakaiCadangan($kode, json_decode((string) $user['kode_cadangan'], true) ?: []);
            if ($sisa !== null) {
                $users->update($user['id'], ['kode_cadangan' => json_encode($sisa)]);
                $cara = 'password + kode cadangan (sisa ' . count($sisa) . ')';
            }
        }

        if ($cara === null) {
            $pra['salah']++;
            Audit::catat('login_gagal', 'Login gagal: kode 2FA salah (percobaan ke-' . $pra['salah'] . ')', ['modul' => 'login', 'hasil' => 'gagal', 'user' => $user, 'peran' => null, 'tombol' => 'Verifikasi']);
            if ($pra['salah'] >= 5) {
                session()->remove('pra2fa');

                return redirect()->to(site_url('admin/login'))->with('error', 'Kode salah 5 kali. Silakan masuk ulang dari awal.');
            }
            session()->set('pra2fa', $pra);

            return redirect()->back()->with('error', 'Kode salah atau sudah kedaluwarsa. Pastikan jam di HP sudah otomatis.');
        }

        session()->remove('pra2fa');

        return $this->selesai($users->find($user['id']), $cara);
    }

    public function keluar()
    {
        Audit::catat('logout', 'Logout dari dashboard', ['modul' => 'logout', 'tombol' => 'Keluar']);
        session()->destroy();

        return redirect()->to(site_url('admin/login'))->with('info', 'Anda sudah keluar.');
    }

    private function selesai(array $user, string $cara)
    {
        model(UserModel::class)->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        session()->regenerate(true);
        session()->set([
            'admin_id'       => (int) $user['id'],
            'admin_nama'     => $user['nama'],
            'harus_ganti_pw' => (bool) $user['harus_ganti_pw'],
        ]);
        $peran = $user['peran_id'] ? model(PeranModel::class)->find((int) $user['peran_id']) : null;
        Audit::catat('login', 'Login berhasil (' . $cara . ')', ['modul' => 'login', 'user' => $user, 'peran' => $peran['nama'] ?? null, 'tombol' => str_contains($cara, '+') ? 'Verifikasi' : 'Masuk']);

        return redirect()->to(site_url('admin'));
    }

    private function pra2fa(): ?array
    {
        $pra = session('pra2fa');
        if (! is_array($pra) || ($pra['waktu'] ?? 0) < time() - self::BATAS_2FA) {
            session()->remove('pra2fa');

            return null;
        }

        return $pra;
    }
}
