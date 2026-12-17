<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Ilustrasi 3D profil (PNG/WebP berlatar transparan).
 * Diolah ulang dengan GD menjadi WebP: transparansi dipertahankan, metadata dibuang,
 * tinggi dibatasi agar ringan.
 */
class Ilustrasi
{
    public const FOLDER = FCPATH . 'uploads/profil/';
    private const MAKS_TINGGI = 1400;

    public static function simpan(UploadedFile $file): string
    {
        UkuranGambar::periksa($file->getTempName());
        $data = @file_get_contents($file->getTempName());
        $img  = $data === false ? false : @imagecreatefromstring($data);
        if (! $img) {
            throw new RuntimeException('Gambar tidak bisa dibaca. Gunakan PNG atau WebP berlatar transparan.');
        }
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        $w = imagesx($img);
        $h = imagesy($img);
        if ($h > self::MAKS_TINGGI) {
            $baru = imagecreatetruecolor((int) round($w * self::MAKS_TINGGI / $h), self::MAKS_TINGGI);
            imagealphablending($baru, false);
            imagesavealpha($baru, true);
            imagefill($baru, 0, 0, imagecolorallocatealpha($baru, 0, 0, 0, 127));
            imagecopyresampled($baru, $img, 0, 0, 0, 0, imagesx($baru), imagesy($baru), $w, $h);
            imagedestroy($img);
            $img = $baru;
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);

        if (! is_dir(self::FOLDER)) {
            @mkdir(self::FOLDER, 0775, true);
        }
        $nama = bin2hex(random_bytes(8)) . '.webp';
        if (! imagewebp($img, self::FOLDER . $nama, 88)) {
            imagedestroy($img);
            throw new RuntimeException('Gagal menyimpan gambar. Pastikan folder public/uploads/profil bisa ditulis.');
        }
        imagedestroy($img);

        return $nama;
    }

    public static function hapus(?string $nama): void
    {
        if ($nama && basename($nama) === $nama && is_file(self::FOLDER . $nama)) {
            @unlink(self::FOLDER . $nama);
        }
    }
}
