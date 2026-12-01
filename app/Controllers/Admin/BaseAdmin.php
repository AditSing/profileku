<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PengaturanModel;

/**
 * Dasar semua halaman dashboard: data untuk layout (menu aktif, kontak CS, pengguna).
 */
abstract class BaseAdmin extends BaseController
{
    protected $helpers = ['form', 'url', 'text'];

    protected function tampil(string $view, array $data = [], string $menu = ''): string
    {
        $data['menu']       = $menu;
        $data['pengaturan'] = model(PengaturanModel::class)->ambil();
        $data['adminNama']  = session('admin_nama');
        $data['adminId']    = session('admin_id');
        $data['peranSaya']  = \App\Libraries\Akses::peran();

        return view('admin/' . $view, $data);
    }

    /** Kembali ke form dengan pesan kesalahan validasi */
    protected function gagal(array $errors)
    {
        return redirect()->back()->withInput()->with('errors', $errors)
            ->with('modal', preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->request->getPost('_modal')));
    }

    /** Ambil angka urutan dari input (default 10) */
    protected function urutan(): int
    {
        $u = $this->request->getPost('urutan');

        return is_numeric($u) ? max(0, (int) $u) : 10;
    }
}
