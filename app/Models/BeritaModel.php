<?php

namespace App\Models;


/** Artikel: berita, tutorial, dan catatan pengembangan */
class BeritaModel extends ModelAudit
{
    protected $table         = 'berita';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['judul', 'slug', 'kategori', 'proyek_id', 'ringkasan', 'isi', 'sampul', 'status', 'terbit_at', 'penulis_id'];
    protected $useTimestamps = true;

    public const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /** Kategori bawaan bila pengaturan kosong */
    public const KATEGORI = ['Berita', 'Tutorial', 'Catatan dev'];

    /** Daftar kategori dari pengaturan (satu per baris) */
    public static function kategori(array $p): array
    {
        $k = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', (string) ($p['kategori_artikel'] ?? '')) ?: []))));

        return $k ?: self::KATEGORI;
    }

    /** Hanya yang sudah terbit dan waktunya sudah lewat */
    public function terbit(): self
    {
        return $this->where('status', 'terbit')->where('terbit_at <=', date('Y-m-d H:i:s'))->orderBy('terbit_at', 'DESC')->orderBy('id', 'DESC');
    }

    /** Slug unik dari judul */
    public function slugUnik(string $judul, ?int $kecuali = null): string
    {
        $dasar = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $judul) ?: $judul)), '-');
        $dasar = substr($dasar ?: 'artikel', 0, 150);
        $slug  = $dasar;
        for ($i = 2; ; $i++) {
            $q = $this->builder()->where('slug', $slug);
            if ($kecuali) {
                $q->where('id !=', $kecuali);
            }
            if (! $q->countAllResults()) {
                return $slug;
            }
            $slug = $dasar . '-' . $i;
        }
    }

    /** "1 Desember 2026" */
    public static function tanggal(?string $t): string
    {
        if (! $t || ! ($u = strtotime($t))) {
            return '';
        }

        return date('j', $u) . ' ' . self::BULAN[(int) date('n', $u)] . ' ' . date('Y', $u);
    }

    /** Perkiraan lama baca (menit) */
    public static function menitBaca(?string $html): int
    {
        return max(1, (int) round(str_word_count(strip_tags((string) $html)) / 200));
    }
}
