<?php

namespace App\Models;

use App\Libraries\FotoSlide;

/** Proyek / aplikasi yang ditampilkan di portofolio */
class ProyekModel extends ModelAudit
{
    protected $table         = 'proyek';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama', 'slug', 'kategori', 'tagline', 'deskripsi', 'fitur', 'teknologi', 'url_demo', 'url_repo', 'status', 'tahun', 'foto', 'warna', 'unggulan', 'urutan', 'aktif'];
    protected $useTimestamps = true;

    public const STATUS = [
        'online'      => 'Online',
        'dikembangkan' => 'Sedang dikembangkan',
        'arsip'       => 'Arsip',
    ];

    /** Proyek yang tampil di website, urut */
    public function tampil(): self
    {
        return $this->where('aktif', 1)->orderBy('urutan')->orderBy('id', 'DESC');
    }

    public function slugUnik(string $teks, ?int $kecuali = null): string
    {
        $dasar = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $teks) ?: $teks)), '-');
        $dasar = substr($dasar ?: 'proyek', 0, 90);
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

    /** Alt text gambar proyek: nama + tagline, mis. "Tampilan Nusantara Trip: Website agen travel Jawa & Bali …" */
    public static function altFoto(array $pr): string
    {
        $tagline = trim((string) ($pr['tagline'] ?? ''));

        return mb_strimwidth('Tampilan ' . ($pr['nama'] ?? 'proyek') . ($tagline !== '' ? ': ' . rtrim($tagline, '.') : ''), 0, 125, '…');
    }

    /** @return list<string> */
    public static function teknologi(array $pr): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) ($pr['teknologi'] ?? '')))));
    }

    /** @return list<string> */
    public static function fitur(array $pr): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($pr['fitur'] ?? '')) ?: [])));
    }

    public static function foto(array $pr, bool $kecil = true): string
    {
        $f = $pr['foto'] ?? null;

        return $f ? base_url('uploads/proyek/' . rawurlencode($kecil ? FotoSlide::kecil($f) : $f)) : '';
    }

    /** Alamat tanpa https://, untuk label tombol */
    public static function domain(?string $url): string
    {
        return rtrim((string) preg_replace('#^https?://(www\.)?#i', '', (string) $url), '/');
    }
}
