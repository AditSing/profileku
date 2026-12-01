<?php

namespace App\Libraries;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Pembersih HTML dari editor WYSIWYG (daftar putih / allowlist).
 *
 * Hanya tag & atribut yang aman yang dipertahankan; tag lain dibuka (isinya dipertahankan),
 * tag berbahaya (script, style, iframe asing, form, dll.) dibuang beserta isinya.
 * Tautan hanya boleh http(s), mailto, tel, atau alamat relatif; gambar hanya dari situs sendiri.
 */
class BersihHtml
{
    /** tag => atribut yang diizinkan */
    private const TAG = [
        'p' => ['class'], 'br' => [], 'h2' => ['class'], 'h3' => ['class'], 'h4' => ['class'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'sub' => [], 'sup' => [],
        'blockquote' => ['class'], 'pre' => ['class', 'spellcheck'], 'code' => [], 'hr' => [],
        'ul' => [], 'ol' => [], 'li' => ['class', 'data-list'],
        'a' => ['href', 'title', 'target'],
        'img' => ['src', 'alt', 'width', 'height'],
        'iframe' => ['src', 'class', 'allowfullscreen', 'frameborder'],
        'span' => ['class'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    /** Dibuang beserta seluruh isinya */
    private const BUANG = ['script', 'style', 'noscript', 'template', 'object', 'embed', 'applet', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'link', 'meta', 'base', 'head', 'title', 'frame', 'frameset'];

    /** Kelas bawaan editor yang boleh tetap ada (perataan, indentasi, video, kode) */
    private const KELAS = '/^ql-(align-(center|right|justify)|indent-[1-8]|video|syntax|code-block(-container)?|size-(small|large|huge))$/';

    /** Video yang boleh disematkan */
    private const VIDEO = '#^https://(www\.)?(youtube\.com|youtube-nocookie\.com)/embed/[A-Za-z0-9_-]{6,20}(\?[A-Za-z0-9=&_.-]*)?$|^https://player\.vimeo\.com/video/\d{4,12}(\?[A-Za-z0-9=&_.-]*)?$#';

    public static function bersihkan(string $html, int $maks = 200000): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $html = mb_substr($html, 0, $maks);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $lama = libxml_use_internal_errors(true);
        // Bungkus agar teks UTF-8 terbaca benar dan tidak ada <html>/<body> tambahan di hasil
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__akar">' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $akar = $dom->getElementById('__akar');
        if (! $akar) {
            return '';
        }
        self::jalani($akar);

        $hasil = '';
        foreach (iterator_to_array($akar->childNodes) as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }
        // Paragraf kosong berlebih dari editor dirapikan
        $hasil = preg_replace('#(<p><br></p>\s*){3,}#', '<p><br></p>', $hasil);

        return trim((string) $hasil);
    }

    /** Teks polos dari HTML (untuk ringkasan & deskripsi meta) */
    public static function teks(string $html, int $panjang = 160): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>', '</h2>', '</h3>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return mb_strlen($t) > $panjang ? rtrim(mb_substr($t, 0, $panjang - 1)) . '…' : $t;
    }

    private static function jalani(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $anak) {
            if ($anak->nodeType === XML_COMMENT_NODE || $anak->nodeType === XML_PI_NODE || $anak->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($anak);
                continue;
            }
            if (! $anak instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($anak->tagName);

            if (in_array($tag, self::BUANG, true)) {
                $node->removeChild($anak);
                continue;
            }
            if (! isset(self::TAG[$tag])) {
                // Tag tak dikenal: buka bungkusnya, pertahankan isi yang sudah dibersihkan
                self::jalani($anak);
                while ($anak->firstChild) {
                    $node->insertBefore($anak->firstChild, $anak);
                }
                $node->removeChild($anak);
                continue;
            }

            self::rapikanAtribut($anak, $tag);
            if ($tag === 'span' && ! $anak->hasAttributes()) {
                // <span> tanpa kelas tidak berguna (mis. penanda daftar dari editor): buka bungkusnya
                self::jalani($anak);
                while ($anak->firstChild) {
                    $node->insertBefore($anak->firstChild, $anak);
                }
                $node->removeChild($anak);
                continue;
            }
            if ($tag === 'iframe' && ! $anak->hasAttribute('src')) {
                $node->removeChild($anak);
                continue;
            }
            if ($tag === 'img' && ! $anak->hasAttribute('src')) {
                $node->removeChild($anak);
                continue;
            }
            self::jalani($anak);
        }
    }

    private static function rapikanAtribut(DOMElement $el, string $tag): void
    {
        $boleh = self::TAG[$tag];
        foreach (iterator_to_array($el->attributes) as $atr) {
            $nama  = strtolower($atr->name);
            $nilai = trim($atr->value);
            if (! in_array($nama, $boleh, true)) {
                $el->removeAttribute($atr->name);
                continue;
            }
            switch ($nama) {
                case 'href':
                    if (! self::urlAman($nilai, false)) {
                        $el->removeAttribute($atr->name);
                    }
                    break;
                case 'src':
                    $ok = $tag === 'iframe' ? (bool) preg_match(self::VIDEO, $nilai) : self::urlAman($nilai, true);
                    if (! $ok) {
                        $el->removeAttribute($atr->name);
                    }
                    break;
                case 'class':
                    $kelas = array_filter(preg_split('/\s+/', $nilai), static fn ($k) => preg_match(self::KELAS, $k));
                    $kelas ? $el->setAttribute('class', implode(' ', $kelas)) : $el->removeAttribute('class');
                    break;
                case 'width':
                case 'height':
                    if (! preg_match('/^\d{1,4}$/', $nilai)) {
                        $el->removeAttribute($atr->name);
                    }
                    break;
                case 'target':
                    $el->setAttribute('target', '_blank');
                    break;
                case 'data-list':
                    if (! in_array($nilai, ['bullet', 'ordered', 'checked', 'unchecked'], true)) {
                        $el->removeAttribute($atr->name);
                    }
                    break;
                case 'spellcheck':
                case 'allowfullscreen':
                case 'frameborder':
                    $el->setAttribute($atr->name, $nama === 'frameborder' ? '0' : ($nama === 'spellcheck' ? 'false' : 'true'));
                    break;
            }
        }
        if ($tag === 'a') {
            // Tautan ke luar selalu dibuka di tab baru tanpa memberi akses ke halaman ini
            $href = $el->getAttribute('href');
            if ($href !== '' && preg_match('#^https?://#i', $href) && ! str_starts_with($href, rtrim(base_url('/'), '/'))) {
                $el->setAttribute('target', '_blank');
            }
            if ($el->getAttribute('target') === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer nofollow');
            }
        }
        if ($tag === 'img') {
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
        }
        if ($tag === 'iframe') {
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            $el->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
        }
    }

    /**
     * @param bool $gambar true untuk src gambar: hanya file dari situs sendiri (uploads/berita)
     */
    private static function urlAman(string $url, bool $gambar): bool
    {
        // Buang karakter kontrol & spasi yang bisa dipakai menyamarkan skema (mis. "java\nscript:")
        $bersih = preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($bersih === '' || strlen($bersih) > 2000) {
            return false;
        }
        if ($gambar) {
            $situs = rtrim(base_url('/'), '/');
            $jalur = str_starts_with($bersih, $situs) ? substr($bersih, strlen($situs)) : $bersih;

            return (bool) preg_match('#^/uploads/berita/[A-Za-z0-9._-]+\.(jpe?g|png|webp)$#i', $jalur);
        }
        if (preg_match('#^(https?:|mailto:|tel:)#i', $bersih)) {
            return true;
        }

        // Alamat relatif (tanpa skema), bukan //domain-lain
        return (bool) preg_match('#^(/(?!/)|\#|[A-Za-z0-9._~-]+(/|$))#', $bersih) && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $bersih);
    }
}
