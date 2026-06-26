<?php

// [应用配置]

use think\facade\Env;

return [
    // 应用名称
    'app_name'        => '共享软件验证后台',

    // 应用地址
    'app_host'        => Env::get('app.host', ''),

    // 应用调试模式
    'app_debug'       => Env::get('app.debug', false),

    // 应用Trace
    'app_trace'       => Env::get('app.trace', false),

    // 默认时区
    'default_timezone' => 'Asia/Shanghai',

    // 默认模块名
    'default_module'  => 'api',

    // 默认控制器名
    'default_controller' => 'Index',

    // 默认操作名
    'default_action'  => 'index',

    // 默认验证器
    'default_validate' => '',

    // 默认的空控制器名
    'empty_controller' => 'Error',

    // 自动多模块模式
    'auto_multi_module' => false,

    // 是否显示错误信息
    'show_error_msg'  => false,

    // 异常页面的模板文件
    'exception_tmpl'  => '',

    // 错误显示信息,非调试模式有效
    'error_message'   => '页面错误！请稍后再试～',

    // URL路由模式 0 普通 1 兼容 2 路由
    'url_route_must'  => true,

    // 是否强制路由
    'route_complete_match' => true,
];
