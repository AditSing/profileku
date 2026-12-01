<?php

namespace App\Libraries;

use App\Models\PeranModel;

/**
 * Akses akun yang sedang login (diisi filter AdminAuth di setiap permintaan,
 * jadi perubahan peran langsung berlaku tanpa perlu login ulang).
 */
class Akses
{
    private static ?array $user  = null;
    private static ?array $peran = null;
    /** @var list<string> */
    private static array $daftar = [];

    /** Segmen URL dashboard => akses yang dibutuhkan ('pemilik' = khusus Pemilik, null = semua akun) */
    public const RUTE = [
        ''           => null, 'akun' => null, 'logout' => null,
        'proyek'     => 'proyek', 'berita' => 'berita', 'pesan' => 'pesan',
        'pengaturan' => 'pengaturan',
        'pengguna'   => 'pemilik', 'peran' => 'pemilik', 'backup' => 'pemilik',
        'keamanan'   => 'pemilik', 'audit' => 'pemilik',
    ];

    public static function set(array $user, array $peran): void
    {
        self::$user   = $user;
        self::$peran  = $peran;
        self::$daftar = PeranModel::daftarAkses($peran);
    }

    public static function boleh(?string $akses): bool
    {
        return $akses === null || in_array($akses, self::$daftar, true);
    }

    public static function pemilik(): bool
    {
        return (self::$peran['kunci'] ?? '') === 'pemilik';
    }

    /** Akses untuk segmen URL /admin/{segmen}; segmen tak dikenal hanya untuk Pemilik */
    public static function bolehRute(string $segmen): bool
    {
        return array_key_exists($segmen, self::RUTE) ? self::boleh(self::RUTE[$segmen]) : self::pemilik();
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function peran(): array
    {
        return self::$peran ?? [];
    }
}
