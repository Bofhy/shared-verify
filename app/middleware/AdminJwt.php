<?php
declare(strict_types=1);

namespace app\middleware;

use app\common\ErrorCode;
use app\common\Result;
use app\model\Admin;
use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Firebase\JWT\BeforeValidException;
use think\Request;
use think\Response;
use think\facade\Log;

// [管理员JWT认证中间件] 校验管理后台请求中的Bearer Token，解析管理员身份并验证账号状态

class AdminJwt
{
    /**
     * 处理请求
     * 从Authorization头提取Bearer Token，解码JWT并将管理员ID注入请求对象
     * 同时校验管理员是否存在于数据库且状态正常
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle(Request $request, \Closure $next): Response
    {
        // 提取Authorization请求头
        $authorization = $request->header('Authorization', '');

        // 校验Bearer前缀
        if (empty($authorization) || strpos($authorization, 'Bearer ') !== 0) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '缺少或无效的认证令牌'), 401);
        }

        $token = substr($authorization, 7);

        // 从环境变量读取管理员JWT密钥（独立密钥，与管理员端隔离）
        $secret = env('ADMIN_JWT_SECRET', '');
        if ($secret === '') {
            // 未配置独立密钥时回退到通用密钥
            $secret = env('JWT_SECRET', '');
        }
        if ($secret === '') {
            return json(Result::error(ErrorCode::SYSTEM_ERROR, '服务端JWT配置异常'), 500);
        }

        try {
            // 解码JWT令牌（v6.x API：使用 Key 对象）
            $decoded = FirebaseJWT::decode($token, new Key($secret, 'HS256'));

            // 校验必要字段（使用 admin_id，兼容 admin_uid）
            $adminIdRaw = $decoded->admin_id ?? $decoded->admin_uid ?? null;
            if ($adminIdRaw === null || !is_numeric($adminIdRaw)) {
                return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌中缺少管理员标识'), 401);
            }

            $adminId = (int) $adminIdRaw;

            // 查询管理员记录，确认账号存在且状态正常
            $admin = Admin::where('id', $adminId)->where('is_enabled', 1)->find();
            if (!$admin) {
                return json(Result::error(ErrorCode::USER_AUTH_FAILED, '管理员账号不存在或已被禁用'), 401);
            }

            // 将管理员ID注入请求对象，后续控制器可直接通过 $request->adminId 获取
            $request->adminId = $adminId;
        } catch (ExpiredException $e) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌已过期，请重新登录'), 401);
        } catch (SignatureInvalidException $e) {
            Log::warning('管理员JWT签名无效', ['token_prefix' => substr($token, 0, 20)]);
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌签名无效'), 401);
        } catch (BeforeValidException $e) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌尚未生效'), 401);
        } catch (\UnexpectedValueException $e) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌格式异常'), 401);
        } catch (\Exception $e) {
            Log::error('管理员JWT认证未知异常', ['error' => $e->getMessage()]);
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '认证失败'), 401);
        }

        return $next($request);
    }
}
