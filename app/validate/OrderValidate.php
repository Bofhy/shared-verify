<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class OrderValidate extends Validate
{
    protected $rule = [
        'software_id'  => 'require|alphaDash|max:32',
        'phone'        => 'require|mobile',
        'duration_type'=> 'require|in:0,1,7,30,90,365',
        'machine_code' => 'require|alphaDash|max:64',
        'coupon_code'  => 'alphaDash|max:32',
    ];

    protected $message = [
        'software_id.require'   => '软件ID不能为空',
        'phone.require'         => '手机号不能为空',
        'phone.mobile'          => '手机号格式错误',
        'duration_type.require' => '时长类型不能为空',
        'duration_type.in'      => '时长类型无效',
        'machine_code.require'  => '机器码不能为空',
    ];

    protected $scene = [
        'create' => ['software_id', 'phone', 'duration_type', 'machine_code', 'coupon_code'],
    ];
}
