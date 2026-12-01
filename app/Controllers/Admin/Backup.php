<?php

namespace App\Controllers\Admin;

use App\Libraries\Cadangan;
use Throwable;

/** Backup database + foto (khusus Pemilik, dijaga filter AdminAuth) */
class Backup extends BaseAdmin
{
    public function index()
    {
        $daftar  = Cadangan::daftar();
        $oto     = array_values(array_filter($daftar, static fn ($b) => $b['jenis'] === 'otomatis'));

        return $this->tampil('backup', [
            'daftar'      => $daftar,
            'otoTerakhir' => $oto[0]['waktu'] ?? null,
            'totalUkuran' => array_sum(array_column($daftar, 'ukuran')),
            'otomatis'    => (bool) (model(\App\Models\PengaturanModel::class)->ambil()['backup_otomatis'] ?? 1),
        ], 'backup');
    }

    public function buat()
    {
        try {
            $nama = Cadangan::buat('manual');
        } catch (Throwable $e) {
            return redirect()->to(site_url('admin/backup'))->with('error', 'Backup gagal: ' . $e->getMessage());
        }
        log_message('notice', 'Backup manual {nama} dibuat oleh akun #{id}', ['nama' => $nama, 'id' => session('admin_id')]);

        return redirect()->to(site_url('admin/backup'))->with('ok', 'Backup ' . $nama . ' dibuat. Unduh dan simpan salinannya di tempat lain (laptop atau Google Drive).');
    }

    public function unduh(string $nama)
    {
        $p = Cadangan::path($nama);
        if (! $p) {
            return redirect()->to(site_url('admin/backup'))->with('error', 'File backup tidak ditemukan.');
        }
        log_message('notice', 'Backup {nama} diunduh oleh akun #{id}', ['nama' => $nama, 'id' => session('admin_id')]);

        return $this->response->download($p, null)->setFileName($nama);
    }

    /** Saklar backup otomatis harian */
    public function otomatis()
    {
        $nyala = (string) $this->request->getPost('backup_otomatis') === '1';
        model(\App\Models\PengaturanModel::class)->update(1, ['backup_otomatis' => $nyala ? 1 : 0]);

        return redirect()->to(site_url('admin/backup'))->with('ok', $nyala ? 'Backup otomatis dinyalakan: berjalan setiap malam pukul 02.30.' : 'Backup otomatis dimatikan. Jangan lupa membuat backup manual secara berkala.');
    }

    public function hapus(string $nama)
    {
        $p = Cadangan::path($nama);
        if ($p) {
            @unlink($p);

            return redirect()->to(site_url('admin/backup'))->with('ok', 'Backup ' . $nama . ' dihapus.');
        }

        return redirect()->to(site_url('admin/backup'));
    }
}
