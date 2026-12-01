<?php

namespace App\Libraries;

use App\Models\PengaturanModel;
use Throwable;

/** Google reCAPTCHA v2 ("Saya bukan robot") untuk halaman login dashboard */
class Recaptcha
{
    /** Aktif dan kuncinya lengkap */
    public static function aktif(?array $p = null): bool
    {
        $p ??= model(PengaturanModel::class)->ambil();

        return ! empty($p['recaptcha_aktif']) && ! empty($p['recaptcha_site']) && ! empty($p['recaptcha_secret']);
    }

    /**
     * Periksa jawaban widget ke server Google.
     *
     * @return string|null null bila lolos, atau alasan gagal
     */
    public static function periksa(?string $token, string $secret, string $ip): ?string
    {
        if (! is_string($token) || $token === '' || strlen($token) > 4000) {
            return 'Centang kotak "Saya bukan robot" terlebih dahulu.';
        }
        try {
            $res = service('curlrequest', ['timeout' => 6, 'connect_timeout' => 4, 'http_errors' => false])
                ->post('https://www.google.com/recaptcha/api/siteverify', ['form_params' => [
                    'secret' => $secret, 'response' => $token, 'remoteip' => $ip,
                ]]);
            $j = json_decode((string) $res->getBody(), true);
        } catch (Throwable $e) {
            log_message('error', 'reCAPTCHA tidak bisa dihubungi: {pesan}', ['pesan' => $e->getMessage()]);

            return 'Pemeriksaan reCAPTCHA sedang tidak bisa dihubungi. Coba lagi sebentar.';
        }
        if (! is_array($j) || empty($j['success'])) {
            $kode = implode(', ', (array) ($j['error-codes'] ?? []));
            if (str_contains($kode, 'invalid-input-secret')) {
                return 'Secret key reCAPTCHA salah.';
            }

            return 'Verifikasi reCAPTCHA gagal' . ($kode ? ' (' . $kode . ')' : '') . '. Coba centang ulang.';
        }

        return null;
    }
}
