<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\model\User as UserModel;
use app\model\Machine;
use app\model\Activation;
use app\model\Order;
use think\facade\Db;

class User extends BaseController
{
    /**
     * 用户列表
     * GET /admin/user/list
     * 参数: page, limit, phone
     */
    public function list()
    {
        $page  = (int) $this->request->param('page', 1);
        $limit = (int) $this->request->param('limit', 20);
        $phone = $this->request->param('phone', '');

        if ($limit > 100) {
            $limit = 100;
        }

        $query = UserModel::where('is_deleted', 0);

        if (!empty($phone)) {
            $query->whereLike('phone', '%' . $phone . '%');
        }

        $query->order('id', 'desc');

        $total = $query->count();
        $list  = $query->page($page, $limit)->select();

        // 附加统计信息
        $list->each(function ($item) {
            $item->machine_count   = Machine::where('user_id', $item->id)->where('is_deleted', 0)->count();
            $item->activation_count = Activation::where('user_id', $item->id)->count();
            $item->order_count     = Order::where('user_id', $item->id)->where('pay_status', 1)->count();
        });

        return Result::success([
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'list'  => $list,
        ]);
    }

    /**
     * 用户详情
     * GET /admin/user/detail/:id
     * 包含：用户信息 + 机器列表 + 激活记录 + 订单列表
     */
    public function detail($id)
    {
        $user = UserModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$user) {
            return Result::error(ErrorCode::NOT_FOUND, '用户不存在');
        }

        $userData = $user->toArray();

        // 机器列表
        $machines = Machine::where('user_id', $id)->where('is_deleted', 0)
            ->order('id', 'desc')
            ->select();

        // 激活记录
        $activationPage  = (int) $this->request->param('activation_page', 1);
        $activationLimit = (int) $this->request->param('activation_limit', 20);

        $activationQuery = Activation::where('user_id', $id)
            ->order('id', 'desc');

        $activationTotal     = $activationQuery->count();
        $activationList      = $activationQuery->page($activationPage, $activationLimit)->select();

        $activationList->each(function ($item) {
            // 关联软件名称
            $software = \app\model\Software::where('software_id', $item->software_id)->find();
            $item->software_name = $software ? $software->name : '';

            $statusMap = [
                0 => '未激活',
                1 => '已激活',
            ];
            $item->status_name = $statusMap[$item->is_active] ?? '未知';
        });

        // 订单列表
        $orderPage  = (int) $this->request->param('order_page', 1);
        $orderLimit = (int) $this->request->param('order_limit', 20);

        $orderQuery = Order::where('user_id', $id)->where('is_deleted', 0)
            ->order('id', 'desc');

        $orderTotal = $orderQuery->count();
        $orderList  = $orderQuery->page($orderPage, $orderLimit)->select();

        $orderList->each(function ($item) {
            $software = \app\model\Software::where('software_id', $item->software_id)->find();
            $item->software_name = $software ? $software->name : '';

            $statusMap = [
                0 => '待支付',
                1 => '已支付',
                2 => '已取消',
                3 => '已退款',
            ];
            $item->pay_status_name = $statusMap[$item->pay_status] ?? '未知';
        });

        return Result::success([
            'user'       => $userData,
            'machines'   => $machines,
            'activations' => [
                'total' => $activationTotal,
                'page'  => $activationPage,
                'limit' => $activationLimit,
                'list'  => $activationList,
            ],
            'orders'     => [
                'total' => $orderTotal,
                'page'  => $orderPage,
                'limit' => $orderLimit,
                'list'  => $orderList,
            ],
        ]);
    }

    /**
     * 禁用/启用用户
     * PUT /admin/user/toggle/:id
     */
    public function toggle($id)
    {
        $user = UserModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$user) {
            return Result::error(ErrorCode::NOT_FOUND, '用户不存在');
        }

        $user->is_enabled = $user->is_enabled ? 0 : 1;
        $user->save();

        return Result::success([
            'id'         => $user->id,
            'is_enabled' => $user->is_enabled,
        ]);
    }
}
