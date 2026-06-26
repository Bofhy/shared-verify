<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class SoftwareValidate extends Validate
{
    protected $rule = [
        'name'           => 'require|max:100',
        'description'    => 'max:500',
        'max_machines'   => 'integer|>=:1',
        'machine_code_rule' => 'max:50',
    ];

    protected $message = [
        'name.require'         => '软件名称不能为空',
        'name.max'             => '软件名称不能超过100个字符',
        'description.max'      => '描述不能超过500个字符',
        'max_machines.integer' => '最大机器数必须是整数',
        'max_machines.>='      => '最大机器数必须大于0',
    ];

    protected $scene = [
        'create' => ['name', 'description', 'max_machines', 'machine_code_rule'],
        'update' => ['name', 'description', 'max_machines', 'machine_code_rule'],
    ];
}
