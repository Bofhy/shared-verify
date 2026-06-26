<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class TrialCodeValidate extends Validate
{
    protected $rule = [
        'software_id'   => 'require|alphaDash|max:32',
        'duration_value'=> 'require|integer|>:0',
        'duration_unit' => 'require|in:day,hour,month',
        'total_quantity'=> 'require|integer|>=:1',
        'valid_from'    => 'require|date',
        'valid_until'   => 'require|date',
        'count'         => 'integer|>=:1|<=:1000',
    ];

    protected $message = [
        'software_id.require'    => '软件ID不能为空',
        'duration_value.require' => '时长值不能为空',
        'duration_value.>'       => '时长值必须大于0',
        'duration_unit.require'  => '时长单位不能为空',
        'duration_unit.in'       => '时长单位只能是day、hour或month',
        'total_quantity.require' => '总数量不能为空',
        'total_quantity.>='      => '总数量必须大于0',
        'count.<='               => '单次生成不能超过1000个',
    ];

    protected $scene = [
        'create'      => ['software_id', 'duration_value', 'duration_unit', 'total_quantity', 'valid_from', 'valid_until'],
        'batchCreate' => ['software_id', 'duration_value', 'duration_unit', 'total_quantity', 'valid_from', 'valid_until', 'count'],
    ];
}
