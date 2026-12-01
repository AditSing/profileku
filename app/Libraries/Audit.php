<?php

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Audit trail dashboard.
 *
 * - Perubahan data dikumpulkan otomatis oleh ModelAudit (nilai lama -> baru per kolom).
 * - Filter AdminAuth menulis satu catatan per tombol yang ditekan (setiap POST dan unduhan),
 *   lengkap dengan perubahan, hasil (berhasil/gagal), IP dan user agent.
 * - Login, login gagal, 2FA, logout dan akses ditolak dicatat langsung.
 * Catatan tidak bisa diubah atau dihapus dari dashboard; yang lebih dari 1 tahun dirapikan otomatis.
 */
class Audit
{
    /** Jenis aksi => [label, ikon, warna badge] */
    public const AKSI = [
        'login'       => ['Login', 'bi-box-arrow-in-right', 'success'],
        'login_gagal' => ['Login gagal', 'bi-shield-exclamation', 'danger'],
        'logout'      => ['Logout', 'bi-box-arrow-left', 'secondary'],
        'tambah'      => ['Tambah', 'bi-plus-circle', 'primary'],
        'ubah'        => ['Ubah', 'bi-pencil-square', 'info'],
        'hapus'       => ['Hapus', 'bi-trash3', 'danger'],
        'aksi'        => ['Tombol', 'bi-hand-index', 'light'],
        'unduh'       => ['Unduh', 'bi-download', 'light'],
        'ditolak'     => ['Akses ditolak', 'bi-slash-circle', 'warning'],
        'keamanan'    => ['Keamanan', 'bi-shield-lock', 'dark'],
    ];

    /** Segmen URL / nama tabel => nama modul yang tampil */
    public const MODUL = [
        'proyek' => 'Proyek', 'berita' => 'Artikel', 'pesan' => 'Pesan masuk',
        'pengaturan' => 'Profil', 'ilustrasi' => 'Profil', 'pengguna' => 'Akun tim', 'users' => 'Akun tim', 'peran' => 'Peran',
        'backup' => 'Backup', 'akun' => 'Akun saya', 'keamanan' => 'Keamanan', 'audit' => 'Audit trail',
        'login' => 'Login', 'logout' => 'Logout', '' => 'Dashboard',
    ];

    /** Kata kerja terakhir di URL => kalimat aksi */
    private const KERJA = [
        'simpan' => 'Menyimpan', 'hapus' => 'Menghapus', 'aktif' => 'Mengubah status tampil', 'teks' => 'Mengubah judul & teks section',
        'gambar' => 'Mengunggah gambar ke', 'duplikat' => 'Menduplikat', 'baru' => 'Membuat', 'fitur' => 'Mengubah fitur website di',
        'unduh' => 'Mengunduh', 'buat' => 'Membuat', 'akun' => 'Mengubah akun di', 'otomatis' => 'Mengubah backup otomatis di',
        'ekspor' => 'Mengekspor', 'mulai' => 'Memulai pemasangan 2FA di', 'aktifkan' => 'Mengaktifkan', 'matikan' => 'Mematikan',
        'cadangan' => 'Membuat ulang kode cadangan 2FA di', 'reset2fa' => 'Mereset 2FA di', 'recaptcha' => 'Mengatur reCAPTCHA di',
    ];

    /** Kolom yang nilainya tidak pernah ditulis ke audit */
    public const RAHASIA = ['password_hash', 'totp_secret', 'kode_cadangan', 'recaptcha_secret'];

    /** Kolom yang tidak perlu dicatat (berubah otomatis) */
    private const ABAIKAN = ['created_at', 'updated_at', 'last_login_at', 'totp_langkah'];

