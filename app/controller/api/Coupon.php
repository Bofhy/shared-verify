<?php
declare(strict_types=1);
namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\service\CouponService;
use think\facade\Log;

class Coupon extends BaseController
{
    /**
     * 查询优惠码信息（公开接口，无需认证）
     * GET /api/coupon/check?software_id=xxx&code=xxx
     */
    public function check()
    {
        try {
            $softwareId = $this->request->param('software_id');
            $code       = $this->request->param('code');

            if (empty($softwareId) || empty($code)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $result = CouponService::checkCoupon($softwareId, $code);

            return Result::success($result);
        } catch (\Exception $e) {
            Log::error('查询优惠码失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '查询优惠码失败');
        }
    }

    /**
     * 验证优惠码可用性（需要JWT认证）
     * POST /api/coupon/validate
     * 参数: software_id, code, duration_type, machine_code
     */
    public function validateCoupon()
    {
        try {
            $userId       = $this->request->userId;
            $softwareId   = $this->request->param('software_id');
            $code         = $this->request->param('code');
            $durationType = $this->request->param('duration_type');
            $machineCode  = $this->request->param('machine_code');

            if (empty($softwareId) || empty($code) || empty($durationType) || empty($machineCode)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $result = CouponService::validateCoupon($userId, $softwareId, $code, $durationType, $machineCode);

            if ($result['code'] != 0) {
                return Result::error(ErrorCode::PARAM_ERROR, '优惠码不可用: ' . ($result['msg'] ?? '未知错误'));
            }

            return Result::success($result['data']);
        } catch (\Exception $e) {
            Log::error('验证优惠码失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '验证优惠码失败');
        }
    }

    /**
     * 释放优惠码使用（需要JWT认证）
     * POST /api/coupon/release
     * 参数: coupon_id, order_no
     */
    public function release()
    {
        try {
            $userId  = $this->request->userId;
            $couponId = $this->request->param('coupon_id');
            $orderNo = $this->request->param('order_no');

            if (empty($couponId) || empty($orderNo)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $result = CouponService::releaseUsage($userId, $couponId, $orderNo);

            return Result::success([], $result ? '释放成功' : '释放失败');
        } catch (\Exception $e) {
            Log::error('释放优惠码失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '释放优惠码失败');
        }
    }
}
