<?php
declare(strict_types=1);

namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\User as UserModel;
use app\model\Activation as ActivationModel;
use app\model\Software as SoftwareModel;
use app\service\ActivationService;
use think\facade\Log;

class Activation extends BaseController
{
    /**
     * 软件激活（ApiSign签名验证中间件）
     * POST /api/activation/activate
     * 参数: software_id, machine_code, phone, timestamp, sign
     */
    public function activate()
    {
        try {
            $softwareId  = $this->request->param('software_id');
            $machineCode = $this->request->param('machine_code');
            $phone       = $this->request->param('phone');

            if (empty($softwareId) || empty($machineCode) || empty($phone)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $software = SoftwareModel::where('software_id', $softwareId)
                ->where('is_enabled', 1)
                ->find();
            if (empty($software)) {
                return Result::error(ErrorCode::NOT_FOUND, '软件不存在或已禁用');
            }

            $user = UserModel::where('phone', $phone)->find();
            if (empty($user)) {
                $user = UserModel::create([
                    'phone'      => $phone,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $activation = ActivationModel::where('user_id', $user->id)
                ->where('software_id', $software->id)
                ->where('machine_code', $machineCode)
                ->where('status', 1)
                ->where('expire_at', '>', date('Y-m-d H:i:s'))
                ->find();

            if (empty($activation)) {
                return Result::error(ErrorCode::NOT_FOUND, '未找到有效的激活记录，请先购买授权');
            }

            $signData = Helper::generateSign([
                'software_id'  => $softwareId,
                'machine_code' => $machineCode,
                'expire_at'    => $activation->expire_at,
                'license_key'  => $activation->license_key,
            ]);

            return Result::success([
                'activation_id' => $activation->id,
                'machine_name'  => $activation->machine_name,
                'expire_at'     => $activation->expire_at,
                'license_key'   => $activation->license_key,
                'sign'          => $signData,
            ]);
        } catch (\Exception $e) {
            Log::error('激活查询失败', ['error' => $e->getMessage()]);
            return Result::error(ErrorCode::SERVER_ERROR, '激活查询失败');
        }
    }

    /**
     * 验证许可证（ApiSign签名验证中间件）
     * POST /api/activation/verify
     * 参数: software_id, machine_code, timestamp, sign
     */
    public function verify()
    {
        try {
            $softwareId  = $this->request->param('software_id');
            $machineCode = $this->request->param('machine_code');

            if (empty($softwareId) || empty($machineCode)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $software = SoftwareModel::where('software_id', $softwareId)
                ->where('is_enabled', 1)
                ->find();
            if (empty($software)) {
                return Result::error(ErrorCode::NOT_FOUND, '软件不存在或已禁用');
            }

            $activation = ActivationModel::where('software_id', $software->id)
                ->where('machine_code', $machineCode)
                ->where('status', 1)
                ->where('expire_at', '>', date('Y-m-d H:i:s'))
                ->find();

            if (empty($activation)) {
                return Result::success([
                    'valid'       => false,
                    'expire_at'   => '',
                    'license_key' => '',
                    'sign'        => '',
                ]);
            }

            $signData = Helper::generateSign([
                'software_id'  => $softwareId,
                'machine_code' => $machineCode,
                'expire_at'    => $activation->expire_at,
                'license_key'  => $activation->license_key,
            ]);

            return Result::success([
                'valid'       => true,
                'expire_at'   => $activation->expire_at,
                'license_key' => $activation->license_key,
                'sign'        => $signData,
            ]);
        } catch (\Exception $e) {
            Log::error('验证许可证失败', ['error' => $e->getMessage()]);
            return Result::error(ErrorCode::SERVER_ERROR, '验证许可证失败');
        }
    }

    /**
     * 心跳上报（ApiSign签名验证中间件）
     * POST /api/activation/heartbeat
     * 参数: software_id, machine_code, timestamp, sign
     */
    public function heartbeat()
    {
        try {
            $softwareId  = $this->request->param('software_id');
            $machineCode = $this->request->param('machine_code');

            if (empty($softwareId) || empty($machineCode)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $software = SoftwareModel::where('software_id', $softwareId)
                ->where('is_enabled', 1)
                ->find();
            if (empty($software)) {
                return Result::error(ErrorCode::NOT_FOUND, '软件不存在或已禁用');
            }

            ActivationService::heartbeat($software->id, $machineCode);

            return Result::success([], '心跳更新成功');
        } catch (\Exception $e) {
            Log::error('心跳上报失败', ['error' => $e->getMessage()]);
            return Result::error(ErrorCode::SERVER_ERROR, '心跳上报失败');
        }
    }
}