    /** Label kolom yang lebih mudah dibaca */
    public const KOLOM = [
        'nama' => 'Nama', 'judul' => 'Judul', 'deskripsi' => 'Deskripsi', 'urutan' => 'Urutan', 'aktif' => 'Tampil/aktif', 'foto' => 'Foto',
        'harga' => 'Harga', 'satuan' => 'Satuan', 'fitur' => 'Fitur', 'label' => 'Label', 'isi' => 'Isi', 'status' => 'Status',
        'pertanyaan' => 'Pertanyaan', 'jawaban' => 'Jawaban', 'rating' => 'Rating', 'email' => 'Email', 'peran_id' => 'Peran',
        'password_hash' => 'Password', 'totp_secret' => 'Kunci 2FA', 'totp_aktif' => '2FA aktif', 'kode_cadangan' => 'Kode cadangan 2FA',
        'harus_ganti_pw' => 'Wajib ganti password', 'akses' => 'Akses', 'susunan' => 'Urutan section', 'whatsapp' => 'WhatsApp',
        'backup_otomatis' => 'Backup otomatis', 'wajib_2fa' => 'Wajib 2FA', 'recaptcha_aktif' => 'reCAPTCHA aktif',
        'recaptcha_site' => 'reCAPTCHA site key', 'recaptcha_secret' => 'reCAPTCHA secret key', 'terbit_at' => 'Waktu terbit',
        'sampul' => 'Sampul', 'ringkasan' => 'Ringkasan', 'slug' => 'Alamat (slug)', 'tersedia' => 'Tersedia', 'kategori' => 'Kategori',
    ];

    /** @var list<array> */
    private static array $perubahan = [];
    private static bool $sudah      = false;

    /** Dipanggil ModelAudit setiap ada insert/update/delete */
    public static function rekam(string $tabel, string $jenis, $id, ?array $lama, ?array $baru): void
    {
        $kolom = [];
        if ($jenis === 'ubah') {
            foreach ($baru ?? [] as $k => $v) {
                if (in_array($k, self::ABAIKAN, true) || ($lama !== null && array_key_exists($k, $lama) && (string) $lama[$k] === (string) $v)) {
                    continue;
                }
                $kolom[$k] = [$lama === null ? null : self::nilai($k, $lama[$k] ?? null), self::nilai($k, $v)];
            }
            if ($kolom === []) {
                return; // tidak ada yang benar-benar berubah
            }
        } else {
            foreach (($jenis === 'tambah' ? $baru : $lama) ?? [] as $k => $v) {
                if (in_array($k, self::ABAIKAN, true) || $v === null || $v === '') {
                    continue;
                }
                $kolom[$k] = $jenis === 'tambah' ? [null, self::nilai($k, $v)] : [self::nilai($k, $v), null];
            }
        }

        self::$perubahan[] = [
            'tabel' => $tabel,
            'jenis' => $jenis,
            'id'    => $id,
            'nama'  => $tabel === 'pengaturan' ? '' : self::namaObjek(array_merge($lama ?? [], $baru ?? [])),
            'kolom' => $kolom,
        ];
    }

