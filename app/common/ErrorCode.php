<?php
declare(strict_types=1);

namespace app\common;

// [错误码常量定义类] 系统所有错误码的统一定义

class ErrorCode
{
    // ==================== 成功 ====================
    public const SUCCESS = 0;

    // ==================== 1000 参数与签名错误 ====================
    public const PARAM_MISSING     = 1001; // 缺少必要参数
    public const SIGN_INVALID      = 1002; // 签名验证失败
    public const SOFTWARE_INVALID  = 1003; // 软件ID不存在或已禁用
    public const PARAM_ERROR       = 1004; // 参数错误
    public const PARAM_INVALID     = 1005; // 参数格式无效
    public const RATE_LIMIT_EXCEEDED = 1006; // 请求过于频繁

    // ==================== 2000 用户错误 ====================
    public const USER_NOT_FOUND    = 2001; // 用户不存在
    public const USER_LOCKED       = 2002; // 用户已被锁定
    public const USER_AUTH_FAILED  = 2003; // 认证失败（Token无效/过期）
    public const LOGIN_FAILED      = 2004; // 登录失败

    // ==================== 3000 订单错误 ====================
    public const ORDER_NOT_FOUND   = 3001; // 订单不存在
    public const ORDER_EXPIRED     = 3002; // 订单已过期
    public const ORDER_PAID        = 3003; // 订单已支付，请勿重复操作

    // ==================== 4000 激活与权限错误 ====================
    public const ACTIVATION_FAILED = 4001; // 激活失败（机器码超限等）
    public const ACTIVATION_EXPIRED = 4002; // 授权已过期
    public const FORBIDDEN         = 4003; // 无权限访问
    public const NOT_FOUND         = 4004; // 资源不存在

    // ==================== 5000 系统错误 ====================
    public const SYSTEM_ERROR      = 5001; // 系统内部错误
    public const SERVER_ERROR      = 5001; // 服务器错误（SYSTEM_ERROR 别名）
    public const DB_ERROR          = 5002; // 数据库操作失败
    public const THIRD_PARTY_ERROR = 5003; // 第三方接口调用失败

    // ==================== 6000 优惠券错误 ====================
    public const COUPON_NOT_FOUND  = 6001; // 优惠券不存在
    public const COUPON_USED       = 6002; // 优惠券已使用
    public const COUPON_EXPIRED    = 6003; // 优惠券已过期
    public const COUPON_DISABLED   = 6004; // 优惠券已禁用
    public const COUPON_BIND_SOFTWARE = 6005; // 优惠券不适用于该软件
    public const COUPON_ALREADY_BOUND = 6006; // 优惠券已被绑定

    // ==================== 7000 试用码错误 ====================
    public const TRIAL_NOT_FOUND   = 7001; // 试用码不存在
    public const TRIAL_USED        = 7002; // 试用码已使用
    public const TRIAL_EXPIRED     = 7003; // 试用码已过期
    public const TRIAL_DISABLED    = 7004; // 试用码已禁用
    public const TRIAL_BIND_SOFTWARE = 7005; // 试用码不适用于该软件

    /**
     * 错误码 => 默认消息映射
     */
    private static $messages = [
        self::SUCCESS                  => '操作成功',
        self::PARAM_MISSING            => '缺少必要参数',
        self::SIGN_INVALID             => '签名验证失败',
        self::SOFTWARE_INVALID         => '软件ID不存在或已禁用',
        self::PARAM_ERROR              => '参数错误',
        self::PARAM_INVALID            => '参数格式无效',
        self::RATE_LIMIT_EXCEEDED      => '请求过于频繁，请稍后再试',
        self::USER_NOT_FOUND           => '用户不存在',
        self::USER_LOCKED              => '用户已被锁定',
        self::USER_AUTH_FAILED         => '认证失败，请重新登录',
        self::LOGIN_FAILED             => '用户名或密码错误',
        self::ORDER_NOT_FOUND          => '订单不存在',
        self::ORDER_EXPIRED            => '订单已过期',
        self::ORDER_PAID               => '订单已支付，请勿重复操作',
        self::ACTIVATION_FAILED        => '激活失败',
        self::ACTIVATION_EXPIRED       => '授权已过期',
        self::FORBIDDEN                => '无权限访问',
        self::NOT_FOUND                => '资源不存在',
        self::SYSTEM_ERROR             => '系统内部错误',
        self::SERVER_ERROR             => '系统内部错误',
        self::DB_ERROR                 => '数据库操作失败',
        self::THIRD_PARTY_ERROR        => '第三方接口调用失败',
        self::COUPON_NOT_FOUND         => '优惠券不存在',
        self::COUPON_USED              => '优惠券已使用',
        self::COUPON_EXPIRED           => '优惠券已过期',
        self::COUPON_DISABLED          => '优惠券已禁用',
        self::COUPON_BIND_SOFTWARE     => '优惠券不适用于该软件',
        self::COUPON_ALREADY_BOUND     => '优惠券已被绑定',
        self::TRIAL_NOT_FOUND          => '试用码不存在',
        self::TRIAL_USED               => '试用码已使用',
        self::TRIAL_EXPIRED            => '试用码已过期',
        self::TRIAL_DISABLED           => '试用码已禁用',
        self::TRIAL_BIND_SOFTWARE      => '试用码不适用于该软件',
    ];

    /**
     * 根据错误码获取默认消息
     *
     * @param int $code
     * @return string|null
     */
    public static function getMessage(int $code): ?string
    {
        return self::$messages[$code] ?? null;
    }
}
