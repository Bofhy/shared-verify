<?php

namespace app\model;

use think\Model;

class User extends Model
{
    protected $table = 'users';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'         => 'int',
        'phone'      => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function findOrCreateByPhone(string $phone): self
    {
        $user = self::where('phone', $phone)->find();
        if ($user) {
            return $user;
        }
        return self::create(['phone' => $phone]);
    }

    public function machines()
    {
        return $this->hasMany(Machine::class, 'user_id', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }
}
