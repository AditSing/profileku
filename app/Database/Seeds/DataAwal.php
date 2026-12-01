<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Isi awal profileku: peran, satu akun Pemilik, profil, proyek Nusantara Trip, dan 3 draf artikel.
 *
 * Jalankan: php spark db:seed DataAwal
 * Email & password admin bisa diatur lewat variabel lingkungan ADMIN_EMAIL dan ADMIN_PASSWORD.
 * Tanpa ADMIN_PASSWORD, password acak dibuat dan ditampilkan sekali di layar.
 */
class DataAwal extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('users')->countAllResults() > 0) {
            CLI::write('Data awal sudah ada, seeder dilewati.', 'yellow');

            return;
        }

        $now = date('Y-m-d H:i:s');
        $t   = ['created_at' => $now, 'updated_at' => $now];

        // ---------- Peran ----------
        $this->db->table('peran')->insertBatch([
            ['nama' => 'Pemilik', 'kunci' => 'pemilik', 'keterangan' => 'Semua akses, termasuk akun, peran, keamanan, dan backup.', 'akses' => '[]'] + $t,
            ['nama' => 'Editor', 'kunci' => 'editor', 'keterangan' => 'Mengelola proyek, artikel, dan pesan masuk.',
                'akses' => json_encode(['proyek', 'berita', 'terbit_berita', 'pesan'])] + $t,
            ['nama' => 'Penulis', 'kunci' => 'penulis', 'keterangan' => 'Menulis draf artikel; penerbitan oleh Editor atau Pemilik.',
                'akses' => json_encode(['berita'])] + $t,
        ]);
        $pemilik = (int) $this->db->table('peran')->where('kunci', 'pemilik')->get()->getRow('id');

        // ---------- Akun Pemilik ----------
        $email    = trim((string) (getenv('ADMIN_EMAIL') ?: 'admin@singgi.my.id'));
        $password = (string) getenv('ADMIN_PASSWORD');
        $acak     = $password === '';
        if ($acak) {
            $password = substr(strtr(base64_encode(random_bytes(18)), '+/=', 'xyz'), 0, 16);
        }
        $this->db->table('users')->insert([
            'nama'           => 'Singgi',
            'email'          => $email,
            'password_hash'  => password_hash($password, PASSWORD_DEFAULT),
            'peran_id'       => $pemilik,
            'aktif'          => 1,
            'harus_ganti_pw' => 1,
        ] + $t);
        if ($acak) {
            CLI::write('Akun dashboard dibuat: ' . $email . ' / ' . $password . '  (wajib diganti saat login pertama)', 'green');
        }

        // ---------- Profil ----------
        $this->db->table('pengaturan')->insert([
            'id'               => 1,
            'nama_situs'       => 'Singgi',
            'peran_singkat'    => 'Software Developer',
            'hero_sapaan'      => 'Hai, aku Singgi',
            'hero_kata1'       => 'Software',
            'hero_kata2'       => '',
            'hero_kata3'       => 'Developer',
            'hero_teks'        => 'Aku membuat aplikasi yang dipakai orang sungguhan, dari aplikasi travel sampai dashboard admin. Terbuka untuk proyek freelance.',
            'tentang_judul'    => 'Konsisten, seperti latihan',
            'bio'              => "Aku software developer yang membangun aplikasi dari nol sampai benar-benar dipakai: merancang alurnya, membuat aplikasinya, memasangnya di server, lalu merawatnya.\n\nAku senang mengubah pekerjaan yang rumit menjadi aplikasi yang mudah dipakai, seperti Nusantara Trip untuk agen travel. Saat ini aku menerima proyek freelance, baik membuat aplikasi baru, mengembangkan aplikasi yang sudah ada, maupun membuat dashboard admin untuk usahamu. Ceritakan kebutuhanmu lewat form di bawah, aku akan membalas secepatnya.",
            'keahlian'         => "Software Development\nPerancangan Sistem\nDesain Database\nPengembangan API\nDashboard & Panel Admin\nDeployment & Server\nKeamanan Aplikasi\nPemeliharaan Aplikasi",
            'proyek_judul'     => 'Karyaku',
            'proyek_teks'      => 'Aplikasi yang sudah aku bangun dan sudah online. Klik untuk melihat demo dan cerita di baliknya.',
            'artikel_judul'    => 'Belajar bareng',
            'artikel_teks'     => 'Kabar terbaru aplikasiku, tutorial pemakaian, dan catatan selama membangunnya.',
            'kategori_artikel' => "Berita\nTutorial\nCatatan dev",
            'kontak_judul1'    => 'Punya ide?',
            'kontak_judul2'    => 'Ceritakan',
            'kontak_teks'      => 'Proyek baru, kolaborasi, atau sekadar menyapa. Pesanmu langsung masuk ke kotak masukku.',
            'email'            => '[EMAIL]',
            'whatsapp'         => '',
            'meta_deskripsi'   => 'Software developer yang membuat aplikasi dari perancangan sampai online, dan terbuka untuk proyek freelance.',
            'footer'           => 'Dibuat dengan CodeIgniter 4',
            'backup_otomatis'  => 1,
            'wajib_2fa'        => 'tidak',
            'updated_at'       => $now,
        ]);

        // ---------- Proyek ----------
        $this->db->table('proyek')->insert([
            'nama'      => 'Nusantara Trip',
            'slug'      => 'nusantara-trip',
            'kategori'  => 'Travel',
            'tagline'   => 'Website agen travel Jawa & Bali dengan dashboard admin.',
            'deskripsi' => "Website agen travel untuk perjalanan di Jawa dan Bali. Pengunjung bisa melihat destinasi lewat slider dan peta interaktif, lalu memesan langsung lewat WhatsApp.\n\nSemua konten diatur dari dashboard: slider, destinasi, paket harga, FAQ, review, dan artikel.",
            'fitur'     => "Slider destinasi & peta interaktif Jawa–Bali\nTombol pesan via WhatsApp\nDashboard admin dengan peran & audit trail\nLogin 2 langkah (Google Authenticator)\nBackup otomatis harian",
            'teknologi' => 'CodeIgniter 4, PHP 8.3, MariaDB, Nginx',
            'url_demo'  => 'https://nusantaratrips.singgi.my.id',
            'status'    => 'online',
            'tahun'     => 2026,
            'warna'     => '#2F6F6A',
            'unggulan'  => 1,
            'urutan'    => 1,
            'aktif'     => 1,
        ] + $t);
        $nusantara = (int) $this->db->insertID();

        // ---------- Draf artikel (periksa & terbitkan dari dashboard) ----------
        $artikel = [
            ['Cara memesan paket wisata di Nusantara Trip', 'cara-memesan-paket-nusantara-trip', 'Tutorial',
                'Panduan singkat untuk pelanggan, dari memilih destinasi sampai konfirmasi lewat WhatsApp.',
                '<p>[Draf] Lengkapi panduan ini dengan tangkapan layar dari website Nusantara Trip.</p><ol><li data-list="ordered">Buka halaman utama dan pilih destinasi di slider atau peta.</li><li data-list="ordered">Lihat paket harga yang sesuai.</li><li data-list="ordered">Tekan tombol <strong>Chat via WhatsApp</strong> dan ceritakan tanggal serta jumlah peserta.</li><li data-list="ordered">Tim akan membalas dengan itinerary dan rincian biaya.</li></ol>'],
            ['Dari zip ke VPS: deploy CodeIgniter 4 dengan satu skrip', 'deploy-codeigniter-4-ke-vps', 'Catatan dev',
                'Nginx, PHP 8.3, MariaDB, HTTPS otomatis, dan pelajaran dari VPS tanpa IPv6.',
                '<p>[Draf] Catatan saat memindahkan Nusantara Trip dari laptop ke VPS Ubuntu.</p><h2>Yang dikerjakan skrip</h2><ul><li data-list="bullet">Memasang Nginx, PHP 8.3, MariaDB, dan Certbot</li><li data-list="bullet">Membuat database dengan password acak</li><li data-list="bullet">Mengatur izin folder dan firewall</li><li data-list="bullet">Memasang HTTPS dan backup harian</li></ul><h2>Masalah yang ditemui</h2><p>Nginx gagal menyala karena VPS tidak punya IPv6, padahal konfigurasi bawaan memakai <code>listen [::]:80</code>. Skrip sekarang mendeteksinya otomatis.</p>'],
            ['Nusantara Trip kini punya backup otomatis ke Google Drive', 'nusantara-trip-backup-google-drive', 'Berita',
                'Database dan foto dibackup setiap malam, lalu disalin ke luar server.',
                '<p>[Draf] Setiap pukul 02.30 server membuat backup database dan foto. Bila rclone sudah diatur, salinannya dikirim ke Google Drive pukul 03.00, jadi data tetap aman walau VPS bermasalah.</p>'],
        ];
        foreach ($artikel as [$judul, $slug, $kat, $ringkas, $isi]) {
            $this->db->table('berita')->insert([
                'judul' => $judul, 'slug' => $slug, 'kategori' => $kat, 'proyek_id' => $nusantara,
                'ringkasan' => $ringkas, 'isi' => $isi, 'status' => 'draf',
            ] + $t);
        }
    }
}
