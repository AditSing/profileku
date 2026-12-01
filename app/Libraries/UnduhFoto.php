<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Mengunduh foto dari link Unsplash atau Pexels (situs foto gratis untuk komersial).
 * Hanya alamat dari situs-situs itu yang diterima, di setiap langkah redirect,
 * sehingga server tidak bisa diarahkan ke alamat lain.
 */
class UnduhFoto
{
    /** Host yang boleh dihubungi (termasuk tujuan redirect) */
    private const HOST = ['unsplash.com', 'images.unsplash.com', 'pexels.com', 'images.pexels.com'];

    private const MAKS_BYTE   = 15 * 1024 * 1024;
    private const MAKS_LOMPAT = 4;

    /**
     * Ubah link yang ditempel menjadi alamat file gambar.
     *
     * @return string alamat unduhan
     *
     * @throws RuntimeException pesan untuk pengguna
     */
    public static function alamat(string $url): string
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        $p    = parse_url($url);
        $host = strtolower(preg_replace('/^www\./', '', $p['host'] ?? ''));
        $path = rawurldecode($p['path'] ?? '');

        if ($host === 'plus.unsplash.com') {
            throw new RuntimeException('Foto Unsplash+ berbayar dan tidak bisa dipakai. Pilih foto bertombol "Download free".');
        }

        // Halaman foto Unsplash, mis. unsplash.com/photos/judul-foto-kBnRJJ7UkyM (ID = 11 karakter terakhir)
        if ($host === 'unsplash.com') {
            $seg = basename(rtrim($path, '/'));
            $bukanFoto = preg_match('#^/((?:[a-z]{2}/)?s/|@|collections/|t/|(?:[a-z]{2}/)?[^/]+/?$)#u', $path);
            if (! $bukanFoto && preg_match('/([A-Za-z0-9_-]{11})$/', $seg, $m)) {
                return 'https://unsplash.com/photos/' . $m[1] . '/download?force=true&w=2400';
            }

            throw new RuntimeException('Link Unsplash tidak dikenali. Buka halaman fotonya, lalu salin alamat dari address bar (unsplash.com/photos/…).');
        }

        // File gambar Unsplash langsung (klik kanan → Salin alamat gambar)
        if ($host === 'images.unsplash.com') {
            if (! preg_match('#^/photo-[A-Za-z0-9_-]+$#', $path)) {
                throw new RuntimeException('Alamat gambar Unsplash tidak dikenali.');
            }

            return 'https://images.unsplash.com' . $path . '?fm=jpg&q=85&w=2400';
        }

        // Halaman foto Pexels, mis. pexels.com/photo/judul-foto-1234567/ (juga versi bahasa: pexels.com/id-id/foto/…)
        if ($host === 'pexels.com') {
            if (preg_match('#/(?:[a-z]{2}-[a-z]{2}/)?(?:photo|foto)/(?:[^/]*-)?(\d{3,12})/?$#i', $path, $m)) {
                return self::pexels($m[1]);
            }

            throw new RuntimeException('Link Pexels tidak dikenali. Pakai link halaman foto (pexels.com/photo/…), bukan video.');
        }
        if ($host === 'images.pexels.com') {
            if (preg_match('#^/photos/(\d{3,12})/#', $path, $m)) {
                return self::pexels($m[1]);
            }

            throw new RuntimeException('Alamat gambar Pexels tidak dikenali.');
        }

        throw new RuntimeException('Hanya link foto dari Unsplash atau Pexels yang bisa dipakai (gratis untuk penggunaan komersial).');
    }

    private static function pexels(string $id): string
    {
        return 'https://images.pexels.com/photos/' . $id . '/pexels-photo-' . $id . '.jpeg?auto=compress&cs=tinysrgb&w=2400';
    }

    /**
     * Unduh foto ke file sementara. Pemanggil wajib menghapus file setelah dipakai.
     *
     * @throws RuntimeException
     */
    public static function unduh(string $linkTempel): string
    {
        $url = self::alamat($linkTempel);
        $tmp = tempnam(sys_get_temp_dir(), 'foto');

        try {
            for ($i = 0; $i <= self::MAKS_LOMPAT; $i++) {
                if (! self::hostBoleh($url)) {
                    throw new RuntimeException('Foto dialihkan ke alamat yang tidak diizinkan.');
                }
                [$kode, $lanjut] = self::ambil($url, $tmp);
                if ($kode >= 300 && $kode < 400 && $lanjut) {
                    $url = $lanjut;

                    continue;
                }
                if ($kode === 404) {
                    throw new RuntimeException('Foto tidak ditemukan. Mungkin sudah dihapus oleh pemiliknya.');
                }
                if ($kode !== 200) {
                    throw new RuntimeException('Situs foto menolak permintaan (kode ' . $kode . '). Coba salin alamat gambarnya: klik kanan foto → Salin alamat gambar.');
                }
                $info = @getimagesize($tmp);
                if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                    throw new RuntimeException('Link itu bukan foto JPG, PNG, atau WebP.');
                }
                if ($info[0] < 1000) {
                    throw new RuntimeException('Resolusi foto terlalu kecil (' . $info[0] . ' px). Pilih foto dengan lebar minimal 1000 px.');
                }

                return $tmp;
            }

            throw new RuntimeException('Terlalu banyak pengalihan saat mengunduh foto.');
        } catch (RuntimeException $e) {
            @unlink($tmp);

            throw $e;
        }
    }

    private static function hostBoleh(string $url): bool
    {
        $p = parse_url($url);

        return ($p['scheme'] ?? '') === 'https'
            && in_array(strtolower(preg_replace('/^www\./', '', $p['host'] ?? '')), self::HOST, true)
            && ! isset($p['port']) && ! isset($p['user']);
    }

    /** @return array{0:int,1:?string} kode HTTP dan alamat redirect */
    private static function ambil(string $url, string $tujuan): array
    {
        $fh = fopen($tujuan, 'wb');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE            => $fh,
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT  => 10,
            CURLOPT_TIMEOUT         => 40,
            CURLOPT_USERAGENT       => 'Mozilla/5.0 (compatible; DashboardFoto/1.0)',
            CURLOPT_HTTPHEADER      => ['Accept: image/jpeg,image/webp,image/png,*/*;q=0.5'],
            CURLOPT_NOPROGRESS      => false,
            CURLOPT_XFERINFOFUNCTION => static fn ($c, $total, $now) => ($total > self::MAKS_BYTE || $now > self::MAKS_BYTE) ? 1 : 0,
        ]);
        $ok     = curl_exec($ch);
        $kode   = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $lanjut = curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: null;
        $galat  = curl_errno($ch);
        curl_close($ch);
        fclose($fh);

        if (! $ok) {
            throw new RuntimeException($galat === CURLE_ABORTED_BY_CALLBACK
                ? 'Ukuran foto terlalu besar (lebih dari 15 MB).'
                : 'Gagal menghubungi situs foto. Coba lagi beberapa saat.');
        }

        return [$kode, $lanjut];
    }
}
