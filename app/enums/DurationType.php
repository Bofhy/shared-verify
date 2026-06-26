<?php
declare(strict_types=1);

namespace app\enums;

/**
 * 时长类型枚举
 * 对应数据库 duration_type 字段
 */
enum DurationType: int
{
    case OneDay = 1;
    case SevenDays = 7;
    case ThirtyDays = 30;
    case NinetyDays = 90;
    case OneYear = 365;
    case Permanent = 0;

    /**
     * 获取中文标签
     */
    public function getLabel(): string
    {
        return match($this) {
            self::OneDay => '1天',
            self::SevenDays => '7天',
            self::ThirtyDays => '30天',
            self::NinetyDays => '90天',
            self::OneYear => '1年',
            self::Permanent => '永久',
        };
    }

    /**
     * 获取天数（永久返回0）
     */
    public function getDays(): int
    {
        return match($this) {
            self::Permanent => 0,
            default => $this->value,
        };
    }

    /**
     * 从值创建枚举
     */
    public static function fromValue(int $value): ?self
    {
        try {
            return self::from($value);
        } catch (\ValueError $e) {
            return null;
        }
    }
}
