<?php
declare(strict_types=1);

namespace app\enums;

/**
 * 订单支付状态枚举
 * 对应数据库 pay_status 字段
 */
enum OrderStatus: int
{
    case Pending = 0;
    case Paid = 1;
    case Cancelled = 2;
    case Refunded = 3;

    public function getLabel(): string
    {
        return match($this) {
            self::Pending => '待支付',
            self::Paid => '已支付',
            self::Cancelled => '已取消',
            self::Refunded => '已退款',
        };
    }
}
