<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class CouponValidate extends Validate
{
    protected $rule = [
        'software_id'    => 'require|alphaDash|max:32',
        'type'           => 'require|in:fixed,percent',
        'discount_value' => 'require|float|>:0',
        'total_quantity' => 'require|integer|>=:1',
        'valid_from'     => 'require|date',
        'valid_until'    => 'require|date',
        'count'          => 'integer|>=:1|<=:1000',
    ];

    protected $message = [
        'software_id.require'     => '软件ID不能为空',
        'type.require'            => '优惠类型不能为空',
        'type.in'                 => '优惠类型只能是fixed或percent',
        'discount_value.require'  => '优惠值不能为空',
        'discount_value.>'        => '优惠值必须大于0',
        'total_quantity.require'  => '总数量不能为空',
        'total_quantity.>='       => '总数量必须大于0',
        'count.<='                => '单次生成不能超过1000个',
    ];

    protected $scene = [
        'create'     => ['software_id', 'type', 'discount_value', 'total_quantity', 'valid_from', 'valid_until'],
        'batchCreate'=> ['software_id', 'type', 'discount_value', 'total_quantity', 'valid_from', 'valid_until', 'count'],
    ];
}
