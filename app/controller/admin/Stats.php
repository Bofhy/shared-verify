<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\model\Order;
use app\model\User;
use app\model\Machine;
use app\model\Activation;
use app\model\CouponUsage;
use app\model\TrialCodeUsage;
use think\facade\Db;

class Stats extends BaseController
{
    /**
     * 仪表盘统计数据
     * GET /admin/stats/dashboard
     */
    public function dashboard()
    {
        $today = date('Y-m-d');

        // 今日订单数
        $todayOrders = Order::where('pay_status', 1)
            ->whereTime('paid_at', 'between', [$today . ' 00:00:00', $today . ' 23:59:59'])
            ->count();

        // 今日收入
        $todayRevenue = Order::where('pay_status', 1)
            ->whereTime('paid_at', 'between', [$today . ' 00:00:00', $today . ' 23:59:59'])
            ->sum('amount');

        // 总订单数
        $totalOrders = Order::where('pay_status', 1)->count();

        // 总收入
        $totalRevenue = Order::where('pay_status', 1)->sum('amount');

        // 总用户数
        $totalUsers = User::where('is_deleted', 0)->count();

        // 活跃机器数（有活跃激活记录的机器）
        $activeMachines = Activation::where('is_active', 1)
            ->group('machine_code')
            ->count();

        // 优惠码使用总数
        $totalCouponUsed = CouponUsage::count();

        // 试用码使用总数
        $totalTrialUsed = TrialCodeUsage::count();

        // 近7天订单趋势
        $recentDays = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));

            $dayOrders = Order::where('pay_status', 1)
                ->whereTime('paid_at', 'between', [$date . ' 00:00:00', $date . ' 23:59:59'])
                ->count();

            $dayRevenue = Order::where('pay_status', 1)
                ->whereTime('paid_at', 'between', [$date . ' 00:00:00', $date . ' 23:59:59'])
                ->sum('amount');

            $recentDays[] = [
                'date'    => $date,
                'orders'  => $dayOrders,
                'revenue' => round((float) $dayRevenue, 2),
            ];
        }

        // 今日新增用户
        $todayNewUsers = User::where('is_deleted', 0)
            ->whereTime('created_at', 'between', [$today . ' 00:00:00', $today . ' 23:59:59'])
            ->count();

        // 今日新增激活
        $todayActivations = Activation::whereTime('activated_at', 'between', [$today . ' 00:00:00', $today . ' 23:59:59'])
            ->count();

        return Result::success([
            'today_orders'     => $todayOrders,
            'today_revenue'    => round((float) $todayRevenue, 2),
            'total_orders'     => $totalOrders,
            'total_revenue'    => round((float) $totalRevenue, 2),
            'total_users'      => $totalUsers,
            'active_machines'  => $activeMachines,
            'total_coupon_used' => $totalCouponUsed,
            'total_trial_used' => $totalTrialUsed,
            'today_new_users'  => $todayNewUsers,
            'today_activations' => $todayActivations,
            'recent_days'      => $recentDays,
        ]);
    }

    /**
     * 收入趋势统计
     * GET /admin/stats/revenue
     * 参数: days (默认30)
     */
    public function revenue()
    {
        $days = (int) $this->request->param('days', 30);
        if ($days < 1) {
            $days = 1;
        }
        if ($days > 365) {
            $days = 365;
        }

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));

            $dayOrders = Order::where('pay_status', 1)
                ->whereTime('paid_at', 'between', [$date . ' 00:00:00', $date . ' 23:59:59'])
                ->count();

            $dayRevenue = Order::where('pay_status', 1)
                ->whereTime('paid_at', 'between', [$date . ' 00:00:00', $date . ' 23:59:59'])
                ->sum('amount');

            $result[] = [
                'date'    => $date,
                'orders'  => $dayOrders,
                'revenue' => round((float) $dayRevenue, 2),
            ];
        }

        return Result::success([
            'days' => $days,
            'list' => $result,
        ]);
    }

    /**
     * 软件激活统计
     * GET /admin/stats/activation
     * 参数: software_id (可选)
     */
    public function activation()
    {
        $softwareId = $this->request->param('software_id', '');

        $query = Activation::where('is_active', 1);

        if (!empty($softwareId)) {
            $query->where('software_id', $softwareId);
        }

        // 按软件分组统计
        $activationBySoftware = Db::table('activations')
            ->alias('a')
            ->where('a.is_active', 1)
            ->where(function ($q) use ($softwareId) {
                if (!empty($softwareId)) {
                    $q->where('a.software_id', $softwareId);
                }
            })
            ->group('a.software_id')
            ->field('a.software_id, COUNT(*) as active_count')
            ->select();

        $activationBySoftware->each(function ($item) {
            $software = \app\model\Software::where('software_id', $item->software_id)->find();
            $item->software_name = $software ? $software->name : '未知';
        });

        // 按时长类型分组统计
        $activationByDuration = Db::table('activations')
            ->alias('a')
            ->where('a.is_active', 1)
            ->where(function ($q) use ($softwareId) {
                if (!empty($softwareId)) {
                    $q->where('a.software_id', $softwareId);
                }
            })
            ->group('a.duration_type')
            ->field('a.duration_type, COUNT(*) as count')
            ->select();

        $durationMap = [
            'month'      => '月',
            'quarter'    => '季',
            'half_year'  => '半年',
            'year'       => '年',
            'lifetime'   => '终身',
            'trial'      => '试用',
        ];

        $activationByDuration->each(function ($item) use ($durationMap) {
            $item->duration_name = $durationMap[$item->duration_type] ?? $item->duration_type;
        });

        $totalActive = Activation::where('is_active', 1)
            ->when(!empty($softwareId), function ($q) use ($softwareId) {
                $q->where('software_id', $softwareId);
            })
            ->count();

        return Result::success([
            'total_active'           => $totalActive,
            'activation_by_software' => $activationBySoftware,
            'activation_by_duration' => $activationByDuration,
        ]);
    }
}
