<?php

namespace App\Models;

/** Pesan dari form kontak di website */
class PesanModel extends ModelAudit
{
    protected $table         = 'pesan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama', 'email', 'isi', 'ip', 'user_agent', 'dibaca'];
    protected $useTimestamps = true;

    public function belumDibaca(): int
    {
        return $this->where('dibaca', 0)->countAllResults();
    }
}
