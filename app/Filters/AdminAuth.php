<?php

namespace App\Filters;

use App\Libraries\Akses;
use App\Libraries\Audit;
use App\Models\PengaturanModel;
use App\Models\PeranModel;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Penjaga dashboard: semua halaman /admin wajib login.
 * Akun yang masih memakai password awal diarahkan ke halaman Akun.
 */
class AdminAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('admin_id')) {
            return redirect()->to(site_url('admin/login'))->with('info', 'Silakan masuk terlebih dahulu.');
        }

        // Ambil akun & peran setiap permintaan: akun yang dinonaktifkan/dihapus langsung keluar,
        // dan perubahan peran langsung berlaku.
        $user  = model(UserModel::class)->find((int) $session->get('admin_id'));
        $peran = $user && $user['peran_id'] ? model(PeranModel::class)->find((int) $user['peran_id']) : null;
        if (! $user || ! $user['aktif'] || ! $peran) {
            $session->destroy();

            return redirect()->to(site_url('admin/login'))->with('info', 'Akun Anda tidak aktif atau tidak punya peran. Hubungi pemilik dashboard.');
        }
        Akses::set($user, $peran);

        $path = trim($request->getUri()->getPath(), '/');
        if ($session->get('harus_ganti_pw') && ! preg_match('#admin/(akun|logout)#', $path)) {
            return redirect()->to(site_url('admin/akun'))->with('peringatan', 'Demi keamanan, ganti password awal sebelum melanjutkan.');
        }

        // 2FA diwajibkan (menu Keamanan) tapi akun ini belum memasangnya
        if (self::wajib2fa($user, $peran) && ! preg_match('#admin/(akun|logout)#', $path)) {
            return redirect()->to(site_url('admin/akun') . '#dua')->with('peringatan', 'Pemilik dashboard mewajibkan verifikasi 2 langkah (Google Authenticator). Pasang dulu di bawah sebelum melanjutkan.');
        }

        // Cek akses per menu berdasarkan segmen URL: /admin/{segmen}/...
        $seg = explode('/', (string) preg_replace('#^.*?admin/?#', '', $path))[0] ?? '';
        if (! Akses::bolehRute(strtolower($seg))) {
            Audit::ditolak($request);
            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')->setStatusCode(403)->setJSON(['pesan' => 'Anda tidak punya akses untuk tindakan ini.']);
            }

            return redirect()->to(site_url('admin'))->with('error', 'Peran Anda (' . $peran['nama'] . ') tidak punya akses ke halaman itu.');
        }

        return null;
    }

    /** Apakah akun ini wajib memakai 2FA tapi belum memasangnya */
    public static function wajib2fa(array $user, array $peran): bool
    {
        if (! empty($user['totp_aktif'])) {
            return false;
        }
        $w = model(PengaturanModel::class)->ambil()['wajib_2fa'] ?? 'tidak';

        return $w === 'semua' || ($w === 'pemilik' && ($peran['kunci'] ?? '') === 'pemilik');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman dashboard tidak boleh disimpan di cache browser bersama
        $response->setHeader('Cache-Control', 'no-store, private');

        // Audit trail: catat tombol yang ditekan beserta perubahan datanya
        Audit::catatPermintaan($request, $response);

        return $response;
    }
}
