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
    /** Teks biasa menjadi paragraf <p> (baris kosong = paragraf baru) */
    function paragraf(?string $teks): string
    {
        $bagian = array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $teks) ?: []));

        return implode('', array_map(static fn ($b) => '<p>' . nl2br(esc($b)) . '</p>', $bagian));
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(?string $t): string
    {
        return \App\Models\BeritaModel::tanggal($t);
    }
}
