<?php

namespace app\model;

use think\Model;

class Order extends Model
{
    protected $table = 'orders';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $field = [
        'id'             => 'int',
        'order_no'       => 'string',
        'user_id'        => 'int',
        'software_id'    => 'string',
        'pricing_id'     => 'int',
        'machine_code'   => 'string',
        'amount'         => 'float',
        'discount_amount'=> 'float',
        'pay_amount'     => 'float',
        'coupon_id'      => 'int',
        'pay_method'     => 'string',
        'pay_time'       => 'datetime',
        'trade_no'       => 'string',
        'status'         => 'int',
        'remark'         => 'string',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];

    public function scopeUnpaid($query)
    {
        $query->where('status', 0);
    }

    public function scopePaid($query)
    {
        $query->where('status', 1);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id', 'software_id');
    }

    public function pricing()
    {
        return $this->belongsTo(SoftwarePricing::class, 'pricing_id', 'id');
    }

    public function coupon()
    {
        return $this->belongsTo(CouponCode::class, 'coupon_id', 'id');
    }

    public static function generateOrderNo(): string
    {
        return date('YmdHis') . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
    }
}
