<?php

namespace App\Commands;

use App\Libraries\Cadangan;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/** php spark backup:pulihkan <nama-file.zip atau path> [--ya] */
class BackupPulihkan extends BaseCommand
{
    protected $group       = 'Backup';
    protected $name        = 'backup:pulihkan';
    protected $description = 'Memulihkan database + foto dari file backup (keadaan sekarang dibackup dulu).';
    protected $usage       = 'backup:pulihkan <file.zip> [--ya]';
    protected $arguments   = ['file' => 'Nama file di writable/backup, atau path lengkap ke file .zip.'];
    protected $options     = ['--ya' => 'Lewati pertanyaan konfirmasi.'];

    public function run(array $params)
    {
        $arg = $params[0] ?? '';
        if ($arg === '') {
            CLI::write('Backup yang tersedia:', 'yellow');
            foreach (Cadangan::daftar() as $b) {
                CLI::write('  ' . $b['nama'] . '  ' . Cadangan::ukuran($b['ukuran']));
            }
            CLI::write('Pakai: php spark backup:pulihkan <nama-file.zip>');

            return EXIT_ERROR;
        }
        $file = Cadangan::path(basename($arg)) ?? (is_file($arg) ? realpath($arg) : null);
        if (! $file) {
            CLI::error('File backup tidak ditemukan: ' . $arg);

            return EXIT_ERROR;
        }

        CLI::write('PERHATIAN: seluruh isi database akan diganti dengan isi backup ' . basename($file) . '.', 'yellow');
        CLI::write('Keadaan sekarang akan dibackup dulu (jenis "sebelum-pulih"), jadi bisa dikembalikan.', 'yellow');
        if (! CLI::getOption('ya') && CLI::prompt('Lanjutkan?', ['t', 'y']) !== 'y') {
            CLI::write('Dibatalkan.');

            return EXIT_SUCCESS;
        }
        try {
            $h = Cadangan::pulihkan($file);
            CLI::write('Selesai: ' . $h['perintah'] . ' perintah SQL, ' . $h['foto'] . ' foto dipulihkan.', 'green');
            CLI::write('Backup keadaan sebelumnya: writable/backup/' . $h['cadangan']);
            CLI::write('Bila server berbeda versi aplikasi, jalankan juga: php spark migrate');
        } catch (Throwable $e) {
            CLI::error('Gagal memulihkan: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
