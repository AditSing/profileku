<?php

namespace App\Controllers\Admin;

use App\Libraries\Audit as Jejak;
use CodeIgniter\Database\BaseBuilder;

/** Audit trail: siapa melakukan apa, kapan, dari mana (khusus Pemilik, hanya-baca) */
class Audit extends BaseAdmin
{
    private const PER_HALAMAN = 50;

    public function index()
    {
        $f        = $this->filter();
        $total    = $this->query($f)->countAllResults();
        $halaman  = max(1, (int) $this->request->getGet('hal'));
        $jmlHal   = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman  = min($halaman, $jmlHal);
        $baris    = $this->query($f)->orderBy('id', 'DESC')->limit(self::PER_HALAMAN, ($halaman - 1) * self::PER_HALAMAN)->get()->getResultArray();

        $db        = db_connect();
        $pengguna  = $db->table('audit_log')->select('user_id, MAX(user_nama) AS nama, MAX(user_email) AS email')->where('user_id IS NOT NULL')->groupBy('user_id')->orderBy('nama')->get()->getResultArray();
        $sejak     = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $ringkas   = [
            'hari'    => $db->table('audit_log')->where('waktu >=', $sejak)->countAllResults(),
            'gagal'   => $db->table('audit_log')->where('waktu >=', $sejak)->where('aksi', 'login_gagal')->countAllResults(),
            'ditolak' => $db->table('audit_log')->where('waktu >=', $sejak)->where('aksi', 'ditolak')->countAllResults(),
            'ip'      => $db->table('audit_log')->select('COUNT(DISTINCT ip) AS n')->where('waktu >=', $sejak)->get()->getRow()->n ?? 0,
        ];

        return $this->tampil('audit', compact('baris', 'total', 'halaman', 'jmlHal', 'pengguna', 'f', 'ringkas'), 'audit');
    }

    /** Unduh hasil filter sebagai CSV (dibuka di Excel/Google Sheets) */
    public function ekspor()
    {
        $f    = $this->filter();
        $rows = $this->query($f)->orderBy('id', 'DESC')->limit(20000)->get()->getResultArray();
        $out  = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        fputcsv($out, ['Waktu', 'Nama', 'Email', 'Peran', 'Aksi', 'Modul', 'Keterangan', 'Tombol', 'Hasil', 'Pesan', 'Perubahan', 'IP', 'Perangkat', 'User agent', 'Metode', 'URL'], ';');
        foreach ($rows as $r) {
            $ubah = [];
            foreach (json_decode((string) $r['perubahan'], true) ?: [] as $p) {
                foreach ($p['kolom'] as $k => [$lama, $baru]) {
                    $ubah[] = ($p['nama'] ?: $p['tabel'] . ' #' . $p['id']) . ' · ' . Jejak::labelKolom($k) . ': ' . (Jejak::tampilNilai($k, $lama) ?? '∅') . ' → ' . (Jejak::tampilNilai($k, $baru) ?? '∅');
                }
            }
            $sel = static fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v; // cegah formula injection
            fputcsv($out, array_map($sel, [
                $r['waktu'], $r['user_nama'], $r['user_email'], $r['peran'], Jejak::AKSI[$r['aksi']][0] ?? $r['aksi'],
                Jejak::MODUL[$r['modul'] ?? ''] ?? $r['modul'], $r['keterangan'], $r['tombol'], $r['hasil'], $r['pesan'],
                implode("\n", $ubah), $r['ip'], Jejak::perangkat($r['user_agent']), $r['user_agent'], $r['metode'], $r['url'],
            ]), ';');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        Jejak::catat('unduh', 'Mengekspor audit trail (' . count($rows) . ' catatan) ke CSV', ['modul' => 'audit', 'tombol' => 'Ekspor CSV']);

        return $this->response->download('audit-trail-' . date('Ymd-His') . '.csv', $csv)->setContentType('text/csv; charset=UTF-8');
    }

    private function filter(): array
    {
        $g    = fn (string $k) => trim((string) $this->request->getGet($k));
        $tgl  = static fn (string $v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';

        return [
            'aksi'   => isset(Jejak::AKSI[$g('aksi')]) || $g('aksi') === 'login_semua' ? $g('aksi') : '',
            'user'   => ctype_digit($g('user')) ? (int) $g('user') : 0,
            'dari'   => $tgl($g('dari')),
            'sampai' => $tgl($g('sampai')),
            'hasil'  => in_array($g('hasil'), ['berhasil', 'gagal', 'ditolak'], true) ? $g('hasil') : '',
            'q'      => mb_substr($g('q'), 0, 100),
        ];
    }

    private function query(array $f): BaseBuilder
    {
        $b = db_connect()->table('audit_log');
        if ($f['aksi'] === 'login_semua') {
            $b->whereIn('aksi', ['login', 'login_gagal', 'logout']);
        } elseif ($f['aksi'] !== '') {
            $b->where('aksi', $f['aksi']);
        }
        if ($f['user']) {
            $b->where('user_id', $f['user']);
        }
        if ($f['dari'] !== '') {
            $b->where('waktu >=', $f['dari'] . ' 00:00:00');
        }
        if ($f['sampai'] !== '') {
            $b->where('waktu <=', $f['sampai'] . ' 23:59:59');
        }
        if ($f['hasil'] !== '') {
            $b->where('hasil', $f['hasil']);
        }
        if ($f['q'] !== '') {
            $b->groupStart()->like('keterangan', $f['q'])->orLike('ip', $f['q'])->orLike('user_email', $f['q'])->orLike('user_nama', $f['q'])->orLike('perubahan', $f['q'])->groupEnd();
        }

        return $b;
    }
}
