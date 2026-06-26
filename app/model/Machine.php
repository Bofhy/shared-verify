<?php

namespace app\model;

use think\Model;

class Machine extends Model
{
    protected $table = 'machines';
    protected $pk = 'id';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $field = [
        'id'             => 'int',
        'user_id'        => 'int',
        'software_id'    => 'string',
        'machine_code'   => 'string',
        'nickname'       => 'string',
        'last_active_at' => 'datetime',
        'created_at'     => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id', 'software_id');
    }

    public static function findByCode(string $softwareId, string $machineCode): ?self
    {
        return self::where('software_id', $softwareId)
            ->where('machine_code', $machineCode)
            ->find();
    }
}
