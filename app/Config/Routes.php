<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------- Website publik ----------
$routes->get('/', 'Home::index');
$routes->get('sitemap.xml', 'Home::sitemap');
$routes->get('proyek', 'Home::proyek');
$routes->get('proyek/(:segment)', 'Home::proyekDetail/$1');
$routes->get('artikel', 'Home::artikel');
$routes->get('artikel/(:segment)', 'Home::baca/$1');
$routes->post('kontak', 'Home::kontak');

// ---------- Dashboard admin ----------
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function (RouteCollection $r): void {
    $r->get('login', 'Auth::login');
    $r->post('login', 'Auth::masuk');
    $r->get('login/2fa', 'Auth::dua');
    $r->post('login/2fa', 'Auth::verifikasiDua');

    $r->group('', ['filter' => 'adminauth'], static function (RouteCollection $r): void {
        $r->post('logout', 'Auth::keluar');
        $r->get('/', 'Dashboard::index');

        $r->get('pengaturan', 'Pengaturan::index');
        $r->post('pengaturan', 'Pengaturan::simpan');

        $r->post('pengaturan/ilustrasi', 'Pengaturan::ilustrasi');

        $r->get('proyek', 'Proyek::index');
        $r->post('proyek/simpan', 'Proyek::simpan');
        $r->post('proyek/teks', 'Proyek::teks');
        $r->post('proyek/(:num)/aktif', 'Proyek::aktif/$1');
        $r->post('proyek/(:num)/hapus', 'Proyek::hapus/$1');

        $r->get('berita', 'Berita::index');
        $r->get('berita/baru', 'Berita::form');
        $r->get('berita/(:num)', 'Berita::form/$1');
        $r->post('berita/simpan', 'Berita::simpan');
        $r->post('berita/gambar', 'Berita::gambar');
        $r->post('berita/teks', 'Berita::teks');
        $r->post('berita/(:num)/hapus', 'Berita::hapus/$1');

        $r->get('pesan', 'Pesan::index');
        $r->get('pesan/(:num)', 'Pesan::baca/$1');
        $r->post('pesan/(:num)/belum', 'Pesan::belum/$1');
        $r->post('pesan/(:num)/hapus', 'Pesan::hapus/$1');

        $r->get('pengguna', 'Pengguna::index');
        $r->post('pengguna/simpan', 'Pengguna::simpan');
        $r->post('pengguna/(:num)/hapus', 'Pengguna::hapus/$1');
        $r->post('pengguna/(:num)/reset2fa', 'Pengguna::reset2fa/$1');
        $r->post('peran/simpan', 'Pengguna::simpanPeran');
        $r->post('peran/(:num)/hapus', 'Pengguna::hapusPeran/$1');

        $r->get('backup', 'Backup::index');
        $r->post('backup/buat', 'Backup::buat');
        $r->get('backup/unduh/(:segment)', 'Backup::unduh/$1');
        $r->post('backup/hapus/(:segment)', 'Backup::hapus/$1');
        $r->post('backup/otomatis', 'Backup::otomatis');

        $r->get('keamanan', 'Keamanan::index');
        $r->post('keamanan/2fa', 'Keamanan::simpan2fa');
        $r->post('keamanan/recaptcha', 'Keamanan::recaptcha');

        $r->get('audit', 'Audit::index');
        $r->get('audit/ekspor', 'Audit::ekspor');

        $r->get('akun', 'Akun::index');
        $r->post('akun', 'Akun::simpan');
        $r->post('akun/2fa/mulai', 'Akun::mulai2fa');
        $r->post('akun/2fa/batal', 'Akun::batal2fa');
        $r->post('akun/2fa/aktifkan', 'Akun::aktifkan2fa');
        $r->post('akun/2fa/cadangan', 'Akun::cadangan2fa');
        $r->post('akun/2fa/matikan', 'Akun::matikan2fa');
    });
});
