<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Mengolah foto (sampul artikel, screenshot proyek) dengan GD:
 *  - versi besar : dibatasi lebarnya
 *  - versi kecil : dipotong di sekitar titik fokus (kartu)
 * Keduanya disimpan sebagai JPG agar ringan.
 */
class FotoSlide
{
    public const FOLDER = FCPATH . 'uploads/berita/';
    private const BESAR = 1920;
    private const KECIL_W = 520;
    private const KECIL_H = 700;

    private string $folder;
    private int $besarW;
    private int $kecilW;
    private int $kecilH;

    /** Bawaan untuk slider; destinasi memakai folder dan ukuran sendiri */
    public function __construct(?string $folder = null, int $besarW = self::BESAR, int $kecilW = self::KECIL_W, int $kecilH = self::KECIL_H)
    {
        $this->folder = $folder ?? self::FOLDER;
        $this->besarW = $besarW;
        $this->kecilW = $kecilW;
        $this->kecilH = $kecilH;
        if (! is_dir($this->folder)) {
            @mkdir($this->folder, 0775, true);
        }
    }

    /** Nama file versi kecil (kartu), misalnya abc.jpg -> abc-kecil.jpg */
    public static function kecil(string $foto): string
    {
        return (string) preg_replace('/(\.[a-z0-9]+)$/i', '-kecil$1', $foto);
    }

    /** Sampul & gambar isi News: 1600 px + versi kecil 800 x 500 */
    public static function berita(): self
    {
        return new self(FCPATH . 'uploads/berita/', 1600, 800, 500);
    }

    /** Screenshot proyek: 1600 px + versi kecil 960 x 600 */
    public static function proyek(): self
    {
        return new self(FCPATH . 'uploads/proyek/', 1600, 960, 600);
    }

    /** Simpan foto upload, kembalikan nama file baru (mis. 6f1c2a….jpg) */
    public function simpan(UploadedFile $file, float $fx, float $fy): string
    {
        return $this->simpanDari($file->getTempName(), $fx, $fy);
    }

    /** Simpan foto dari file di server (mis. hasil unduhan link) */
    public function simpanDari(string $path, float $fx, float $fy): string
    {
        $src = $this->buka($path);
        $nama = bin2hex(random_bytes(8)) . '.jpg';

        $besar = $this->perkecil($src, $this->besarW);
        $this->tulis($besar, $this->folder . $nama);
        $this->buatKecil($besar, $this->folder . self::kecil($nama), $fx, $fy);

        if ($besar !== $src) {
            imagedestroy($besar);
        }
        imagedestroy($src);

        return $nama;
    }

    /** Buat ulang versi kecil saat titik fokus diubah tanpa ganti foto */
    public function ulangKecil(string $nama, float $fx, float $fy): void
    {
        $path = $this->folder . $nama;
        if (! is_file($path)) {
            return;
        }
        $img = $this->buka($path);
        $this->buatKecil($img, $this->folder . self::kecil($nama), $fx, $fy);
        imagedestroy($img);
    }

    /** Hapus file besar dan kecil */
    public function hapus(?string $nama): void
    {
        if (! $nama || basename($nama) !== $nama) {
            return;
        }
        foreach ([$nama, self::kecil($nama)] as $f) {
            if (is_file($this->folder . $f)) {
                @unlink($this->folder . $f);
            }
        }
    }

    private function buka(string $path)
    {
        UkuranGambar::periksa($path);
        $data = @file_get_contents($path);
        $img  = $data === false ? false : @imagecreatefromstring($data);
        if (! $img) {
            throw new RuntimeException('Foto tidak bisa dibaca. Gunakan JPG, PNG, atau WebP.');
        }
        // Ikuti orientasi kamera HP (EXIF) agar foto tidak miring
        if (function_exists('exif_read_data') && str_starts_with($data, "\xFF\xD8")) {
            $exif = @exif_read_data($path);
            $rot  = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;
            if ($rot) {
                $img = imagerotate($img, $rot, 0);
            }
        }

        return $img;
    }

    private function perkecil($img, int $maxW)
    {
        $w = imagesx($img);
        if ($w <= $maxW) {
            return $img;
        }

        return imagescale($img, $maxW, -1, IMG_BICUBIC);
    }

    private function buatKecil($img, string $tujuan, float $fx, float $fy): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $rasio = $this->kecilW / $this->kecilH;
        // Area potong terbesar dengan rasio kartu
        if ($w / $h > $rasio) {
            $ch = $h;
            $cw = (int) round($h * $rasio);
        } else {
            $cw = $w;
            $ch = (int) round($w / $rasio);
        }
        $x = (int) round(min(max($fx * $w - $cw / 2, 0), $w - $cw));
        $y = (int) round(min(max($fy * $h - $ch / 2, 0), $h - $ch));

        $out = imagecreatetruecolor($this->kecilW, $this->kecilH);
        imagecopyresampled($out, $img, 0, 0, $x, $y, $this->kecilW, $this->kecilH, $cw, $ch);
        $this->tulis($out, $tujuan);
        imagedestroy($out);
    }

    private function tulis($img, string $tujuan): void
    {
        // Latar putih untuk PNG transparan
        $w   = imagesx($img);
        $h   = imagesy($img);
        $bg  = imagecreatetruecolor($w, $h);
        imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
        imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
        imageinterlace($bg, true);
        if (! imagejpeg($bg, $tujuan, 82)) {
            throw new RuntimeException('Gagal menyimpan foto. Pastikan folder ' . str_replace(FCPATH, 'public/', $this->folder) . ' bisa ditulis.');
        }
        imagedestroy($bg);
    }
}
