<?php

namespace app\model;

use think\Model;
use think\model\attribute\Attribute;

class CouponCode extends Model
{
    protected $table = 'coupon_codes';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'             => 'int',
        'software_id'    => 'string',
        'code'           => 'string',
        'type'           => 'string',
        'discount_value' => 'float',
        'total_quantity'  => 'int',
        'used_quantity'   => 'int',
        'valid_from'     => 'datetime',
        'valid_until'    => 'datetime',
        'is_enabled'     => 'int',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];

    protected $append = ['remaining'];

    public function scopeEnabled($query)
    {
        $query->where('is_enabled', 1);
    }

    public function getRemainingAttr(): int
    {
        $unusedCount = CouponUsage::where('coupon_id', $this->id)
            ->where('status', 0)
            ->count();
        return max(0, (int)$this->getAttr('total_quantity') - (int)$this->getAttr('used_quantity') - $unusedCount);
    }

    public function usages()
    {
        return $this->hasMany(CouponUsage::class, 'coupon_id', 'id');
    }

    public function isValid(): bool
    {
        $now = date('Y-m-d H:i:s');
        return $this->getAttr('is_enabled')
            && $this->getAttr('valid_from') <= $now
            && $this->getAttr('valid_until') >= $now
            && $this->getAttr('remaining') > 0;
    }
}
