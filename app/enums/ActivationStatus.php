<?php
declare(strict_types=1);

namespace app\enums;

/**
 * 激活状态枚举
 * 对应数据库 status 字段
 */
enum ActivationStatus: int
{
    case Inactive = 0;
    case Active = 1;

    public function getLabel(): string
    {
        return match($this) {
            self::Inactive => '已停用',
            self::Active => '有效',
        };
    }
}
