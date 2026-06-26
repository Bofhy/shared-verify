<?php

namespace app\model;

use think\Model;

class CouponUsage extends Model
{
    protected $table = 'coupon_usage';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'           => 'int',
        'coupon_id'    => 'int',
        'user_id'      => 'int',
        'software_id'  => 'string',
        'machine_code' => 'string',
        'order_no'     => 'string',
        'status'       => 'int',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    public function coupon()
    {
        return $this->belongsTo(CouponCode::class, 'coupon_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_no', 'order_no');
    }
}
