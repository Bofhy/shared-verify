<?php

namespace app\model;

use think\Model;

class Admin extends Model
{
    protected $table = 'admins';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'              => 'int',
        'username'        => 'string',
        'password_hash'   => 'string',
        'last_login_at'   => 'datetime',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
    ];

    public function scopeEnabled($query)
    {
        $query->where('status', 1);
    }

    public function setPasswordHashAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    public function verifyPassword($password): bool
    {
        return password_verify($password, $this->getAttr('password_hash'));
    }

    public function recordLogin()
    {
        $this->save(['last_login_at' => date('Y-m-d H:i:s')]);
    }
}
