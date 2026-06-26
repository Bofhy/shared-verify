<?php
declare(strict_types=1);

namespace app\middleware;

use app\common\ErrorCode;
use app\common\Result;
use think\Request;
use think\Response;
use think\facade\Cache;

// [接口频率限制中间件] 基于Redis的滑动窗口频率控制，防止接口被恶意高频调用

class RateLimit
{
    // 默认频率限制：每分钟最大请求数
    private const DEFAULT_MAX_REQUESTS = 60;

    // 优惠券/试用码等敏感接口的频率限制
    private const STRICT_MAX_REQUESTS = 20;

    // 限制时间窗口（秒）
    private const WINDOW_SECONDS = 60;

    // 敏感路由关键字（匹配到时使用严格限制）
    private const STRICT_KEYWORDS = ['coupon', 'trial', 'activate', 'verify'];

    /**
     * 处理请求
     * 以客户端IP为维度进行频率限制，使用Redis原子计数器实现
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle(Request $request, \Closure $next): Response
    {
        // 获取客户端IP（兼容代理场景）
        $ip = $request->ip();

        // 根据路由判断是否使用严格限制
        $path   = strtolower($request->pathinfo());
        $isStrict = false;
        foreach (self::STRICT_KEYWORDS as $keyword) {
            if (strpos($path, $keyword) !== false) {
                $isStrict = true;
                break;
            }
        }

        $maxRequests = $isStrict ? self::STRICT_MAX_REQUESTS : self::DEFAULT_MAX_REQUESTS;

        // 构建Redis键名，包含IP和限制级别以区分不同限速策略
        $prefix   = $isStrict ? 'rate_limit:strict:' : 'rate_limit:normal:';
        $cacheKey = $prefix . md5($ip . $path);

        // 从Redis获取当前计数
        $current = Cache::get($cacheKey, 0);

        if ($current >= $maxRequests) {
            // 超出频率限制，返回429状态码
            return json(
                Result::error(ErrorCode::RATE_LIMIT_EXCEEDED),
                429
            );
        }

        // 原子递增计数器
        $current = Cache::inc($cacheKey);

        // 首次访问时设置过期时间，形成自然滑动窗口
        if ($current === 1) {
            Cache::set($cacheKey, $current, self::WINDOW_SECONDS);
        }

        // 在响应头中附加频率限制信息，方便客户端感知
        $response = $next($request);
        $response->header([
            'X-RateLimit-Limit'     => (string) $maxRequests,
            'X-RateLimit-Remaining' => (string) max(0, $maxRequests - $current),
            'X-RateLimit-Reset'     => (string) (self::WINDOW_SECONDS),
        ]);

        return $response;
    }
}
