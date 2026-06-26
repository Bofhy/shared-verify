<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Log;
use app\common\Helper;
use app\model\Activation;

// [激活服务] 处理订单支付后的激活记录创建、心跳上报与机器解绑

class ActivationService
{
    /**
     * 订单支付后创建激活记录
     *
     * @param \app\model\Order $order 订单模型对象，包含 order_no, user_id, software_id, machine_code, duration_type, duration_value
     * @return \app\model\Activation
     * @throws \RuntimeException 创建失败时抛出
     */
    public static function activateForOrder($order): Activation
    {
        try {
            $durationType = (int) $order->duration_type;
            $days         = Helper::getDurationDays($durationType);

            // 永久授权（duration_type=6 或 days=0）使用固定过期时间
            if ($durationType === 6 || $days === 0) {
                $expireAt = '2099-12-31 23:59:59';
            } else {
                $expireAt = date('Y-m-d H:i:s', strtotime("+{$days} days"));
            }

            $licenseKey = bin2hex(random_bytes(16));

            $activation = Activation::create([
                'user_id'      => (int) $order->user_id,
                'software_id'  => $order->software_id,
                'machine_code' => $order->machine_code,
                'order_no'     => $order->order_no,
                'license_key'  => $licenseKey,
                'expire_at'    => $expireAt,
                'status'       => 1,
                'activated_at' => date('Y-m-d H:i:s'),
            ]);

            Log::info('激活记录创建成功', [
                'order_no'     => $order->order_no,
                'user_id'      => $order->user_id,
                'software_id'  => $order->software_id,
                'machine_code' => $order->machine_code,
                'expire_at'    => $expireAt,
            ]);

            return $activation;
        } catch (\Exception $e) {
            Log::error('创建激活记录失败', [
                'order_no' => $order->order_no ?? '',
                'error'    => $e->getMessage(),
            ]);
            throw new \RuntimeException('创建激活记录失败');
        }
    }

    /**
     * 更新心跳时间
     *
     * @param int    $softwareId  软件ID（数据库主键）
     * @param string $machineCode 机器码
     * @throws \RuntimeException 找不到记录或更新失败时抛出
     */
    public static function heartbeat(int $softwareId, string $machineCode): void
    {
        try {
            $activation = Activation::where('software_id', $softwareId)
                ->where('machine_code', $machineCode)
                ->where('status', 1)
                ->find();

            if (empty($activation)) {
                throw new \RuntimeException('激活记录不存在');
            }

            $activation->last_heartbeat = date('Y-m-d H:i:s');
            $activation->save();

            Log::info('心跳更新成功', [
                'software_id'  => $softwareId,
                'machine_code' => $machineCode,
            ]);
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('更新心跳失败', [
                'software_id'  => $softwareId,
                'machine_code' => $machineCode,
                'error'        => $e->getMessage(),
            ]);
            throw new \RuntimeException('更新心跳失败');
        }
    }

    /**
     * 解绑机器
     *
     * @param int $id 激活记录ID
     * @throws \RuntimeException 找不到记录或解绑失败时抛出
     */
    public static function unbindMachine(int $id): void
    {
        try {
            $activation = Activation::find($id);

            if (empty($activation)) {
                throw new \RuntimeException('激活记录不存在');
            }

            $activation->status = 0;
            $activation->save();

            Log::info('机器解绑成功', [
                'id' => $id,
            ]);
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('解绑机器失败', [
                'id'    => $id,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('解绑机器失败');
        }
    }
}
