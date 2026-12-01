<?php

namespace App\Models;

/** Profil & pengaturan: satu baris dengan id = 1 */
class PengaturanModel extends ModelAudit
{
    protected $table         = 'pengaturan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'nama_situs', 'peran_singkat', 'logo', 'hero_sapaan', 'hero_kata1', 'hero_kata2', 'hero_kata3', 'hero_teks',
        'foto_hero', 'foto_tentang', 'tentang_judul', 'bio', 'keahlian',
        'proyek_judul', 'proyek_teks', 'artikel_judul', 'artikel_teks', 'kategori_artikel',
        'kontak_judul1', 'kontak_judul2', 'kontak_teks', 'email', 'whatsapp', 'github', 'linkedin', 'instagram',
        'meta_deskripsi', 'footer',
        'backup_otomatis', 'wajib_2fa', 'recaptcha_aktif', 'recaptcha_site', 'recaptcha_secret',
    ];
    protected $useTimestamps = true;
    protected $createdField  = '';

    public function ambil(): array
    {
        return $this->find(1) ?? ['nama_situs' => 'profileku'];
    }

    /** Field yang masih kosong atau masih berisi contoh, misalnya [EMAIL] */
    public static function belumDiisi(?string $nilai): bool
    {
        $nilai = trim((string) $nilai);

        return $nilai === '' || str_contains($nilai, '[') || str_contains(strtoupper($nilai), 'XXX');
    }

    /** Alamat ilustrasi 3D: unggahan dari dashboard, atau gambar bawaan */
    public static function ilustrasi(array $p, string $jenis): string
    {
        $f = $p['foto_' . $jenis] ?? null;

        return $f ? base_url('uploads/profil/' . rawurlencode($f)) : base_url('images/avatar-' . ($jenis === 'hero' ? 'berdiri' : 'duduk') . '.webp');
    }

    /** Daftar keahlian (satu per baris) */
    public static function keahlian(array $p): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($p['keahlian'] ?? '')) ?: [])));
    }
}