    /** Tulis satu catatan audit. Kegagalan menulis tidak pernah menghentikan aplikasi. */
    public static function catat(string $aksi, string $keterangan, array $opsi = []): void
    {
        self::$sudah = true;
        try {
            $req  = service('request');
            $user = $opsi['user'] ?? Akses::user();
            $uri  = method_exists($req, 'getUri') ? $req->getUri() : null;
            db_connect()->table('audit_log')->insert([
                'waktu'      => date('Y-m-d H:i:s'),
                'user_id'    => $user['id'] ?? null,
                'user_nama'  => isset($user['nama']) ? mb_substr((string) $user['nama'], 0, 80) : null,
                'user_email' => isset($user['email']) ? mb_substr((string) $user['email'], 0, 254) : ($opsi['email'] ?? null),
                'peran'      => $opsi['peran'] ?? (Akses::peran()['nama'] ?? null),
                'aksi'       => $aksi,
                'modul'      => $opsi['modul'] ?? null,
                'keterangan' => mb_substr($keterangan, 0, 500),
                'hasil'      => $opsi['hasil'] ?? 'berhasil',
                'pesan'      => isset($opsi['pesan']) ? mb_substr(strip_tags((string) $opsi['pesan']), 0, 500) : null,
                'tombol'     => $opsi['tombol'] ?? self::tombol(),
                'perubahan'  => ! empty($opsi['perubahan']) ? json_encode($opsi['perubahan'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
                'metode'     => method_exists($req, 'getMethod') ? strtoupper($req->getMethod()) : 'CLI',
                'url'        => $uri ? mb_substr('/' . ltrim($uri->getPath(), '/') . ($uri->getQuery() !== '' ? '?' . $uri->getQuery() : ''), 0, 300) : null,
                'ip'         => method_exists($req, 'getIPAddress') ? $req->getIPAddress() : '127.0.0.1',
                'user_agent' => method_exists($req, 'getUserAgent') ? mb_substr((string) $req->getUserAgent()->getAgentString(), 0, 500) : null,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Audit gagal ditulis: {pesan}', ['pesan' => $e->getMessage()]);
        }
        self::$perubahan = [];
    }

    /** Dipanggil filter AdminAuth setelah controller selesai: satu catatan per tombol */
    public static function catatPermintaan(RequestInterface $request, ResponseInterface $response): void
    {
        if (self::$sudah || ! Akses::user()) {
            return;
        }
        $metode = strtoupper($request->getMethod());
        $seg    = self::segmen($request);
        $modul  = $seg[0] ?? '';
        $kerja  = 'simpan';
        foreach (array_reverse(array_slice($seg, 1)) as $s) {
            if (! ctype_digit($s) && isset(self::KERJA[$s])) {
                $kerja = $s;
                break;
            }
        }
        if ($metode === 'GET' && $kerja !== 'unduh' && $kerja !== 'ekspor') {
            return; // membuka halaman tidak dicatat, hanya tombol aksi
        }
        if ($modul === 'logout') {
            return; // logout dicatat sendiri oleh controller
        }

        // Hasil: dari kode respons, pesan flash, atau JSON {pesan}
        [$hasil, $pesan] = self::hasil($response);
        $namaModul = self::MODUL[$modul] ?? ucfirst($modul);
        $perubahan = self::$perubahan;

        $aksi = match (true) {
            $perubahan !== [] && array_unique(array_column($perubahan, 'jenis')) === ['hapus'] => 'hapus',
            in_array('tambah', array_column($perubahan, 'jenis'), true) => 'tambah',
            $perubahan !== [] => 'ubah',
            $kerja === 'hapus' => 'hapus',
            $kerja === 'unduh' || $kerja === 'ekspor' => 'unduh',
            default => 'aksi',
        };

        $bagian = [];
        foreach ($perubahan as $p) {
            $kata = ['tambah' => 'Menambah', 'ubah' => 'Mengubah', 'hapus' => 'Menghapus'][$p['jenis']];
            $obj  = (self::MODUL[$p['tabel']] ?? $p['tabel']) . ($p['nama'] !== '' ? ' “' . $p['nama'] . '”' : ($p['id'] && $p['tabel'] !== 'pengaturan' ? ' #' . $p['id'] : ''));
            $det  = $p['jenis'] === 'ubah' ? ' (' . implode(', ', array_map(self::labelKolom(...), array_keys($p['kolom']))) . ')' : '';
            $bagian[] = $kata . ' ' . $obj . $det;
        }
        $bagian = array_values(array_unique($bagian));
        if ($bagian === []) {
            $ket = (self::KERJA[$kerja] ?? 'Menekan tombol di') . ' ' . $namaModul;
            if ($kerja === 'unduh' || in_array('unduh', $seg, true)) {
                $ket .= ' ' . end($seg);
            }
            if ($hasil === 'berhasil' && in_array($kerja, ['simpan', 'teks', 'aktif'], true)) {
                $ket .= ' — tidak ada data yang berubah';
            }
        } else {
            $ket = count($bagian) > 3 ? implode('; ', array_slice($bagian, 0, 3)) . ' dan ' . (count($bagian) - 3) . ' lainnya' : implode('; ', $bagian);
        }

        self::catat($aksi, $ket, ['modul' => $modul, 'hasil' => $hasil, 'pesan' => $pesan, 'perubahan' => $perubahan]);
    }

    /** Aksi keamanan (2FA, reCAPTCHA, reset) dengan keterangan khusus + perubahan yang terkumpul */
    public static function keamanan(string $keterangan, string $modul, string $hasil = 'berhasil', ?string $pesan = null): void
    {
        self::catat('keamanan', $keterangan, ['modul' => $modul, 'hasil' => $hasil, 'pesan' => $pesan, 'perubahan' => self::$perubahan]);
    }

    /** Percobaan membuka menu tanpa akses */
    public static function ditolak(RequestInterface $request): void
    {
        $seg = self::segmen($request);
        self::catat('ditolak', 'Mencoba membuka ' . (self::MODUL[$seg[0] ?? ''] ?? ($seg[0] ?? '')) . ' tanpa akses', [
            'modul' => $seg[0] ?? '', 'hasil' => 'ditolak',
        ]);
    }

    /** Hapus catatan yang lebih tua dari $hari (dipanggil dari tugas harian) */
    public static function rapikan(int $hari = 365): int
    {
        $db = db_connect();
        $db->table('audit_log')->where('waktu <', date('Y-m-d H:i:s', strtotime("-{$hari} days")))->delete();

        return $db->affectedRows();
    }

    /** Nilai siap tampil: 0/1 pada kolom saklar menjadi Tidak/Ya */
    public static function tampilNilai(string $k, ?string $v): ?string
    {
        $saklar = ['aktif', 'totp_aktif', 'backup_otomatis', 'recaptcha_aktif', 'unggulan', 'tersedia', 'beranda', 'harus_ganti_pw', 'contoh'];
        if (($v === '0' || $v === '1') && (in_array($k, $saklar, true) || str_starts_with($k, 'fitur_'))) {
            return $v === '1' ? 'Ya' : 'Tidak';
        }

        return $v;
    }

    public static function labelKolom(string $k): string
    {
        return self::KOLOM[$k] ?? ucfirst(str_replace('_', ' ', $k));
    }

    /** "Chrome 120 · Windows 10" dari string user agent */
    public static function perangkat(?string $ua): string
    {
        if (! $ua) {
            return '—';
        }
        $a = new \CodeIgniter\HTTP\UserAgent();
        $a->parse($ua);
        $browser = $a->isBrowser() ? trim($a->getBrowser() . ' ' . strtok($a->getVersion(), '.')) : ($a->isRobot() ? $a->getRobot() : ($a->isMobile() ? $a->getMobile() : 'Lainnya'));
        $os      = $a->getPlatform();

        return $browser . ($os && $os !== 'Unknown Platform' ? ' · ' . $os : '');
    }

    /** @return list<string> segmen setelah /admin */
    private static function segmen(RequestInterface $request): array
    {
        $path = trim((string) preg_replace('#^.*?admin/?#', '', trim($request->getUri()->getPath(), '/')), '/');

        return $path === '' ? [''] : array_map('strtolower', explode('/', $path));
    }

    private static function hasil(ResponseInterface $response): array
    {
        $kode = $response->getStatusCode();
        $ses  = session();
        $err  = $ses->getFlashdata('error') ?? null;
        $errs = $ses->getFlashdata('errors') ?? null;
        if ($errs) {
            $err = implode(' ', array_map('strval', (array) $errs));
        }
        $pesan = $err ?: ($ses->getFlashdata('ok') ?? $ses->getFlashdata('peringatan'));
        if (! $pesan && str_contains($response->getHeaderLine('Content-Type'), 'json')) {
            $j     = json_decode((string) $response->getBody(), true);
            $pesan = is_array($j) ? ($j['pesan'] ?? $j['error'] ?? null) : null;
        }
        $gagal = $kode >= 400 || $err;

        return [$gagal ? 'gagal' : 'berhasil', is_string($pesan) ? $pesan : null];
    }

    /** Teks tombol yang ditekan (diisi script dashboard ke field _tombol) */
    private static function tombol(): ?string
    {
        $req = service('request');
        $t   = method_exists($req, 'getPost') ? $req->getPost('_tombol') : null;
        if (! is_string($t)) {
            return null;
        }
        $t = trim((string) preg_replace('/\s+/u', ' ', strip_tags($t)));

        return $t === '' ? null : mb_substr($t, 0, 80);
    }

    private static function nilai(string $kolom, $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (in_array($kolom, self::RAHASIA, true)) {
            return '(disembunyikan)';
        }
        $v = (string) $v;
        if ($v !== strip_tags($v)) {
            $v = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], ["</p>\n", "\n"], $v)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }

        return mb_strlen($v) > 600 ? mb_substr($v, 0, 600) . '…' : $v;
    }

    private static function namaObjek(array $row): string
    {
        foreach (['judul', 'nama', 'pertanyaan', 'email', 'platform'] as $k) {
            if (! empty($row[$k]) && is_scalar($row[$k])) {
                $n = trim(strip_tags((string) $row[$k]));

                return mb_strlen($n) > 60 ? mb_substr($n, 0, 60) . '…' : $n;
            }
        }

        return '';
    }
}
