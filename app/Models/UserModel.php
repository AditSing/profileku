<?php

namespace App\Models;


class UserModel extends ModelAudit
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama', 'email', 'password_hash', 'peran_id', 'aktif', 'harus_ganti_pw', 'last_login_at', 'totp_secret', 'totp_aktif', 'totp_langkah', 'kode_cadangan'];
    protected $useTimestamps = true;
}
