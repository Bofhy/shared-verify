<?php
declare(strict_types=1);

namespace app\enums;

/**
 * 软件状态枚举
 * 对应数据库 is_enabled 字段
 */
enum SoftwareStatus: int
{
    case Disabled = 0;
    case Enabled = 1;

    public function getLabel(): string
    {
        return match($this) {
            self::Disabled => '已禁用',
            self::Enabled => '已启用',
        };
    }
}
