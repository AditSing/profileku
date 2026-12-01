<?php

namespace App\Models;


/** Peran akun dashboard dan daftar akses yang bisa diberikan */
class PeranModel extends ModelAudit
{
    protected $table         = 'peran';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama', 'keterangan', 'kunci', 'akses'];
    protected $useTimestamps = true;

    /**
     * Akses yang bisa dicentang per peran: kunci => [label, grup].
     * Tim & akun, Peran, dan Backup sengaja tidak ada di sini: khusus Pemilik,
     * agar akun lain tidak bisa menaikkan aksesnya sendiri.
     */
    public const AKSES = [
        'proyek'        => ['Proyek / aplikasi', 'Konten website'],
        'berita'        => ['Artikel: tulis & edit draf', 'Publikasi'],
        'terbit_berita' => ['Artikel: terbitkan, edit & hapus artikel terbit', 'Publikasi'],
        'pesan'         => ['Pesan masuk dari form kontak', 'Kotak masuk'],
        'pengaturan'    => ['Profil, hero & kontak', 'Pengaturan'],
    ];

    /** @return list<string> */
    public static function daftarAkses(array $peran): array
    {
        if (($peran['kunci'] ?? '') === 'pemilik') {
            return array_merge(array_keys(self::AKSES), ['pemilik']);
        }

        return array_values(array_intersect(json_decode((string) ($peran['akses'] ?? '[]'), true) ?: [], array_keys(self::AKSES)));
    }
}
