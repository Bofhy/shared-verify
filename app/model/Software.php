<?php

namespace app\model;

use think\Model;

class Software extends Model
{
    protected $table = 'softwares';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'               => 'int',
        'software_id'      => 'string',
        'name'             => 'string',
        'description'      => 'string',
        'api_secret'       => 'string',
        'machine_code_rule'=> 'string',
        'max_machines'     => 'int',
        'is_enabled'       => 'int',
        'is_deleted'       => 'int',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    public function scopeEnabled($query)
    {
        $query->where('is_enabled', 1);
    }

    public function pricings()
    {
        return $this->hasMany(SoftwarePricing::class, 'software_id', 'software_id');
    }

    public static function findById(string $softwareId): ?self
    {
        return self::where('software_id', $softwareId)->find();
    }
}
