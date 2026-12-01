<?php

namespace App\Commands;

use App\Libraries\Cadangan;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/** php spark backup:buat [--otomatis] — dipakai cron setiap malam */
class BackupBuat extends BaseCommand
{
    protected $group       = 'Backup';
    protected $name        = 'backup:buat';
    protected $description = 'Membuat backup database + foto ke writable/backup.';
    protected $usage       = 'backup:buat [--otomatis]';
    protected $options     = ['--otomatis' => 'Tandai sebagai backup otomatis (backup otomatis lama dirapikan, sisa ' . Cadangan::SIMPAN . ').'];

    public function run(array $params)
    {
        $otomatis = (bool) CLI::getOption('otomatis');
        if ($otomatis) {
            // Tugas harian: rapikan audit trail lebih dari 1 tahun
            try {
                \App\Libraries\Audit::rapikan();
            } catch (Throwable $e) {
                log_message('error', 'Merapikan audit gagal: {pesan}', ['pesan' => $e->getMessage()]);
            }
            $p = model(\App\Models\PengaturanModel::class)->ambil();
            if (isset($p['backup_otomatis']) && ! $p['backup_otomatis']) {
                CLI::write(date('Y-m-d H:i:s') . ' Backup otomatis dimatikan di dashboard (menu Backup), dilewati.', 'yellow');

                return EXIT_SUCCESS;
            }
        }
        try {
            $nama = Cadangan::buat($otomatis ? 'otomatis' : 'manual');
            $p    = Cadangan::path($nama);
            CLI::write(date('Y-m-d H:i:s') . ' Backup selesai: ' . $p . ' (' . Cadangan::ukuran((int) filesize($p)) . ')', 'green');
        } catch (Throwable $e) {
            CLI::error(date('Y-m-d H:i:s') . ' Backup GAGAL: ' . $e->getMessage());
            log_message('error', 'Backup gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
