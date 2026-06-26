<?php
declare(strict_types=1);

namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\Order as OrderModel;
use app\model\Software as SoftwareModel;
use app\model\SoftwarePricing;
use app\service\ActivationService;
use app\service\WechatPayService;
use app\service\CouponService;
use think\facade\Db;
use think\facade\Log;

class Order extends BaseController
{
    /**
     * 创建订单
     * POST /api/order/create
     * 需要JWT认证
     * 参数: software_id, duration_type, machine_code, phone, coupon_code(可选)
     */
    public function create()
    {
        try {
            $userId       = $this->request->userId;
            $softwareId   = $this->request->param('software_id');
            $durationType = $this->request->param('duration_type');
            $machineCode  = $this->request->param('machine_code');
            $phone        = $this->request->param('phone');
            $couponCode   = $this->request->param('coupon_code', '');

            if (empty($softwareId) || empty($durationType) || empty($machineCode) || empty($phone)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $software = SoftwareModel::where('software_id', $softwareId)
                ->where('is_enabled', 1)
                ->find();
            if (empty($software)) {
                return Result::error(ErrorCode::NOT_FOUND, '软件不存在或已禁用');
            }

            $pricing = SoftwarePricing::where('software_id', $software->id)
                ->where('duration_type', $durationType)
                ->where('status', 1)
                ->find();
            if (empty($pricing)) {
                return Result::error(ErrorCode::NOT_FOUND, '定价方案不存在或已禁用');
            }

            $originalPrice = (float) $pricing->price;
            $discountAmount = 0.00;
            $couponId = 0;

            if (!empty($couponCode)) {
                $couponResult = CouponService::validateCoupon(
                    $userId,
                    $software->id,
                    $couponCode,
                    $durationType,
                    $machineCode
                );
                if ($couponResult['code'] != 0) {
                    return Result::error(
                        ErrorCode::PARAM_ERROR,
                        '优惠码不可用: ' . ($couponResult['msg'] ?? '未知错误')
                    );
                }

                $couponId       = $couponResult['data']['coupon_id'] ?? 0;
                $discountAmount = (float) ($couponResult['data']['discount_amount'] ?? 0);
            }

            $finalPrice = max(0, $originalPrice - $discountAmount);

            if ($finalPrice <= 0 && empty($couponCode)) {
                return Result::error(ErrorCode::PARAM_ERROR, '订单金额异常');
            }

            $orderNo = Helper::generateOrderNo();

            Db::startTrans();
            try {
                $order = OrderModel::create([
                    'order_no'       => $orderNo,
                    'user_id'        => $userId,
                    'software_id'    => $software->id,
                    'software_sid'   => $softwareId,
                    'pricing_id'     => $pricing->id,
                    'duration_type'  => $durationType,
                    'duration_value' => $pricing->duration_value,
                    'machine_code'   => $machineCode,
                    'phone'          => $phone,
                    'original_price' => $originalPrice,
                    'discount_amount'=> $discountAmount,
                    'final_price'    => $finalPrice,
                    'coupon_id'      => $couponId,
                    'coupon_code'    => $couponCode,
                    'pay_status'     => 0,
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);

                if ($finalPrice <= 0) {
                    Db::commit();

                    ActivationService::activateForOrder($order);

                    return Result::success([
                        'order_no'       => $orderNo,
                        'qr_code_url'    => '',
                        'expire_at'      => '',
                        'original_price' => $originalPrice,
                        'discount_amount'=> $discountAmount,
                        'final_price'    => $finalPrice,
                        'is_free'        => true,
                    ], '免费订单创建成功');
                }

                $payResult = WechatPayService::createOrder([
                    'order_no'  => $orderNo,
                    'amount'    => $finalPrice,
                    'body'      => $software->name . ' - ' . $pricing->description,
                    'notify_url'=> url('api/pay/wechatCallback', [], false, true),
                ]);

                if (empty($payResult['code_url'])) {
                    Db::rollback();
                    return Result::error(ErrorCode::SERVER_ERROR, '创建支付订单失败');
                }

                if (!empty($payResult['expire_at'])) {
                    $order->expire_at = $payResult['expire_at'];
                    $order->save();
                }

                Db::commit();

                return Result::success([
                    'order_no'       => $orderNo,
                    'qr_code_url'    => $payResult['code_url'],
                    'expire_at'      => $payResult['expire_at'] ?? '',
                    'original_price' => $originalPrice,
                    'discount_amount'=> $discountAmount,
                    'final_price'    => $finalPrice,
                ], '订单创建成功');
            } catch (\Exception $e) {
                Db::rollback();
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('创建订单失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '创建订单失败');
        }
    }

    /**
     * 查询订单详情
     * GET /api/order/:order_no
     * 需要JWT认证
     */
    public function detail($orderNo)
    {
        try {
            $userId = $this->request->userId;
            if (empty($orderNo)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少订单号');
            }

            $order = OrderModel::where('order_no', $orderNo)
                ->where('user_id', $userId)
                ->find();
            if (empty($order)) {
                return Result::error(ErrorCode::NOT_FOUND, '订单不存在');
            }

            $statusMap = [
                0 => '待支付',
                1 => '已支付',
                2 => '已取消',
                3 => '已退款',
            ];

            return Result::success([
                'order_no'       => $order->order_no,
                'software_sid'   => $order->software_sid,
                'duration_type'  => $order->duration_type,
                'duration_value' => $order->duration_value,
                'machine_code'   => $order->machine_code,
                'original_price' => $order->original_price,
                'discount_amount'=> $order->discount_amount,
                'final_price'    => $order->final_price,
                'pay_status'     => $order->pay_status,
                'pay_status_text'=> $statusMap[$order->pay_status] ?? '未知',
                'pay_time'       => $order->pay_time,
                'transaction_id' => $order->transaction_id,
                'created_at'     => $order->created_at,
            ]);
        } catch (\Exception $e) {
            Log::error('查询订单失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '查询订单失败');
        }
    }
}
