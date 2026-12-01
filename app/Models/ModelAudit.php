<?php

namespace App\Models;

use App\Libraries\Audit;
use CodeIgniter\Model;

/**
 * Model dasar yang mencatat setiap tambah/ubah/hapus ke audit trail,
 * lengkap dengan nilai lama dan nilai baru per kolom.
 */
abstract class ModelAudit extends Model
{
    /** @var array<int|string, array> baris sebelum diubah/dihapus */
    private array $auditLama = [];

    protected function initialize()
    {
        parent::initialize();
        $this->allowCallbacks = true;
        $this->afterInsert[]  = 'auditTambah';
        $this->beforeUpdate[] = 'auditAmbilLama';
        $this->afterUpdate[]  = 'auditUbah';
        $this->beforeDelete[] = 'auditAmbilLama';
        $this->afterDelete[]  = 'auditHapus';
    }

    protected function auditTambah(array $d): array
    {
        if (! empty($d['result'])) {
            Audit::rekam($this->table, 'tambah', $d['id'] ?? null, null, (array) $d['data']);
        }

        return $d;
    }

    protected function auditAmbilLama(array $d): array
    {
        $this->auditLama = [];
        $ids             = $d['id'] ?? null;
        if ($ids) {
            // Builder baru agar kondisi query yang sedang disusun tidak terganggu
            $rows = $this->db->table($this->table)->whereIn($this->primaryKey, (array) $ids)->get()->getResultArray();
            foreach ($rows as $r) {
                $this->auditLama[$r[$this->primaryKey]] = $r;
            }
        }

        return $d;
    }

    protected function auditUbah(array $d): array
    {
        if (! empty($d['result'])) {
            $data = (array) $d['data'];
            if ($d['id']) {
                foreach ((array) $d['id'] as $id) {
                    Audit::rekam($this->table, 'ubah', $id, $this->auditLama[$id] ?? null, $data);
                }
            } else {
                Audit::rekam($this->table, 'ubah', null, null, $data);
            }
        }
        $this->auditLama = [];

        return $d;
    }

    protected function auditHapus(array $d): array
    {
        if (! empty($d['result'])) {
            foreach ($this->auditLama as $id => $lama) {
                Audit::rekam($this->table, 'hapus', $id, $lama, null);
            }
        }
        $this->auditLama = [];

        return $d;
    }
}
