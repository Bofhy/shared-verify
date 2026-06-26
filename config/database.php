<?php

// [数据库配置] 从环境变量读取

use think\facade\Env;

return [
    // 默认使用的数据库连接配置
    'default'      => Env::get('database.type', 'mysql'),

    // 数据库连接配置
    'connections'  => [
        'mysql' => [
            // 数据库类型
            'type'            => Env::get('database.type', 'mysql'),
            // 服务器地址
            'hostname'        => Env::get('database.hostname', '127.0.0.1'),
            // 数据库名
            'database'        => Env::get('database.database', 'shared_verify'),
            // 用户名
            'username'        => Env::get('database.username', 'root'),
            // 密码
            'password'        => Env::get('database.password', ''),
            // 端口
            'hostport'        => Env::get('database.port', '3306'),
            // 数据库连接参数
            'params'          => [
                \PDO::ATTR_STRINGIFY_FETCHES => false,
                \PDO::ATTR_EMULATE_PREPARES  => false,
            ],
            // 数据库编码默认采用utf8mb4
            'charset'         => Env::get('database.charset', 'utf8mb4'),
            // 数据库表前缀
            'prefix'          => Env::get('database.prefix', 'sv_'),

            // 数据库部署方式:0 集中式(单一服务器),1 分布式(主从服务器)
            'deploy'          => 0,

            // 数据库读写是否分离 主从式有效
            'rw_separate'     => false,

            // 读写分离后 主服务器数量
            'master_num'      => 1,

            // 指定从服务器序号
            'slave_no'        => '',

            // 是否严格检查字段是否存在
            'fields_strict'   => true,

            // 是否需要断线重连
            'break_reconnect' => false,

            // 监听SQL
            'trigger_sql'     => true,

            // 开启字段缓存
            'field_cache'     => true,

            // 字段缓存路径
            'schema_cache_path' => app()->getRuntimePath() . 'schema' . DIRECTORY_SEPARATOR,
        ],
    ],
];
