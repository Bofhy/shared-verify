<?php

// [微信支付配置] 优先从环境变量读取，支持通过数据库设置表动态覆盖

use think\facade\Env;

return [
    // 是否启用
    'enabled'   => true,

    // 微信公众号/小程序 APPID
    'app_id'    => Env::get('wechat.app_id', ''),

    // 微信支付商户号
    'mch_id'    => Env::get('wechat.mch_id', ''),

    // 微信支付API密钥
    'api_key'   => Env::get('wechat.api_key', ''),

    // 证书路径（退款等操作需要）
    'cert_path' => Env::get('wechat.cert_path', ''),

    // 密钥路径
    'key_path'  => Env::get('wechat.key_path', ''),

    // 支付结果回调通知地址
    'notify_url' => Env::get('wechat.notify_url', ''),

    // 请求超时时间（秒）
    'timeout'   => 30,

    // 日志目录
    'log_dir'   => runtime_path() . 'wechat_pay' . DIRECTORY_SEPARATOR,
];
