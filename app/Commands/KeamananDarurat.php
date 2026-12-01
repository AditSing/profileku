<?php

namespace App\Commands;

use App\Libraries\Audit;
use App\Models\PengaturanModel;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Jalan keluar bila terkunci dari dashboard:
 *   php spark keamanan:darurat --recaptcha-mati
 *   php spark keamanan:darurat --reset-2fa email@contoh.com
 */
class KeamananDarurat extends BaseCommand
{
    protected $group       = 'Keamanan';
    protected $name        = 'keamanan:darurat';
    protected $description = 'Matikan reCAPTCHA atau reset 2FA sebuah akun bila terkunci dari dashboard.';
    protected $usage       = 'keamanan:darurat [--recaptcha-mati] [--reset-2fa <email>]';
    protected $options     = [
        '--recaptcha-mati' => 'Matikan reCAPTCHA di halaman login.',
        '--reset-2fa'      => 'Hapus 2FA akun dengan email ini (bisa login dengan password saja).',
    ];

    public function run(array $params)
    {
        $dilakukan = false;
        if (CLI::getOption('recaptcha-mati') !== null) {
            model(PengaturanModel::class)->update(1, ['recaptcha_aktif' => 0]);
            Audit::catat('keamanan', 'reCAPTCHA dimatikan lewat perintah darurat di server', ['modul' => 'keamanan', 'user' => ['nama' => 'Server (CLI)'], 'peran' => null]);
            CLI::write('reCAPTCHA dimatikan.', 'green');
            $dilakukan = true;
        }
        $email = CLI::getOption('reset-2fa');
        if (is_string($email) && $email !== '') {
            $users = model(UserModel::class);
            $u     = $users->where('email', strtolower(trim($email)))->first();
            if (! $u) {
                CLI::error('Akun ' . $email . ' tidak ditemukan.');

                return EXIT_ERROR;
            }
            $users->update($u['id'], ['totp_secret' => null, 'totp_aktif' => 0, 'totp_langkah' => null, 'kode_cadangan' => null]);
            Audit::catat('keamanan', 'Reset 2FA akun ' . $u['email'] . ' lewat perintah darurat di server', ['modul' => 'pengguna', 'user' => ['nama' => 'Server (CLI)'], 'peran' => null]);
            CLI::write('2FA ' . $u['email'] . ' direset. Login dengan password, lalu pasang ulang di Akun saya.', 'green');
            $dilakukan = true;
        }
        if (! $dilakukan) {
            $this->showHelp();
        }

        return EXIT_SUCCESS;
    }
}
