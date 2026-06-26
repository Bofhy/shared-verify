<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\model\Order as OrderModel;
use app\model\User;
use app\model\Software;
use app\model\CouponCode;
use app\model\CouponUsage;
use app\model\Activation;
use think\facade\Db;
use think\facade\Log;

class Order extends BaseController
{
    /**
     * 订单列表
     * GET /admin/order/list
     * 参数: page, limit, pay_status, software_id, date_start, date_end, order_no
     */
    public function list()
    {
        $page        = (int) $this->request->param('page', 1);
        $limit       = (int) $this->request->param('limit', 20);
        $payStatus   = $this->request->param('pay_status', '');
        $softwareId  = $this->request->param('software_id', '');
        $dateStart   = $this->request->param('date_start', '');
        $dateEnd     = $this->request->param('date_end', '');
        $orderNo     = $this->request->param('order_no', '');

        if ($limit > 100) {
            $limit = 100;
        }

        $query = OrderModel::where('is_deleted', 0);

        if ($payStatus !== '') {
            $query->where('pay_status', (int) $payStatus);
        }

        if (!empty($softwareId)) {
            $query->where('software_id', $softwareId);
        }

        if (!empty($orderNo)) {
            $query->whereLike('order_no', '%' . $orderNo . '%');
        }

        if (!empty($dateStart)) {
            $query->where('created_at', '>=', $dateStart);
        }

        if (!empty($dateEnd)) {
            $query->where('created_at', '<=', $dateEnd . ' 23:59:59');
        }

        $query->order('id', 'desc');

        $total = $query->count();
        $list  = $query->page($page, $limit)->select();

        // 附加用户昵称和软件名称
        $list->each(function ($item) {
            $user = User::find($item->user_id);
            $item->user_phone   = $user ? $user->phone : '';
            $item->user_nickname = $user ? $user->nickname : '';

            $software = Software::where('software_id', $item->software_id)->find();
            $item->software_name = $software ? $software->name : '';

            // 支付状态中文映射
            $statusMap = [
                0 => '待支付',
                1 => '已支付',
                2 => '已取消',
                3 => '已退款',
            ];
            $item->pay_status_name = $statusMap[$item->pay_status] ?? '未知';

            // 优惠信息
            if ($item->coupon_id) {
                $coupon = CouponCode::find($item->coupon_id);
                if ($coupon) {
                    $item->coupon_code = $coupon->code;
                    $item->coupon_type = $coupon->type;
                }
            }
        });

        return Result::success([
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'list'  => $list,
        ]);
    }

    /**
     * 订单详情
     * GET /admin/order/detail/:id
     */
    public function detail($id)
    {
        $order = OrderModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$order) {
            return Result::error(ErrorCode::NOT_FOUND, '订单不存在');
        }

        $orderData = $order->toArray();

        // 用户信息
        $user = User::find($order->user_id);
        $orderData['user'] = $user ? [
            'id'         => $user->id,
            'phone'      => $user->phone,
            'nickname'   => $user->nickname,
            'created_at' => $user->created_at,
        ] : null;

        // 软件信息
        $software = Software::where('software_id', $order->software_id)->find();
        $orderData['software'] = $software ? [
            'id'          => $software->id,
            'software_id' => $software->software_id,
            'name'        => $software->name,
        ] : null;

        // 优惠信息
        $orderData['coupon'] = null;
        if ($order->coupon_id) {
            $coupon = CouponCode::find($order->coupon_id);
            if ($coupon) {
                $typeMap = [
                    'discount' => '打折',
                    'fixed'    => '直降',
                    'free'     => '免费',
                ];
                $orderData['coupon'] = [
                    'id'             => $coupon->id,
                    'code'           => $coupon->code,
                    'type'           => $coupon->type,
                    'type_name'      => $typeMap[$coupon->type] ?? $coupon->type,
                    'discount_value' => $coupon->discount_value,
                ];

                // 优惠使用记录
                $couponUsage = CouponUsage::where('coupon_id', $coupon->id)
                    ->where('order_id', $order->id)
                    ->find();
                $orderData['coupon_usage'] = $couponUsage ? $couponUsage->toArray() : null;
            }
        }

        // 激活信息
        $activation = Activation::where('order_id', $order->id)->find();
        $orderData['activation'] = $activation ? [
            'id'              => $activation->id,
            'machine_code'    => $activation->machine_code,
            'activated_at'    => $activation->activated_at,
            'expires_at'      => $activation->expires_at,
            'is_active'       => $activation->is_active,
        ] : null;

        // 支付状态映射
        $statusMap = [
            0 => '待支付',
            1 => '已支付',
            2 => '已取消',
            3 => '已退款',
        ];
        $orderData['pay_status_name'] = $statusMap[$order->pay_status] ?? '未知';

        return Result::success($orderData);
    }

    /**
     * 手动退款
     * PUT /admin/order/refund/:id
     */
    public function refund($id)
    {
        $order = OrderModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$order) {
            return Result::error(ErrorCode::NOT_FOUND, '订单不存在');
        }

        if ($order->pay_status !== 1) {
            return Result::error(ErrorCode::PARAM_INVALID, '只有已支付订单才能退款');
        }

        Db::startTrans();
        try {
            $order->pay_status = 3;
            $order->refunded_at = date('Y-m-d H:i:s');
            $order->save();

            // 关联激活记录失效
            if ($order->id) {
                Activation::where('order_id', $order->id)
                    ->where('is_active', 1)
                    ->update([
                        'is_active'   => 0,
                        'deactivated_at' => date('Y-m-d H:i:s'),
                    ]);
            }

            Db::commit();

            return Result::success([], '退款成功');
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('退款失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '退款失败');
        }
    }
}
