<?php

namespace App\Controllers;

use App\Models\BeritaModel;
use App\Models\PengaturanModel;
use App\Models\PesanModel;
use App\Models\ProyekModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Website publik: beranda, proyek, artikel, dan form kontak */
class Home extends BaseController
{
    protected $helpers = ['url', 'form', 'text', 'situs'];

    public function index()
    {
        $p      = $this->profil();
        $proyek = model(ProyekModel::class)->tampil()->findAll();
        $unggul = array_values(array_filter($proyek, static fn ($x) => (int) $x['unggulan'] === 1));

        return view('situs/beranda', $this->dasar($p) + [
            'proyek'      => array_slice($unggul ?: $proyek, 0, 3),
            'totalProyek' => count($proyek),
            'artikel'     => model(BeritaModel::class)->terbit()->findAll(3),
        ]);
    }

    public function proyek()
    {
        $p      = $this->profil();
        $proyek = model(ProyekModel::class)->tampil()->findAll();
        $nama   = $p['nama_situs'] ?? 'profileku';
        $judul  = array_slice(array_column($proyek, 'nama'), 0, 4);
        $desk   = $judul
            ? 'Portofolio ' . $nama . ': ' . implode(', ', $judul) . '. Lihat fitur, teknologi, dan demo langsung tiap aplikasi.'
            : 'Portofolio ' . $nama . ': aplikasi web yang dirancang dan dibangun dari nol sampai online.';

        return view('situs/proyek', $this->dasar($p, 'Proyek', self::potong($desk)) + [
            'proyek' => $proyek,
        ]);
    }

    public function proyekDetail(string $slug)
    {
        $p  = $this->profil();
        $pr = preg_match('/^[a-z0-9-]{1,100}$/', $slug) ? model(ProyekModel::class)->where('aktif', 1)->where('slug', $slug)->first() : null;
        if (! $pr) {
            throw PageNotFoundException::forPageNotFound();
        }
        $semua = model(ProyekModel::class)->tampil()->select('id, nama, slug')->findAll();
        $i     = array_search((int) $pr['id'], array_map('intval', array_column($semua, 'id')), true);
        $lanjut = $semua === [] || $i === false || count($semua) < 2 ? null : $semua[($i + 1) % count($semua)];

        $tek  = ProyekModel::teknologi($pr);
        $desk = rtrim((string) ($pr['tagline'] ?: $pr['nama']), '. ') . '.'
            . ($tek ? ' Dibangun dengan ' . implode(', ', array_slice($tek, 0, 4)) . '.' : '')
            . ' Proyek oleh ' . ($p['nama_situs'] ?? 'profileku') . '.';

        return view('situs/proyek_detail', $this->dasar($p, $pr['nama'], self::potong($desk), ProyekModel::foto($pr, false) ?: null) + [
            'pr'      => $pr,
            'artikel' => model(BeritaModel::class)->terbit()->where('proyek_id', $pr['id'])->findAll(6),
            'lanjut'  => $lanjut,
        ]);
    }

    public function artikel()
    {
        $p        = $this->profil();
        $kategori = BeritaModel::kategori($p);
        $pilih    = trim((string) $this->request->getGet('kategori'));
        $model    = model(BeritaModel::class)->terbit();
        if ($pilih !== '') {
            $model->where('kategori', $pilih);
        }
        $daftar = $model->select('judul, slug, kategori, ringkasan, sampul, terbit_at, isi')->paginate(9);

        $nama = $p['nama_situs'] ?? 'profileku';
        $desk = $pilih !== ''
            ? 'Artikel ' . $nama . ' seputar ' . $pilih . ': tutorial dan catatan pengembangan aplikasi web.'
            : 'Tutorial dan catatan pengembangan dari ' . $nama . ': pengalaman membangun aplikasi web, dari menulis kode sampai deploy.';

        return view('situs/artikel', $this->dasar($p, 'Artikel', self::potong($desk)) + [
            'daftar'   => $daftar,
            'pager'    => $model->pager,
            'kategori' => $kategori,
            'pilih'    => $pilih,
        ]);
    }

    public function baca(string $slug)
    {
        $p = $this->profil();
        $b = preg_match('/^[a-z0-9-]{1,180}$/', $slug) ? model(BeritaModel::class)->terbit()->where('slug', $slug)->first() : null;
        if (! $b) {
            throw PageNotFoundException::forPageNotFound();
        }
        $pr   = $b['proyek_id'] ? model(ProyekModel::class)->where('aktif', 1)->find($b['proyek_id']) : null;
        $lain = model(BeritaModel::class)->terbit()->where('id !=', $b['id'])->select('judul, slug, kategori, sampul, terbit_at, isi')->findAll(3);

        return view('situs/baca', $this->dasar($p, $b['judul'], $b['ringkasan'] ?: null, self::sampul($b['sampul'], false) ?: null) + [
            'b'    => $b,
            'pr'   => $pr,
            'lain' => $lain,
        ]);
    }

