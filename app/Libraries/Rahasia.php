<?php

namespace App\Libraries;

use Throwable;

/**
 * Menyimpan data rahasia (kunci 2FA, secret reCAPTCHA) terenkripsi di database
 * memakai encryption.key di file .env. Bila kunci belum diatur, data disimpan apa adanya
 * dengan awalan "p:" dan otomatis terenkripsi saat disimpan ulang setelah kunci tersedia.
 */
class Rahasia
{
    public static function adaKunci(): bool
    {
        return (string) config('Encryption')->key !== '';
    }

    public static function kunci(string $teks): string
    {
        if (! self::adaKunci()) {
            return 'p:' . $teks;
        }

        return 'e:' . base64_encode(service('encrypter')->encrypt($teks));
    }

    public static function buka(?string $simpan): ?string
    {
        if ($simpan === null || $simpan === '') {
            return null;
        }
        if (str_starts_with($simpan, 'p:')) {
            return substr($simpan, 2);
        }
        if (str_starts_with($simpan, 'e:')) {
            try {
                return service('encrypter')->decrypt(base64_decode(substr($simpan, 2), true) ?: '');
            } catch (Throwable $e) {
                log_message('error', 'Data rahasia tidak bisa dibuka (encryption.key berubah?): {pesan}', ['pesan' => $e->getMessage()]);

                return null;
            }
        }

        return $simpan;
    }
}
