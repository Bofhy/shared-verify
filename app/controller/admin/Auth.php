<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\Admin;
use think\facade\Cache;
use think\facade\Log;

class Auth extends BaseController
{
    /**
     * 管理员登录
     * POST /api/admin/login
     * 参数: { username, password }
     */
    public function login()
    {
        $username = $this->request->param('username', '');
        $password = $this->request->param('password', '');

        if (empty($username) || empty($password)) {
            return Result::error(ErrorCode::PARAM_MISSING, '用户名和密码不能为空');
        }

        $admin = Admin::where('username', $username)->where('is_enabled', 1)->find();

        if (!$admin) {
            return Result::error(ErrorCode::LOGIN_FAILED);
        }

        if (!password_verify($password, $admin->password)) {
            return Result::error(ErrorCode::LOGIN_FAILED);
        }

        // 生成管理员专用JWT token
        $payload = [
            'admin_id'  => $admin->id,
            'username'  => $admin->username,
            'role'      => 'admin',
            'iat'       => time(),
            'exp'       => time() + 7200,
        ];

        // 从环境变量读取密钥，不使用默认值
        $secret = env('ADMIN_JWT_SECRET', '');
        if ($secret === '') {
            $secret = env('JWT_SECRET', '');
        }
        if ($secret === '') {
            return Result::error(ErrorCode::SYSTEM_ERROR, '服务端JWT配置异常');
        }

        $token = Helper::generateJwtToken($payload, $secret);

        // 更新最后登录时间
        $admin->last_login_at = date('Y-m-d H:i:s');
        $admin->save();

        return Result::success([
            'token' => $token,
            'admin' => [
                'id'       => $admin->id,
                'username' => $admin->username,
            ],
        ]);
    }

    /**
     * 管理员退出登录
     * POST /api/admin/logout
     */
    public function logout()
    {
        $adminId = $this->request->adminId;

        // 将当前token加入黑名单缓存
        $token = $this->request->header('Authorization', '');
        if (!empty($token)) {
            $token = str_ireplace('Bearer ', '', $token);
            Cache::set('admin_token_blacklist:' . md5($token), 1, 7200);
        }

        return Result::success([], '退出成功');
    }

    /**
     * 获取当前管理员信息
     * GET /api/admin/auth/info
     */
    public function info()
    {
        $adminId = $this->request->adminId;

        $admin = Admin::find($adminId);
        if (!$admin) {
            return Result::error(ErrorCode::NOT_FOUND, '管理员不存在');
        }

        return Result::success([
            'id'            => $admin->id,
            'username'      => $admin->username,
            'last_login_at' => $admin->last_login_at,
        ]);
    }

    /**
     * 修改密码
     * PUT /api/admin/auth/password
     * 参数: { old_password, new_password }
     */
    public function changePassword()
    {
        $adminId    = $this->request->adminId;
        $oldPwd     = $this->request->param('old_password', '');
        $newPwd     = $this->request->param('new_password', '');

        if (empty($oldPwd) || empty($newPwd)) {
            return Result::error(ErrorCode::PARAM_MISSING, '旧密码和新密码不能为空');
        }

        if (strlen($newPwd) < 6) {
            return Result::error(ErrorCode::PARAM_INVALID, '新密码长度不能少于6位');
        }

        $admin = Admin::find($adminId);
        if (!$admin) {
            return Result::error(ErrorCode::NOT_FOUND, '管理员不存在');
        }

        if (!password_verify($oldPwd, $admin->password)) {
            return Result::error(ErrorCode::LOGIN_FAILED, '旧密码错误');
        }

        $admin->password = password_hash($newPwd, PASSWORD_DEFAULT);
        $admin->save();

        // 退出当前登录，让管理员重新登录
        $token = $this->request->header('Authorization', '');
        if (!empty($token)) {
            $token = str_ireplace('Bearer ', '', $token);
            Cache::set('admin_token_blacklist:' . md5($token), 1, 7200);
        }

        return Result::success([], '密码修改成功，请重新登录');
    }
}
