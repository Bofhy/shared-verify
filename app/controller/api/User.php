<?php
declare(strict_types=1);

namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\User as UserModel;
use app\model\Activation;
use app\service\ActivationService;
use Firebase\JWT\JWT;
use think\facade\Db;
use think\facade\Log;

class User extends BaseController
{
    /**
     * 用户登录（通过手机号）
     * POST /api/user/login
     * 参数: phone
     */
    public function login()
    {
        try {
            $phone = $this->request->param('phone');
            if (empty($phone)) {
                return Result::error(ErrorCode::PARAM_ERROR, '手机号不能为空');
            }

            if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
                return Result::error(ErrorCode::PARAM_ERROR, '手机号格式不正确');
            }

            $user = UserModel::where('phone', $phone)->find();

            if (empty($user)) {
                $user = UserModel::create([
                    'phone'        => $phone,
                    'created_at'   => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            }

            $payload = [
                'iss'       => 'shared_verify',
                'sub'       => $user->id,
                'phone'     => $user->phone,
                'iat'       => time(),
                'exp'       => time() + 86400 * 7,
            ];

            $secret = Helper::getJwtSecret();
            $token  = JWT::encode($payload, $secret, 'HS256');

            return Result::success([
                'token' => $token,
                'user'  => [
                    'id'    => $user->id,
                    'phone' => $user->phone,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('登录失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '登录失败');
        }
    }

    /**
     * 获取用户信息（含指定软件的机器列表）
     * GET /api/user/info?software_id=xxx
     * 需要JWT认证
     */
    public function info()
    {
        try {
            $userId      = $this->request->userId;
            $softwareId  = $this->request->param('software_id');
            if (empty($softwareId)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少software_id参数');
            }

            $user = UserModel::find($userId);
            if (empty($user)) {
                return Result::error(ErrorCode::NOT_FOUND, '用户不存在');
            }

            $software = \app\model\Software::where('software_id', $softwareId)
                ->where('is_enabled', 1)
                ->find();
            if (empty($software)) {
                return Result::error(ErrorCode::NOT_FOUND, '软件不存在或已禁用');
            }

            $machines = Activation::where('user_id', $userId)
                ->where('software_id', $software->id)
                ->where('status', 1)
                ->field('id,machine_code,machine_name,activated_at,expire_at,last_heartbeat')
                ->order('id', 'desc')
                ->select();

            return Result::success([
                'user'          => [
                    'id'    => $user->id,
                    'phone' => $user->phone,
                ],
                'machines'      => $machines->toArray(),
                'max_machines'  => $software->max_machines,
                'current_count' => $machines->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('获取用户信息失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '获取用户信息失败');
        }
    }

    /**
     * 解绑机器
     * DELETE /api/user/machines/:id
     * 需要JWT认证
     */
    public function unbindMachine($id)
    {
        try {
            $userId = $this->request->userId;
            if (empty($id) || !is_numeric($id)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少机器记录ID');
            }

            $activation = Activation::find($id);
            if (empty($activation)) {
                return Result::error(ErrorCode::NOT_FOUND, '激活记录不存在');
            }

            if ($activation->user_id != $userId) {
                return Result::error(ErrorCode::FORBIDDEN, '无权操作此记录');
            }

            if ($activation->status != 1) {
                return Result::error(ErrorCode::PARAM_ERROR, '该记录已解绑或已过期');
            }

            ActivationService::unbindMachine($id);

            return Result::success([], '解绑成功');
        } catch (\Exception $e) {
            Log::error('解绑失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '解绑失败');
        }
    }
}
