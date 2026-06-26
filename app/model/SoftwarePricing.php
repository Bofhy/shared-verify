<?php

namespace app\model;

use think\Model;

class SoftwarePricing extends Model
{
    protected $table = 'software_pricing';
    protected $pk = 'id';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $field = [
        'id'            => 'int',
        'software_id'   => 'string',
        'duration_type' => 'string',
        'duration_label'=> 'string',
        'price'         => 'float',
        'sort_order'    => 'int',
        'is_enabled'    => 'int',
        'created_at'    => 'datetime',
    ];

    public function scopeEnabled($query)
    {
        $query->where('is_enabled', 1);
    }

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id', 'software_id');
    }
}
