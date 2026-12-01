<?php

namespace App\Libraries;

use RuntimeException;
use ZipArchive;

/**
 * Backup lengkap: database (file SQL) + semua foto yang di-upload (public/uploads), dalam satu file .zip.
 * Disimpan di writable/backup (tidak bisa dibuka dari internet). File .env (password database) sengaja
 * TIDAK ikut, karena server baru membuat .env sendiri.
 */
class Cadangan
{
    public const SIMPAN  = 14;   // jumlah backup otomatis yang disimpan
    public const POLA    = '/^profileku-\d{8}-\d{6}-(manual|otomatis|sebelum-pulih)\.zip$/';

    public static function folder(): string
    {
        $f = WRITEPATH . 'backup/';
        if (! is_dir($f) && ! mkdir($f, 0750, true) && ! is_dir($f)) {
            throw new RuntimeException('Folder backup tidak bisa dibuat: ' . $f);
        }

        return $f;
    }

    /** Buat backup baru; kembalikan nama file */
    public static function buat(string $jenis = 'manual'): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum terpasang (php-zip). Jalankan ulang skrip setup-vps.sh.');
        }
        @set_time_limit(600);
        $folder = self::folder();
        $nama   = 'profileku-' . date('Ymd-His') . '-' . $jenis . '.zip';
        $sql    = tempnam(sys_get_temp_dir(), 'ntsql');

        try {
            $info = self::dumpDatabase($sql);

            $zip = new ZipArchive();
            if ($zip->open($folder . $nama . '.tmp', ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat file backup.');
            }
            $zip->addFile($sql, 'database.sql');
            $foto = 0;
            $up   = FCPATH . 'uploads';
            if (is_dir($up)) {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($up, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    if ($f->isFile()) {
                        $rel = 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($up) + 1));
                        $zip->addFile($f->getPathname(), $rel);
                        $zip->setCompressionName($rel, ZipArchive::CM_STORE); // foto sudah terkompresi
                        $foto++;
                    }
                }
            }
            $zip->addFromString('BACA-SAYA.txt', implode("\n", [
                'Backup profileku',
                'Dibuat   : ' . date('Y-m-d H:i:s') . ' (' . $jenis . ')',
                'Tabel    : ' . $info['tabel'] . ', baris: ' . $info['baris'],
                'Foto     : ' . $foto . ' file',
                '',
                'Isi: database.sql (seluruh database) dan folder uploads/ (foto).',
                'Memulihkan di server: php spark backup:pulihkan ' . $nama,
                'Panduan lengkap: docs/BACKUP.md',
            ]));
            if (! $zip->close()) {
                throw new RuntimeException('Gagal menyimpan file backup (cek ruang disk).');
            }
            rename($folder . $nama . '.tmp', $folder . $nama);
            @chmod($folder . $nama, 0640);
        } finally {
            @unlink($sql);
            @unlink($folder . $nama . '.tmp');
        }

        if ($jenis === 'otomatis') {
            self::rapikan();
        }

        return $nama;
    }

    /** @return list<array{nama:string,ukuran:int,waktu:int,jenis:string}> terbaru dulu */
    public static function daftar(): array
    {
        $hasil = [];
        foreach (glob(self::folder() . 'profileku-*.zip') ?: [] as $p) {
            $n = basename($p);
            if (preg_match(self::POLA, $n, $m)) {
                $hasil[] = ['nama' => $n, 'ukuran' => (int) filesize($p), 'waktu' => (int) filemtime($p), 'jenis' => $m[1]];
            }
        }
        usort($hasil, static fn ($a, $b) => $b['waktu'] <=> $a['waktu']);

        return $hasil;
    }

    /** Alamat file backup yang sah, atau null */
    public static function path(string $nama): ?string
    {
        if (! preg_match(self::POLA, $nama)) {
            return null;
        }
        $p = self::folder() . $nama;

        return is_file($p) ? $p : null;
    }

    /** Hapus backup otomatis lama, sisakan SIMPAN terbaru */
    public static function rapikan(): void
    {
        $oto = array_values(array_filter(self::daftar(), static fn ($b) => $b['jenis'] === 'otomatis'));
        foreach (array_slice($oto, self::SIMPAN) as $b) {
            @unlink(self::folder() . $b['nama']);
        }
    }

    /**
     * Pulihkan database & foto dari file backup. Hanya dipanggil dari perintah CLI.
     * Sebelum memulihkan, keadaan sekarang dibackup dulu (jenis "sebelum-pulih").
     */
    public static function pulihkan(string $file): array
    {
        if (! is_file($file)) {
            throw new RuntimeException('File tidak ditemukan: ' . $file);
        }
        $zip = new ZipArchive();
        if ($zip->open($file) !== true || $zip->locateName('database.sql') === false) {
            throw new RuntimeException('Bukan file backup profileku yang valid.');
        }
        $cadangan = self::buat('sebelum-pulih');

        // 1. Database: satu pernyataan SQL per baris (dibuat oleh dumpDatabase)
        $db  = db_connect();
        $sql = $zip->getStream('database.sql');
        $n   = 0;
        $db->query('SET FOREIGN_KEY_CHECKS=0');
        while (($baris = fgets($sql)) !== false) {
            $baris = rtrim($baris, "\r\n");
            if ($baris === '' || str_starts_with($baris, '--')) {
                continue;
            }
            $db->query(rtrim($baris, ';'));
            $n++;
        }
        fclose($sql);
        $db->query('SET FOREIGN_KEY_CHECKS=1');

        // 2. Foto: hanya file di bawah uploads/ dengan nama aman (cegah path traversal)
        $foto = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = (string) $zip->getNameIndex($i);
            if (! preg_match('#^uploads/[a-z]+/[A-Za-z0-9._-]+\.(jpe?g|png|webp|svg|ico)$#i', $nama)) {
                continue;
            }
            $tujuan = FCPATH . $nama;
            if (! is_dir(dirname($tujuan))) {
                mkdir(dirname($tujuan), 0755, true);
            }
            file_put_contents($tujuan, $zip->getFromIndex($i));
            $foto++;
        }
        $zip->close();

        return ['perintah' => $n, 'foto' => $foto, 'cadangan' => $cadangan];
    }

    /** Tulis seluruh database ke file SQL (satu pernyataan per baris) */
    private static function dumpDatabase(string $tujuan): array
    {
        $db = db_connect();
        $fh = fopen($tujuan, 'wb');
        fwrite($fh, "-- Backup database profileku, " . date('Y-m-d H:i:s') . "\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
        $tabel = 0;
        $baris = 0;
        foreach ($db->listTables() as $t) {
            $t   = (string) $t;
            $q   = '`' . str_replace('`', '``', $t) . '`';
            $buat = $db->query('SHOW CREATE TABLE ' . $q)->getRowArray();
            $ddl  = preg_replace('/\s*\n\s*/', ' ', (string) ($buat['Create Table'] ?? ''));
            fwrite($fh, "DROP TABLE IF EXISTS {$q};\n{$ddl};\n");
            $tabel++;
            for ($off = 0; ; $off += 500) {
                $rows = $db->query("SELECT * FROM {$q} LIMIT 500 OFFSET {$off}")->getResultArray();
                if (! $rows) {
                    break;
                }
                $kolom = '(' . implode(',', array_map(static fn ($k) => '`' . str_replace('`', '``', $k) . '`', array_keys($rows[0]))) . ')';
                $nilai = array_map(static fn (array $r) => '(' . implode(',', array_map(
                    static fn ($v) => $v === null ? 'NULL' : $db->escape((string) $v),
                    $r
                )) . ')', $rows);
                fwrite($fh, "INSERT INTO {$q} {$kolom} VALUES " . implode(',', $nilai) . ";\n");
                $baris += count($rows);
            }
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);

        return ['tabel' => $tabel, 'baris' => $baris];
    }

    public static function ukuran(int $b): string
    {
        return $b <= 0 ? '0 KB' : ($b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format(max(1, $b / 1024), 0, ',', '.') . ' KB');
    }
}
