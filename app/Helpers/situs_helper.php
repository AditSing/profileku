<?php

/**
 * Helper tampilan website publik.
 */

if (! function_exists('huruf')) {
    /**
     * Pecah teks menjadi <span> per huruf untuk animasi tipografi.
     * Teks asli tetap terbaca pembaca layar lewat aria-label pada pembungkus.
     */
    function huruf(string $teks, int $mulai = 0): string
    {
        $out = '';
        $i   = $mulai;
        foreach (preg_split('//u', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $h) {
            $out .= $h === ' '
                ? '<span class="h h-spasi" aria-hidden="true"> </span>'
                : '<span class="h" aria-hidden="true" style="--i:' . $i++ . '">' . esc($h) . '</span>';
        }

        return $out;
    }
}

if (! function_exists('paragraf')) {
    /**
     * Teks biasa menjadi HTML sederhana (baris kosong = blok baru):
     * "## Judul" → <h2>, blok yang semua barisnya diawali "- " → <ul>, selain itu → <p>.
     */
    function paragraf(?string $teks): string
    {
        $bagian = array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $teks) ?: []));
        $html   = '';
        foreach ($bagian as $b) {
            $baris = preg_split('/\R/', $b) ?: [];
            if (count($baris) === 1 && str_starts_with($b, '## ')) {
                $html .= '<h2>' . esc(trim(substr($b, 3))) . '</h2>';
            } elseif ($baris && count(array_filter($baris, static fn ($l) => str_starts_with(ltrim($l), '- '))) === count($baris)) {
                $html .= '<ul>' . implode('', array_map(static fn ($l) => '<li>' . esc(trim(substr(ltrim($l), 2))) . '</li>', $baris)) . '</ul>';
            } else {
                $html .= '<p>' . nl2br(esc($b)) . '</p>';
            }
        }

        return $html;
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(?string $t): string
    {
        return \App\Models\BeritaModel::tanggal($t);
    }
}

if (! function_exists('json_ld')) {
    /** Tag <script type="application/ld+json"> dari array; nilai kosong dibuang */
    function json_ld(array $data): string
    {
        $bersih = static function ($v) use (&$bersih) {
            if (is_array($v)) {
                $v = array_map($bersih, $v);
                $v = array_filter($v, static fn ($x) => $x !== null && $x !== '' && $x !== []);

                return array_is_list($v) ? array_values($v) : $v;
            }

            return $v;
        };

        return '<script type="application/ld+json">' . json_encode($bersih($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
    }
}

if (! function_exists('remah_roti')) {
    /** Data terstruktur BreadcrumbList: [[nama, url], …] */
    function remah_roti(array $jejak): array
    {
        $item = [];
        foreach (array_values($jejak) as $i => [$nama, $url]) {
            $item[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $nama, 'item' => $url];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $item];
    }
}
