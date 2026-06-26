<?php
declare(strict_types=1);

namespace app\service;

use app\common\ErrorCode;
use app\model\CouponCode;
use app\model\CouponUsage;
use app\model\SoftwarePricing;
use think\facade\Db;
use think\facade\Log;

class CouponService
{
    /**
     * 查询优惠码信息（公开接口）
     *
     * @param string $softwareId 软件ID（software_id 字符串）
     * @param string $code       优惠码
     * @return array
     * @throws \Exception
     */
    public static function checkCoupon(string $softwareId, string $code): array
    {
        $coupon = CouponCode::where('software_id', $softwareId)
            ->where('code', $code)
            ->find();

        if (empty($coupon)) {
            throw new \Exception('优惠码不存在');
        }

        if (!$coupon->is_enabled) {
            throw new \Exception('优惠码已禁用');
        }

        return [
            'code'           => (string) $coupon->code,
            'type'           => (string) $coupon->type,
            'discount_value' => (float) $coupon->discount_value,
            'valid_until'    => (string) $coupon->valid_until,
            'remaining'      => (int) $coupon->remaining,
        ];
    }

    /**
     * 验证优惠码可用性
     *
     * @param int    $userId
     * @param mixed  $softwareId  软件ID（software_id 字符串）
     * @param string $code
     * @param mixed  $durationType
     * @param string $machineCode
     * @return array ['code' => 0/非0, 'msg' => string, 'data' => ['coupon_id' => int, 'discount_amount' => float]]
     */
    public static function validateCoupon(int $userId, $softwareId, string $code, $durationType, string $machineCode): array
    {
        try {
            $coupon = CouponCode::where('code', $code)->find();
            if (empty($coupon)) {
                return ['code' => ErrorCode::COUPON_NOT_FOUND, 'msg' => '优惠码不存在', 'data' => []];
            }
            if (!$coupon->is_enabled) {
                return ['code' => ErrorCode::COUPON_DISABLED, 'msg' => '优惠码已禁用', 'data' => []];
            }
            $now = date('Y-m-d H:i:s');
            if ((string) $coupon->valid_from > $now || (string) $coupon->valid_until < $now) {
                return ['code' => ErrorCode::COUPON_EXPIRED, 'msg' => '优惠码不在有效期内', 'data' => []];
            }
            if ((int) $coupon->remaining <= 0) {
                return ['code' => ErrorCode::COUPON_USED, 'msg' => '优惠码已用完', 'data' => []];
            }
            // 优惠码的 software_id 字段存储的是软件的 software_id（字符串），不是主键 id
            if ((string) $coupon->software_id !== (string) $softwareId) {
                return ['code' => ErrorCode::COUPON_BIND_SOFTWARE, 'msg' => '优惠码不适用于该软件', 'data' => []];
            }

            // 查询定价方案以计算优惠金额
            $pricing = SoftwarePricing::where('software_id', $softwareId)
                ->where('duration_type', $durationType)
                ->where('is_enabled', 1)
                ->find();
            if (empty($pricing)) {
                return ['code' => ErrorCode::PARAM_ERROR, 'msg' => '定价方案不存在或已禁用', 'data' => []];
            }

            $originalPrice  = (float) $pricing->price;
            $discountAmount = self::calculateDiscount(
                (string) $coupon->type,
                (float) $coupon->discount_value,
                $originalPrice
            );

            $couponId = (int) $coupon->id;

            // 预锁定优惠码，事务内加行锁防止并发超发
            Db::startTrans();
            try {
                $lockedCoupon = CouponCode::where('id', $couponId)->lock(true)->find();
                if (empty($lockedCoupon) || !$lockedCoupon->is_enabled) {
                    Db::rollback();
                    return ['code' => ErrorCode::COUPON_DISABLED, 'msg' => '优惠码已禁用', 'data' => []];
                }
                if ((int) $lockedCoupon->remaining <= 0) {
                    Db::rollback();
                    return ['code' => ErrorCode::COUPON_USED, 'msg' => '优惠码已用完', 'data' => []];
                }

                CouponUsage::create([
                    'coupon_id'    => $couponId,
                    'user_id'      => $userId,
                    'software_id'  => (string) $softwareId,
                    'machine_code' => $machineCode,
                    'order_no'     => '',
                    'status'       => 0,
                ]);

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                Log::error('预锁定优惠码失败: ' . $e->getMessage(), [
                    'user_id'   => $userId,
                    'coupon_id' => $couponId,
                    'code'      => $code,
                ]);
                return ['code' => ErrorCode::SYSTEM_ERROR, 'msg' => '系统错误', 'data' => []];
            }

            return [
                'code' => 0,
                'msg'  => 'ok',
                'data' => [
                    'coupon_id'       => $couponId,
                    'discount_amount' => round($discountAmount, 2),
                ],
            ];
        } catch (\Exception $e) {
            Log::error('验证优惠码异常: ' . $e->getMessage());
            return ['code' => ErrorCode::SYSTEM_ERROR, 'msg' => '系统错误', 'data' => []];
        }
    }

