<?php

declare(strict_types=1);

namespace app\service;

use app\common\ErrorCode;
use app\model\Activation;
use app\model\TrialCode;
use app\model\TrialCodeUsage;
use app\model\User;
use think\facade\Db;
use think\facade\Log;

class TrialService
{
    /**
     * 查询试用码信息（公开接口）
     *
     * @param string $softwareId 软件标识
     * @param string $code       试用码
     * @return array 试用码基本信息
     * @throws \RuntimeException 试用码不存在或已禁用时抛出
     */
    public static function checkTrialCode(string $softwareId, string $code): array
    {
        $trialCode = TrialCode::where('software_id', $softwareId)
            ->where('code', $code)
            ->find();

        if (!$trialCode) {
            throw new \RuntimeException('试用码不存在');
        }

        if (!$trialCode->is_enabled) {
            throw new \RuntimeException('试用码已禁用');
        }

        $remaining = (int)$trialCode->total_quantity - (int)$trialCode->used_quantity;

        return [
            'code'           => $trialCode->code,
            'duration_value' => $trialCode->duration_value,
            'duration_unit'  => $trialCode->duration_unit,
            'valid_until'    => $trialCode->valid_until,
            'remaining'      => max(0, $remaining),
        ];
    }

    /**
     * 激活试用码
     *
     * @param string $softwareId  软件标识
     * @param string $machineCode 机器码
     * @param string $code        试用码
     * @param string $phone       手机号
     * @return array ['code' => 0成功/非0失败, 'msg' => '...', 'data' => [...]]
     */
    public static function activateTrial(string $softwareId, string $machineCode, string $code, string $phone): array
    {
        $trialCode = TrialCode::where('software_id', $softwareId)
            ->where('code', $code)
            ->find();

        if (!$trialCode) {
            return ['code' => ErrorCode::TRIAL_NOT_FOUND, 'msg' => '试用码不存在', 'data' => []];
        }

        if (!$trialCode->is_enabled) {
            return ['code' => ErrorCode::TRIAL_DISABLED, 'msg' => '试用码已禁用', 'data' => []];
        }

        $now = date('Y-m-d H:i:s');
        if ($trialCode->valid_from > $now || $trialCode->valid_until < $now) {
            return ['code' => ErrorCode::TRIAL_EXPIRED, 'msg' => '试用码不在有效期内', 'data' => []];
        }

        $remaining = (int)$trialCode->total_quantity - (int)$trialCode->used_quantity;
        if ($remaining <= 0) {
            return ['code' => ErrorCode::TRIAL_USED, 'msg' => '试用码可用次数已用完', 'data' => []];
        }

        $existingUsage = TrialCodeUsage::where('software_id', $softwareId)
            ->where('machine_code', $machineCode)
            ->find();
        if ($existingUsage) {
            return ['code' => ErrorCode::TRIAL_USED, 'msg' => '该机器码已激活过试用', 'data' => []];
        }

        Db::startTrans();
        try {
            $user = User::findOrCreateByPhone($phone);

            $expireAt   = $trialCode->calcExpireAt();
            $licenseKey = bin2hex(random_bytes(16));

            $activation = Activation::create([
                'user_id'      => $user->id,
                'software_id'  => $softwareId,
                'machine_code' => $machineCode,
                'order_no'     => '',
                'expire_at'    => $expireAt,
                'status'       => 1,
                'remark'       => '试用激活',
                'license_key'  => $licenseKey,
            ]);

            TrialCodeUsage::create([
                'trial_code_id' => $trialCode->id,
                'user_id'       => $user->id,
                'software_id'   => $softwareId,
                'machine_code'  => $machineCode,
                'phone'         => $phone,
                'activation_id' => $activation->id,
                'expire_at'     => $expireAt,
            ]);

            TrialCode::where('id', $trialCode->id)->inc('used_quantity')->update();

            Db::commit();

            Log::info('试用码激活成功', [
                'trial_code_id' => $trialCode->id,
                'software_id'   => $softwareId,
                'machine_code'  => $machineCode,
                'phone'         => $phone,
            ]);

            return [
                'code' => ErrorCode::SUCCESS,
                'msg'  => '激活成功',
                'data' => [
                    'activation_id' => $activation->id,
                    'expire_at'     => $expireAt,
                    'license_key'   => $licenseKey,
                ],
            ];
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('试用码激活失败', [
                'trial_code_id' => $trialCode->id,
                'software_id'   => $softwareId,
                'machine_code'  => $machineCode,
                'error'         => $e->getMessage(),
            ]);
            return ['code' => ErrorCode::SYSTEM_ERROR, 'msg' => '激活失败: ' . $e->getMessage(), 'data' => []];
        }
    }
}
