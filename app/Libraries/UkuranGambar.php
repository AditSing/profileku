<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Menolak gambar beresolusi berlebihan SEBELUM dibuka oleh GD.
 * File kecil bisa menyimpan dimensi raksasa (mis. PNG 30.000 x 30.000) yang
 * saat dibuka memakan memori berlipat-lipat dan menggagalkan proses.
 */
final class UkuranGambar
{
    public const MAKS_SISI   = 8000;       // piksel per sisi
    public const MAKS_PIKSEL = 40000000;   // sekitar 40 megapiksel

    public static function periksa(string $path): void
    {
        $info = @getimagesize($path);
        if ($info === false) {
            throw new RuntimeException('File bukan gambar yang bisa dibaca. Gunakan JPG, PNG, atau WebP.');
        }
        [$w, $h] = $info;
        if ($w < 1 || $h < 1 || $w > self::MAKS_SISI || $h > self::MAKS_SISI || $w * $h > self::MAKS_PIKSEL) {
            throw new RuntimeException(sprintf(
                'Resolusi gambar %d x %d piksel terlalu besar. Maksimal %d piksel per sisi.',
                $w, $h, self::MAKS_SISI
            ));
        }
    }
}
