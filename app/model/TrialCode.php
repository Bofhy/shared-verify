<?php

namespace app\model;

use think\Model;

class TrialCode extends Model
{
    protected $table = 'trial_codes';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'            => 'int',
        'software_id'   => 'string',
        'code'          => 'string',
        'duration_value'=> 'int',
        'duration_unit' => 'string',
        'total_quantity' => 'int',
        'used_quantity'  => 'int',
        'valid_from'    => 'datetime',
        'valid_until'   => 'datetime',
        'is_enabled'    => 'int',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    public function scopeEnabled($query)
    {
        $query->where('is_enabled', 1);
    }

    public function usages()
    {
        return $this->hasMany(TrialCodeUsage::class, 'trial_code_id', 'id');
    }

    public function isValid(): bool
    {
        $now = date('Y-m-d H:i:s');
        return $this->getAttr('is_enabled')
            && $this->getAttr('valid_from') <= $now
            && $this->getAttr('valid_until') >= $now
            && $this->getAttr('used_quantity') < $this->getAttr('total_quantity');
    }

    public function calcExpireAt(): string
    {
        $value = (int)$this->getAttr('duration_value');
        $unit  = $this->getAttr('duration_unit');
        return match ($unit) {
            'day'   => date('Y-m-d H:i:s', strtotime("+{$value} days")),
            'hour'  => date('Y-m-d H:i:s', strtotime("+{$value} hours")),
            'month' => date('Y-m-d H:i:s', strtotime("+{$value} months")),
            default => date('Y-m-d H:i:s', strtotime("+{$value} days")),
        };
    }
}
