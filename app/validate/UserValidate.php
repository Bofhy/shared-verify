<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class UserValidate extends Validate
{
    protected $rule = [
        'phone' => 'require|mobile',
    ];

    protected $message = [
        'phone.require' => '手机号不能为空',
        'phone.mobile'  => '手机号格式错误',
    ];

    protected $scene = [
        'login' => ['phone'],
    ];
}
