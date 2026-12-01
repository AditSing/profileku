<?php

namespace App\Controllers\Admin;

use App\Libraries\Akses;
use App\Models\BeritaModel;
use App\Models\PengaturanModel;
use App\Models\PesanModel;
use App\Models\ProyekModel;

class Dashboard extends BaseAdmin
{
    public function index()
    {
        $p = model(PengaturanModel::class)->ambil();

        // Hal yang masih perlu dilengkapi di profil
        $cek = [
            'Bio'           => $p['bio'] ?? '',
            'Email'         => $p['email'] ?? '',
            'Nama tampilan' => $p['nama_situs'] ?? '',
        ];
        $belum = array_keys(array_filter($cek, [PengaturanModel::class, 'belumDiisi']));

        $hitung = array_column(model(BeritaModel::class)->select('status, COUNT(*) AS n')->groupBy('status')->findAll(), 'n', 'status');

        return $this->tampil('dashboard', [
            'jumlahProyek'  => model(ProyekModel::class)->where('aktif', 1)->countAllResults(),
            'jumlahTerbit'  => (int) ($hitung['terbit'] ?? 0),
            'jumlahDraf'    => (int) ($hitung['draf'] ?? 0),
            'pesanBaru'     => Akses::boleh('pesan') ? model(PesanModel::class)->belumDibaca() : null,
            'pesanTerakhir' => Akses::boleh('pesan') ? model(PesanModel::class)->orderBy('id', 'DESC')->findAll(5) : [],
            'proyek'        => model(ProyekModel::class)->orderBy('urutan')->orderBy('id', 'DESC')->findAll(6),
            'draf'          => model(BeritaModel::class)->where('status', 'draf')->orderBy('updated_at', 'DESC')->findAll(5),
            'belumDiisi'    => Akses::boleh('pengaturan') ? $belum : [],
        ], 'dashboard');
    }
}
