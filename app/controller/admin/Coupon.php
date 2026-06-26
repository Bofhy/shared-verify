<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\CouponCode;
use app\model\CouponUsage;
use app\model\Software;
use app\model\User;
use app\model\Order;
use think\facade\Db;
use think\facade\Log;

class Coupon extends BaseController
{
    /**
     * 优惠码列表
     * GET /admin/coupon/list
     * 参数: page, limit, software_id, code
     */
    public function list()
    {
        $page       = (int) $this->request->param('page', 1);
        $limit      = (int) $this->request->param('limit', 20);
        $softwareId = $this->request->param('software_id', '');
        $code       = $this->request->param('code', '');

        if ($limit > 100) {
            $limit = 100;
        }

        $query = CouponCode::where('is_deleted', 0);

        if (!empty($softwareId)) {
            $query->where('software_id', $softwareId);
        }

        if (!empty($code)) {
            $query->whereLike('code', '%' . $code . '%');
        }

        $query->order('id', 'desc');

        $total = $query->count();
        $list  = $query->withCount('usages')->page($page, $limit)->select();

        // 映射 withCount 生成的统计字段（usages_count -> used_count）
        $list->each(function ($item) {
            $item->used_count = $item->usages_count;
        });

        return Result::success([
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'list'  => $list,
        ]);
    }

    /**
     * 批量生成优惠码
     * POST /admin/coupon/generate
     * 参数: { software_id, type, discount_value, count, valid_from, valid_until }
     * type: discount(打折)/fixed(直降)/free(免费)
     */
    public function generate()
    {
        $softwareId   = $this->request->param('software_id', '');
        $type         = $this->request->param('type', '');
        $discountVal  = $this->request->param('discount_value', 0);
        $count        = $this->request->param('count', 1);
        $validFrom    = $this->request->param('valid_from', '');
        $validUntil   = $this->request->param('valid_until', '');

        if (empty($softwareId)) {
            return Result::error(ErrorCode::PARAM_MISSING, '请选择软件');
        }

        $software = Software::where('software_id', $softwareId)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $validTypes = ['discount', 'fixed', 'free'];
        if (!in_array($type, $validTypes)) {
            return Result::error(ErrorCode::PARAM_INVALID, '优惠类型无效，可选: discount/fixed/free');
        }

        // 打折类型折扣值校验: 0-100之间
        if ($type === 'discount') {
            if (!is_numeric($discountVal) || $discountVal <= 0 || $discountVal >= 100) {
                return Result::error(ErrorCode::PARAM_INVALID, '折扣值范围0-100(不含边界)');
            }
        }

        // 直降类型金额校验
        if ($type === 'fixed') {
            if (!is_numeric($discountVal) || $discountVal <= 0) {
                return Result::error(ErrorCode::PARAM_INVALID, '直降金额必须大于0');
            }
        }

        $count = (int) $count;
        if ($count < 1 || $count > 500) {
            return Result::error(ErrorCode::PARAM_INVALID, '生成数量范围1-500');
        }

        if (empty($validFrom) || empty($validUntil)) {
            return Result::error(ErrorCode::PARAM_MISSING, '有效期不能为空');
        }

        if (strtotime($validFrom) >= strtotime($validUntil)) {
            return Result::error(ErrorCode::PARAM_INVALID, '结束时间必须大于开始时间');
        }

        Db::startTrans();
        try {
            $generatedCodes = [];
            $existingCodes  = CouponCode::column('code');
            $now            = date('Y-m-d H:i:s');
            $insertData     = [];

            for ($i = 0; $i < $count; $i++) {
                // 生成唯一6位优惠码
                $code = Helper::generateCouponCode();
                $attempts = 0;
                while (in_array($code, $existingCodes) && $attempts < 100) {
                    $code = Helper::generateCouponCode();
                    $attempts++;
                }

                if ($attempts >= 100) {
                    Db::rollback();
                    return Result::error(ErrorCode::SYSTEM_ERROR, '生成优惠码失败，请减少数量后重试');
                }

                $existingCodes[] = $code;

                $insertData[] = [
                    'software_id'    => $softwareId,
                    'code'           => $code,
                    'type'           => $type,
                    'discount_value' => $type === 'free' ? 0 : $discountVal,
                    'valid_from'     => $validFrom,
                    'valid_until'    => $validUntil,
                    'is_enabled'     => 1,
                    'is_deleted'     => 0,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];

                $generatedCodes[] = $code;
            }

            // 批量插入
            CouponCode::insertAll($insertData);

            Db::commit();

            return Result::success([
                'count' => count($generatedCodes),
                'codes' => $generatedCodes,
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('生成失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '生成失败');
        }
    }

    /**
     * 优惠码详情（含使用记录）
     * GET /admin/coupon/detail/:id
     */
    public function detail($id)
    {
        $coupon = CouponCode::where('id', $id)->where('is_deleted', 0)->find();
        if (!$coupon) {
            return Result::error(ErrorCode::NOT_FOUND, '优惠码不存在');
        }

        $page  = (int) $this->request->param('page', 1);
        $limit = (int) $this->request->param('limit', 20);

        // 查询使用记录，关联用户和订单信息
        $usageQuery = CouponUsage::where('coupon_id', $id)
            ->with(['user' => function ($query) {
                $query->field('id,phone,nickname,created_at');
            }])
            ->order('id', 'desc');

        $usageTotal = $usageQuery->count();
        $usageList  = $usageQuery->page($page, $limit)->select();

        // 附加订单信息
        $usageList->each(function ($item) {
            if ($item->order_id) {
                $order = Order::find($item->order_id);
                $item->order_info = $order ? [
                    'order_no'   => $order->order_no,
                    'pay_status' => $order->pay_status,
                    'amount'     => $order->amount,
                ] : null;
            }
        });

        $typeMap = [
            'discount' => '打折',
            'fixed'    => '直降',
            'free'     => '免费',
        ];

        $couponData = $coupon->toArray();
        $couponData['type_name']   = $typeMap[$coupon->type] ?? $coupon->type;
        $couponData['used_count']  = CouponUsage::where('coupon_id', $id)->count();

        return Result::success([
            'coupon'     => $couponData,
            'usage'      => [
                'total' => $usageTotal,
                'page'  => $page,
                'limit' => $limit,
                'list'  => $usageList,
            ],
        ]);
    }

    /**
     * 切换优惠码启用状态
     * PUT /admin/coupon/toggle/:id
     */
    public function toggle($id)
    {
        $coupon = CouponCode::where('id', $id)->where('is_deleted', 0)->find();
        if (!$coupon) {
            return Result::error(ErrorCode::NOT_FOUND, '优惠码不存在');
        }

        $coupon->is_enabled = $coupon->is_enabled ? 0 : 1;
        $coupon->save();

        return Result::success([
            'id'         => $coupon->id,
            'is_enabled' => $coupon->is_enabled,
        ]);
    }

    /**
     * 删除优惠码（软删除）
     * DELETE /admin/coupon/delete/:id
     */
    public function delete($id)
    {
        $coupon = CouponCode::where('id', $id)->where('is_deleted', 0)->find();
        if (!$coupon) {
            return Result::error(ErrorCode::NOT_FOUND, '优惠码不存在');
        }

        $coupon->is_enabled = 0;
        $coupon->is_deleted = 1;
        $coupon->save();

        return Result::success([], '删除成功');
    }
}
