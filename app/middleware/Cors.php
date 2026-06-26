<?php
declare(strict_types=1);

namespace app\middleware;

use think\Request;
use think\Response;

// [跨域资源共享中间件] 处理CORS预检请求及响应头，支持前后端分离架构下的跨域访问

class Cors
{
    /**
     * 处理请求
     * 为所有响应添加CORS相关头，直接拦截OPTIONS预检请求返回204
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle(Request $request, \Closure $next): Response
    {
        // 允许的来源，优先从环境变量读取，未配置则允许所有来源
        $allowOrigin = env('CORS_ALLOW_ORIGIN', '*');

        // 当前请求的来源
        $origin = $request->header('Origin', '');

        // 如果配置了具体域名且当前来源在白名单内，则回显该来源
        if ($allowOrigin !== '*' && $origin !== '') {
            $allowedList = array_map('trim', explode(',', $allowOrigin));
            if (in_array($origin, $allowedList, true)) {
                $allowOrigin = $origin;
            }
        }

        // 允许的HTTP方法
        $allowMethods = 'GET, POST, PUT, DELETE, OPTIONS';

        // 允许的请求头
        $allowHeaders = 'Content-Type, Authorization, X-Requested-With';

        // 预检缓存时间（秒）
        $maxAge = 86400;

        // 构建 CORS 响应头
        $corsHeaders = [
            'Access-Control-Allow-Origin'  => $allowOrigin,
            'Access-Control-Allow-Methods' => $allowMethods,
            'Access-Control-Allow-Headers' => $allowHeaders,
            'Access-Control-Max-Age'       => (string) $maxAge,
        ];

        // 允许携带凭证（Cookie等），仅在非通配来源时生效
        if ($allowOrigin !== '*') {
            $corsHeaders['Access-Control-Allow-Credentials'] = 'true';
        }

        // 拦截OPTIONS预检请求，直接返回204 No Content
        if ($request->method() === 'OPTIONS') {
            return response('', 204)->header($corsHeaders);
        }

        // 正常请求：通过中间件管道获取响应后附加 CORS 头
        $response = $next($request);
        $response->header($corsHeaders);

        return $response;
    }
}
