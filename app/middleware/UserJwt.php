<?php
declare(strict_types=1);

namespace app\middleware;

use app\common\ErrorCode;
use app\common\Result;
use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Firebase\JWT\BeforeValidException;
use think\Request;
use think\Response;
use think\facade\Log;

// [用户JWT认证中间件] 校验前端请求中的Bearer Token，解析用户身份

class UserJwt
{
    /**
     * 处理请求
     * 从Authorization头提取Bearer Token，解码JWT并将用户ID注入请求对象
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

        // 从环境变量读取JWT密钥
        $secret = env('JWT_SECRET', '');
        if ($secret === '') {
            return json(Result::error(ErrorCode::SYSTEM_ERROR, '服务端JWT配置异常'), 500);
        }

        try {
            // 解码JWT令牌（v6.x API：使用 Key 对象）
            $decoded = FirebaseJWT::decode($token, new Key($secret, 'HS256'));

            // 校验必要字段（使用 sub 标准声明或 uid 兼容）
            $uid = $decoded->uid ?? $decoded->sub ?? null;
            if ($uid === null || !is_numeric($uid)) {
                return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌中缺少用户标识'), 401);
            }

            // 将用户ID注入请求对象，后续控制器可直接通过 $request->userId 获取
            $request->userId = (int) $uid;
        } catch (ExpiredException $e) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌已过期，请重新登录'), 401);
        } catch (SignatureInvalidException $e) {
            Log::warning('用户JWT签名无效', ['token_prefix' => substr($token, 0, 20)]);
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌签名无效'), 401);
        } catch (BeforeValidException $e) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌尚未生效'), 401);
        } catch (\UnexpectedValueException $e) {
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '令牌格式异常'), 401);
        } catch (\Exception $e) {
            Log::error('用户JWT认证未知异常', ['error' => $e->getMessage()]);
            return json(Result::error(ErrorCode::USER_AUTH_FAILED, '认证失败'), 401);
        }

        return $next($request);
    }
}
