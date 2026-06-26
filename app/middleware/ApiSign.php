<?php
declare(strict_types=1);

namespace app\middleware;

use app\common\ErrorCode;
use app\common\Helper;
use app\common\Result;
use app\model\Software;
use think\Request;
use think\Response;

// [API签名验证中间件] 校验客户端SDK请求的HMAC-SHA256签名，防止接口被伪造调用

class ApiSign
{
    // 时间戳允许的最大偏移量（秒），默认5分钟
    private const TIMESTAMP_TOLERANCE = 300;

    /**
     * 处理请求
     * 从请求参数中提取签名要素，校验时间戳有效性与HMAC签名正确性
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle(Request $request, \Closure $next): Response
    {
        $softwareId  = $request->param('software_id', '');
        $machineCode = $request->param('machine_code', '');
        $timestamp   = $request->param('timestamp', '');
        $sign        = $request->param('sign', '');

        // 校验必要参数是否齐全
        if ($softwareId === '' || $machineCode === '' || $timestamp === '' || $sign === '') {
            return json(Result::error(ErrorCode::PARAM_MISSING, '缺少必要签名参数'));
        }

        // 校验时间戳是否为有效数字
        if (!is_numeric($timestamp)) {
            return json(Result::error(ErrorCode::PARAM_MISSING, 'timestamp格式无效'));
        }

        $now = time();
        $ts  = (int) $timestamp;

        // 校验时间戳偏移是否在允许范围内，防止重放攻击
        if (abs($now - $ts) > self::TIMESTAMP_TOLERANCE) {
            return json(Result::error(ErrorCode::SIGN_INVALID, '请求已过期，请检查系统时间'));
        }

        // 查询软件记录，校验软件是否存在且已启用
        $software = Software::where('software_id', $softwareId)->where('is_enabled', 1)->find();
        if (!$software) {
            return json(Result::error(ErrorCode::SOFTWARE_INVALID));
        }

        // 使用AES解密数据库中存储的api_secret
        $aesKey = env('AES_SECRET_KEY', '');
        if ($aesKey === '') {
            return json(Result::error(ErrorCode::SYSTEM_ERROR, '服务端密钥配置异常'), 500);
        }

        $apiSecret = Helper::decryptSecret($software->api_secret, $aesKey);
        if ($apiSecret === false) {
            return json(Result::error(ErrorCode::SYSTEM_ERROR, 'API密钥解密失败'), 500);
        }

        // 拼接待签名字符串：software_id + machine_code + timestamp
        $rawString = $softwareId . $machineCode . $timestamp;

        // 使用HMAC-SHA256计算签名
        $expectedSign = hash_hmac('sha256', $rawString, $apiSecret);

        // 使用时间安全比较函数防止时序攻击
        if (!hash_equals($expectedSign, $sign)) {
            return json(Result::error(ErrorCode::SIGN_INVALID, '签名验证失败'));
        }

        // 验证通过，将软件ID和机器码注入请求对象
        $request->softwareId  = $softwareId;
        $request->machineCode = $machineCode;

        return $next($request);
    }
}
