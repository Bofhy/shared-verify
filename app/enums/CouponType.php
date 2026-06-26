<?php
declare(strict_types=1);

namespace app\enums;

/**
 * 优惠码类型枚举
 * 对应数据库 type 字段
 */
enum CouponType: string
{
    case Fixed = 'fixed';
    case Percent = 'percent';

    public function getLabel(): string
    {
        return match($this) {
            self::Fixed => '固定金额',
            self::Percent => '百分比折扣',
        };
    }
}
