<?php

namespace App\Controllers\Admin;

use App\Models\PesanModel;

/** Kotak masuk: pesan dari form kontak di website */
class Pesan extends BaseAdmin
{
    public function index()
    {
        $model = model(PesanModel::class);
        $filter = (string) $this->request->getGet('f');
        if ($filter === 'baru') {
            $model->where('dibaca', 0);
        }
        $daftar = $model->orderBy('id', 'DESC')->paginate(20);

        return $this->tampil('pesan', [
            'daftar' => $daftar,
            'pager'  => $model->pager,
            'filter' => $filter,
            'baru'   => model(PesanModel::class)->belumDibaca(),
        ], 'pesan');
    }

    public function baca(int $id)
    {
        $model = model(PesanModel::class);
        $m     = $model->find($id);
        if (! $m) {
            return redirect()->to(site_url('admin/pesan'));
        }
        if (! $m['dibaca']) {
            $model->update($id, ['dibaca' => 1]);
        }

        return $this->tampil('pesan_baca', ['m' => $m], 'pesan');
    }

    public function belum(int $id)
    {
        model(PesanModel::class)->update($id, ['dibaca' => 0]);

        return redirect()->to(site_url('admin/pesan'))->with('ok', 'Pesan ditandai belum dibaca.');
    }

    public function hapus(int $id)
    {
        $model = model(PesanModel::class);
        if ($m = $model->find($id)) {
            $model->delete($id);

            return redirect()->to(site_url('admin/pesan'))->with('ok', 'Pesan dari ' . $m['nama'] . ' dihapus.');
        }

        return redirect()->to(site_url('admin/pesan'));
    }
}
