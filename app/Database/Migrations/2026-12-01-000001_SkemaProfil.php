<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Skema lengkap profileku: akun & peran, profil (pengaturan), proyek, artikel,
 * pesan dari form kontak, dan audit trail.
 */
class SkemaProfil extends Migration
{
    private array $waktu = [
        'created_at' => ['type' => 'DATETIME', 'null' => true],
        'updated_at' => ['type' => 'DATETIME', 'null' => true],
    ];

    public function up(): void
    {
        // ---------- Peran ----------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'kunci'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'akses'      => ['type' => 'TEXT', 'null' => true],
        ] + $this->waktu);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kunci');
        $this->forge->createTable('peran');

        // ---------- Akun dashboard ----------
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'password_hash'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'totp_secret'    => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
            'totp_aktif'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'totp_langkah'   => ['type' => 'BIGINT', 'null' => true],
            'kode_cadangan'  => ['type' => 'TEXT', 'null' => true],
            'peran_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'aktif'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'harus_ganti_pw' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'last_login_at'  => ['type' => 'DATETIME', 'null' => true],
        ] + $this->waktu);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users');

        // ---------- Profil & pengaturan: selalu satu baris (id = 1) ----------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true],
            'nama_situs'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'peran_singkat'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'logo'             => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'hero_sapaan'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'hero_kata1'       => ['type' => 'VARCHAR', 'constraint' => 14, 'null' => true],
            'hero_kata2'       => ['type' => 'VARCHAR', 'constraint' => 14, 'null' => true],
            'hero_kata3'       => ['type' => 'VARCHAR', 'constraint' => 14, 'null' => true],
            'hero_teks'        => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true],
            'foto_hero'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'foto_tentang'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'tentang_judul'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'bio'              => ['type' => 'TEXT', 'null' => true],
            'keahlian'         => ['type' => 'TEXT', 'null' => true],
            'proyek_judul'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'proyek_teks'      => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true],
            'artikel_judul'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'artikel_teks'     => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true],
            'kategori_artikel' => ['type' => 'TEXT', 'null' => true],
            'kontak_judul1'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'kontak_judul2'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'kontak_teks'      => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'whatsapp'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'github'           => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'linkedin'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'instagram'        => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'meta_deskripsi'   => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'footer'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'backup_otomatis'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'wajib_2fa'        => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'tidak'],
            'recaptcha_aktif'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'recaptcha_site'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'recaptcha_secret' => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pengaturan');

        // ---------- Proyek / aplikasi ----------
        $this->forge->addField([
            'id'        => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'kategori'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'tagline'   => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'deskripsi' => ['type' => 'TEXT', 'null' => true],
            'fitur'     => ['type' => 'TEXT', 'null' => true],
            'teknologi' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'url_demo'  => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'url_repo'  => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'status'    => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'online'],
            'tahun'     => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'foto'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'warna'     => ['type' => 'VARCHAR', 'constraint' => 7, 'default' => '#4A2C1A'],
            'unggulan'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'urutan'    => ['type' => 'INT', 'default' => 10],
            'aktif'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $this->waktu);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('proyek');

        // ---------- Artikel (tabel "berita") ----------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'judul'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'slug'       => ['type' => 'VARCHAR', 'constraint' => 180],
            'kategori'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'proyek_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'ringkasan'  => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'isi'        => ['type' => 'MEDIUMTEXT', 'null' => true],
            'sampul'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draf'],
            'terbit_at'  => ['type' => 'DATETIME', 'null' => true],
            'penulis_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ] + $this->waktu);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['status', 'terbit_at']);
        $this->forge->addKey('proyek_id');
        $this->forge->createTable('berita');

        // ---------- Pesan dari form kontak ----------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'isi'        => ['type' => 'TEXT'],
            'ip'         => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'dibaca'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ] + $this->waktu);
        $this->forge->addKey('id', true);
        $this->forge->addKey('dibaca');
        $this->forge->createTable('pesan');

        // ---------- Audit trail ----------
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'waktu'      => ['type' => 'DATETIME'],
            'user_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'user_nama'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'user_email' => ['type' => 'VARCHAR', 'constraint' => 254, 'null' => true],
            'peran'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'aksi'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'modul'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 500],
            'hasil'      => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'berhasil'],
            'pesan'      => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'tombol'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'perubahan'  => ['type' => 'MEDIUMTEXT', 'null' => true],
            'metode'     => ['type' => 'VARCHAR', 'constraint' => 8, 'null' => true],
            'url'        => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'ip'         => ['type' => 'VARCHAR', 'constraint' => 45],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('waktu');
        $this->forge->addKey('user_id');
        $this->forge->addKey('aksi');
        $this->forge->createTable('audit_log', true);
    }

    public function down(): void
    {
        foreach (['audit_log', 'pesan', 'berita', 'proyek', 'pengaturan', 'users', 'peran'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
