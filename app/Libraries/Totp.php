<?php

namespace App\Libraries;

/**
 * Kode 6 digit Google Authenticator / Microsoft Authenticator / Authy (TOTP, RFC 6238).
 * Tidak memakai layanan pihak ketiga: kunci rahasia tidak pernah keluar dari server ini.
 */
class Totp
{
    private const ABJAD = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public const PERIODE = 30;

    /** Kunci rahasia baru (160 bit, base32) */
    public static function kunciBaru(): string
    {
        return self::base32(random_bytes(20));
    }

    /** Kode untuk langkah waktu tertentu */
    public static function kode(string $kunci, int $langkah): string
    {
        $h   = hash_hmac('sha1', pack('J', $langkah), self::dariBase32($kunci), true);
        $o   = ord($h[19]) & 0x0F;
        $bin = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);

        return str_pad((string) ($bin % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Cocokkan kode (toleransi ±30 detik untuk jam HP yang sedikit meleset).
     * Kode yang sudah pernah dipakai ($terakhir) ditolak agar tidak bisa dipakai ulang.
     *
     * @return int|null langkah waktu yang cocok, atau null bila salah
     */
    public static function cocok(string $kunci, string $kode, ?int $terakhir = null, ?int $waktu = null): ?int
    {
        $kode = preg_replace('/\D/', '', $kode);
        if (strlen($kode) !== 6) {
            return null;
        }
        $kini = intdiv($waktu ?? time(), self::PERIODE);
        foreach ([0, -1, 1] as $g) {
            $l = $kini + $g;
            if (hash_equals(self::kode($kunci, $l), $kode)) {
                return ($terakhir !== null && $l <= $terakhir) ? null : $l;
            }
        }

        return null;
    }

    /** Alamat otpauth:// untuk QR code */
    public static function uri(string $kunci, string $akun, string $penerbit): string
    {
        $penerbit = trim(str_replace(':', '', $penerbit)) ?: 'Dashboard';

        return 'otpauth://totp/' . rawurlencode($penerbit) . ':' . rawurlencode($akun)
            . '?secret=' . $kunci . '&issuer=' . rawurlencode($penerbit) . '&algorithm=SHA1&digits=6&period=' . self::PERIODE;
    }

    /** Kunci ditampilkan per 4 huruf agar mudah diketik manual */
    public static function tampil(string $kunci): string
    {
        return trim(chunk_split($kunci, 4, ' '));
    }

    /**
     * 10 kode cadangan sekali pakai, format xxxx-xxxx.
     *
     * @return array{0: list<string>, 1: list<string>} [kode asli untuk ditampilkan sekali, hash untuk disimpan]
     */
    public static function kodeCadangan(int $jumlah = 10): array
    {
        $huruf = 'abcdefghjkmnpqrstuvwxyz23456789';
        $asli  = [];
        while (count($asli) < $jumlah) {
            $k = '';
            for ($i = 0; $i < 8; $i++) {
                $k .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
            $asli[] = substr($k, 0, 4) . '-' . substr($k, 4);
        }
        $hash = array_map(static fn ($k) => password_hash($k, PASSWORD_DEFAULT), $asli);

        return [$asli, $hash];
    }

    /**
     * Pakai satu kode cadangan.
     *
     * @return list<string>|null sisa hash bila cocok, null bila tidak
     */
    public static function pakaiCadangan(string $kode, array $hash): ?array
    {
        $kode = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $kode));
        if (strlen($kode) !== 8) {
            return null;
        }
        $kode = substr($kode, 0, 4) . '-' . substr($kode, 4);
        foreach ($hash as $i => $h) {
            if (password_verify($kode, $h)) {
                unset($hash[$i]);

                return array_values($hash);
            }
        }

        return null;
    }

    private static function base32(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $b) {
            $out .= self::ABJAD[bindec(str_pad($b, 5, '0'))];
        }

        return $out;
    }

    private static function dariBase32(string $s): string
    {
        $s    = strtoupper((string) preg_replace('/[^A-Za-z2-7]/', '', $s));
        $bits = '';
        foreach (str_split($s) as $c) {
            $bits .= str_pad(decbin(strpos(self::ABJAD, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $b) {
            if (strlen($b) === 8) {
                $out .= chr(bindec($b));
            }
        }

        return $out;
    }
}