    /** Form kontak: simpan ke Pesan masuk */
    public function kontak()
    {
        $kembali = redirect()->to(base_url('/') . '#kontak');

        // Honeypot: bot biasanya mengisi semua kolom
        if (trim((string) $this->request->getPost('situs_web')) !== '') {
            return $kembali->with('kontak_ok', true);
        }
        // Maksimal 3 pesan per 10 menit per IP
        if (service('throttler')->check('kontak-' . md5($this->request->getIPAddress()), 3, 600) === false) {
            return $kembali->withInput()->with('kontak_error', ['Terlalu banyak pesan dalam waktu singkat. Coba lagi beberapa menit lagi.']);
        }

        $rules = [
            'nama'  => ['label' => 'Nama', 'rules' => 'required|max_length[80]'],
            'email' => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[160]'],
            'isi'   => ['label' => 'Pesan', 'rules' => 'required|min_length[10]|max_length[3000]'],
        ];
        if (! $this->validate($rules)) {
            return $kembali->withInput()->with('kontak_error', array_values($this->validator->getErrors()));
        }

        model(PesanModel::class)->insert([
            'nama'       => trim((string) $this->request->getPost('nama')),
            'email'      => trim((string) $this->request->getPost('email')),
            'isi'        => trim(str_replace("\r\n", "\n", (string) $this->request->getPost('isi'))),
            'ip'         => $this->request->getIPAddress(),
            'user_agent' => mb_substr((string) $this->request->getUserAgent(), 0, 300),
            'dibaca'     => 0,
        ]);

        return $kembali->with('kontak_ok', true);
    }

    public function sitemap()
    {
        $p   = $this->profil();
        $url = static fn (string $loc, ?string $tgl = null, string $prio = '0.6') => '<url><loc>' . esc($loc) . '</loc>'
            . ($tgl ? '<lastmod>' . date('Y-m-d', strtotime($tgl)) . '</lastmod>' : '') . '<priority>' . $prio . '</priority></url>';

        $proyek  = model(ProyekModel::class)->tampil()->select('slug, updated_at')->findAll();
        $artikel = model(BeritaModel::class)->terbit()->select('slug, updated_at')->findAll(500);
        // Halaman daftar dianggap berubah saat isinya (proyek/artikel terbaru) berubah
        $terbaru = static fn (array $baris) => $baris ? max(array_map('strval', array_column($baris, 'updated_at'))) : null;

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            . $url(base_url('/'), max((string) ($p['updated_at'] ?? ''), (string) $terbaru($proyek), (string) $terbaru($artikel)) ?: null, '1.0')
            . $url(site_url('proyek'), $terbaru($proyek), '0.8');
        // /artikel hanya dimasukkan bila sudah ada artikel terbit (halaman kosong tidak perlu diindeks)
        if ($artikel) {
            $xml .= $url(site_url('artikel'), $terbaru($artikel), '0.8');
        }
        foreach ($proyek as $pr) {
            $xml .= $url(site_url('proyek/' . $pr['slug']), $pr['updated_at'], '0.7');
        }
        foreach ($artikel as $b) {
            $xml .= $url(site_url('artikel/' . $b['slug']), $b['updated_at']);
        }

        return $this->response->setContentType('application/xml')->setBody($xml . '</urlset>');
    }

    // ------------------------------------------------------------------

    private function profil(): array
    {
        return model(PengaturanModel::class)->ambil();
    }

    /** Data yang dipakai semua halaman (menu, meta, footer) */
    private function dasar(array $p, ?string $judul = null, ?string $deskripsi = null, ?string $gambar = null): array
    {
        $nama = $p['nama_situs'] ?? 'profileku';

        return [
            'p'          => $p,
            'judulHal'   => $judul ? $judul . ' · ' . $nama : $nama . ($p['peran_singkat'] ? ' · ' . $p['peran_singkat'] : ''),
            'deskripsi'  => $deskripsi ?? ($p['meta_deskripsi'] ?? ''),
            'gambarOg'   => $gambar ?? PengaturanModel::ilustrasi($p, 'hero'),
            'keahlian'   => PengaturanModel::keahlian($p),
            'adaArtikel' => model(BeritaModel::class)->terbit()->countAllResults() > 0,
        ];
    }

    /** Meta description idealnya ≤ 160 karakter supaya tidak terpotong di hasil Google */
    private static function potong(string $teks, int $maks = 160): string
    {
        return mb_strimwidth(trim($teks), 0, $maks, '…');
    }

    public static function sampul(?string $f, bool $kecil = true): string
    {
        return $f ? base_url('uploads/berita/' . rawurlencode($kecil ? \App\Libraries\FotoSlide::kecil($f) : $f)) : '';
    }
}