    /**
     * 释放优惠码（取消预锁定）
     *
     * @param int    $userId
     * @param int    $couponId
     * @param string $orderNo
     * @return bool
     */
    public static function releaseUsage(int $userId, int $couponId, string $orderNo): bool
    {
        try {
            $usage = CouponUsage::where('user_id', $userId)
                ->where('coupon_id', $couponId)
                ->where('status', 0)
                ->order('id', 'desc')
                ->find();

            if (empty($usage)) {
                Log::warning('释放优惠码失败：未找到预锁定记录', [
                    'user_id'   => $userId,
                    'coupon_id' => $couponId,
                    'order_no'  => $orderNo,
                ]);
                return false;
            }

            $usage->status = 2;
            $usage->save();

            Log::info('优惠码已释放', [
                'user_id'   => $userId,
                'coupon_id' => $couponId,
                'order_no'  => $orderNo,
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('释放优惠码异常: ' . $e->getMessage(), [
                'user_id'   => $userId,
                'coupon_id' => $couponId,
                'order_no'  => $orderNo,
            ]);
            return false;
        }
    }

    /**
     * 确认使用优惠码
     *
     * @param int $couponId
     * @param int $orderId
     * @return void
     * @throws \Exception 数据库异常时抛出，由调用方事务回滚
     */
    public static function confirmUsage(int $couponId, int $orderId): void
    {
        $usage = CouponUsage::where('coupon_id', $couponId)
            ->where('status', 0)
            ->order('id', 'desc')
            ->find();

        if (empty($usage)) {
            Log::warning('确认优惠码失败：未找到预锁定记录', [
                'coupon_id' => $couponId,
                'order_id'  => $orderId,
            ]);
            return;
        }

        try {
            $usage->status = 1;
            $usage->save();

            // 更新优惠码已使用数量 +1
            CouponCode::where('id', $couponId)->inc('used_quantity')->update();

            Log::info('优惠码已确认使用', [
                'coupon_id' => $couponId,
                'order_id'  => $orderId,
            ]);
        } catch (\Exception $e) {
            Log::error('确认优惠码异常: ' . $e->getMessage(), [
                'coupon_id' => $couponId,
                'order_id'  => $orderId,
            ]);
            throw $e;
        }
    }

    /**
     * 计算优惠金额
     * type=fixed 时直接抵扣；type=percent 时按比例折扣
     *
     * @param string $type
     * @param float  $discountValue
     * @param float  $originalPrice
     * @return float
     */
    private static function calculateDiscount(string $type, float $discountValue, float $originalPrice): float
    {
        if ($originalPrice <= 0) {
            return 0.0;
        }
        if ($type === 'fixed') {
            return min($discountValue, $originalPrice);
        }
        if ($type === 'percent') {
            $amount = $originalPrice * ($discountValue / 100);
            return min($amount, $originalPrice);
        }
        return 0.0;
    }
}
