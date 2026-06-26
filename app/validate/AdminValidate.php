<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class AdminValidate extends Validate
{
    protected $rule = [
        'username'     => 'require|alphaDash|max:50',
        'password'     => 'require|min:6|max:32',
        'old_password' => 'require',
        'new_password' => 'require|min:6|max:32',
    ];

    protected $message = [
        'username.require'     => '用户名不能为空',
        'password.require'     => '密码不能为空',
        'password.min'         => '密码长度不能少于6位',
        'old_password.require' => '旧密码不能为空',
        'new_password.require' => '新密码不能为空',
        'new_password.min'     => '新密码长度不能少于6位',
    ];

    protected $scene = [
        'login'         => ['username', 'password'],
        'changePassword'=> ['old_password', 'new_password'],
    ];
}
