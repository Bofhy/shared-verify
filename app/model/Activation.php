<?php

namespace app\model;

use think\Model;

class Activation extends Model
{
    protected $table = 'activations';
    protected $pk = 'id';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'            => 'int',
        'user_id'       => 'int',
        'software_id'   => 'string',
        'machine_code'  => 'string',
        'order_no'      => 'string',
        'expire_at'     => 'datetime',
        'status'        => 'int',
        'remark'        => 'string',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    public function scopeActive($query)
    {
        $query->where('status', 1);
    }

    public function isExpired(): bool
    {
        return strtotime($this->getAttr('expire_at')) < time();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id', 'software_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_no', 'order_no');
    }

    public static function findByMachine(string $softwareId, string $machineCode): ?self
    {
        return self::where('software_id', $softwareId)
            ->where('machine_code', $machineCode)
            ->where('status', 1)
            ->where('expire_at', '>', date('Y-m-d H:i:s'))
            ->find();
    }

    public function activate(string $expireAt): bool
    {
        return $this->save([
            'status'    => 1,
            'expire_at' => $expireAt,
        ]);
    }

    public function deactivate(): bool
    {
        return $this->save(['status' => 0]);
    }
}
