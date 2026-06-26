<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统设置模型
 * 对应数据库 settings 表
 */
class SystemSetting extends Model
{
    // 表名
    protected $table = 'settings';

    // 主键
    protected $pk = 'id';

    // 自动写入时间戳
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = false;
    protected $updateTime = 'updated_at';

    // 字段定义
    protected $field = [
        'id'            => 'int',
        'setting_key'   => 'string',
        'setting_value' => 'string',
        'description'   => 'string',
        'updated_at'    => 'datetime',
    ];
}
