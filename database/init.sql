-- ============================================================
-- 共享软件验证后台 - 数据库初始化脚本
-- 数据库: shared_verify | 字符集: utf8mb4 | 排序: utf8mb4_general_ci
-- ============================================================

CREATE DATABASE IF NOT EXISTS `shared_verify` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `shared_verify`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- 1. admins 管理员表
-- ----------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL COMMENT '登录用户名',
  `password_hash` VARCHAR(255) NOT NULL COMMENT '密码哈希(bcrypt)',
  `last_login_at` DATETIME DEFAULT NULL COMMENT '最后登录时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';

-- 默认管理员: admin / admin123 (bcrypt hash)
INSERT INTO `admins` (`username`, `password_hash`) VALUES
('admin', '$2y$12$LJ3m4y2K0nQFWqC5Y8eHeOZt6XvRGFLqRKEwNqSKPFXgVhFyOaKme');

-- ----------------------------
-- 2. softwares 软件表
-- ----------------------------
DROP TABLE IF EXISTS `softwares`;
CREATE TABLE `softwares` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `software_id` VARCHAR(12) NOT NULL COMMENT '软件唯一标识 SW-XXXXXXXX',
  `name` VARCHAR(100) NOT NULL COMMENT '软件名称',
  `description` TEXT DEFAULT NULL COMMENT '软件描述',
  `api_secret` VARCHAR(64) NOT NULL COMMENT 'API签名密钥(AES加密存储)',
  `machine_code_rule` VARCHAR(500) DEFAULT NULL COMMENT '机器码生成规则说明',
  `max_machines` TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT '每用户最大绑定机器数',
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0禁用 1启用',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_software_id` (`software_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='软件表';

-- ----------------------------
-- 3. software_pricing 软件定价表
-- ----------------------------
DROP TABLE IF EXISTS `software_pricing`;
CREATE TABLE `software_pricing` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `duration_type` TINYINT UNSIGNED NOT NULL COMMENT '1=1天,7=7天,30=30天,90=90天,365=1年,0=永久',
  `duration_label` VARCHAR(20) NOT NULL COMMENT '显示名如"30天""永久"',
  `price` DECIMAL(10,2) NOT NULL COMMENT '价格(元)',
  `sort_order` SMALLINT NOT NULL DEFAULT 0 COMMENT '排序权重',
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0禁用 1启用',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_software_id` (`software_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='软件定价表';

-- ----------------------------
-- 4. users 用户表
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `phone` VARCHAR(20) NOT NULL COMMENT '手机号',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- ----------------------------
-- 5. machines 机器绑定表
-- ----------------------------
DROP TABLE IF EXISTS `machines`;
CREATE TABLE `machines` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL COMMENT '关联users.id',
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `machine_code` VARCHAR(128) NOT NULL COMMENT '机器码',
  `nickname` VARCHAR(50) DEFAULT NULL COMMENT '机器备注名',
  `last_active_at` DATETIME DEFAULT NULL COMMENT '最后活跃时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_sw_machine` (`user_id`, `software_id`, `machine_code`),
  KEY `idx_user_sw` (`user_id`, `software_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='机器绑定表';

-- ----------------------------
-- 6. coupon_codes 优惠码表
-- ----------------------------
DROP TABLE IF EXISTS `coupon_codes`;
CREATE TABLE `coupon_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `code` VARCHAR(6) NOT NULL COMMENT '优惠码(6位大写+数字)',
  `type` TINYINT UNSIGNED NOT NULL COMMENT '1=打折 2=直降 3=免费',
  `discount_value` DECIMAL(10,2) NOT NULL COMMENT 'type=1百分比如85; type=2直降金额',
  `total_quantity` INT UNSIGNED NOT NULL COMMENT '总可使用次数',
  `used_quantity` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '已使用次数(支付成功才累加)',
  `valid_from` DATETIME DEFAULT NULL COMMENT '生效开始时间',
  `valid_until` DATETIME DEFAULT NULL COMMENT '生效结束时间',
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0禁用 1启用',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_software_code` (`software_id`, `code`),
  KEY `idx_software_enabled` (`software_id`, `is_enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠码表';

-- ----------------------------
-- 7. coupon_usage 优惠码使用记录表
-- ----------------------------
DROP TABLE IF EXISTS `coupon_usage`;
CREATE TABLE `coupon_usage` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` INT UNSIGNED NOT NULL COMMENT '关联coupon_codes.id',
  `user_id` INT UNSIGNED DEFAULT NULL COMMENT '关联users.id',
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `machine_code` VARCHAR(128) NOT NULL COMMENT '使用时的机器码',
  `order_no` VARCHAR(32) DEFAULT NULL COMMENT '关联订单号',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=锁定 1=已使用 2=已释放',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_id` (`coupon_id`),
  KEY `idx_user_sw` (`user_id`, `software_id`),
  UNIQUE KEY `uk_coupon_user_machine` (`coupon_id`, `user_id`, `machine_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠码使用记录表';

-- ----------------------------
-- 8. trial_codes 试用码表
-- ----------------------------
DROP TABLE IF EXISTS `trial_codes`;
CREATE TABLE `trial_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `code` VARCHAR(4) NOT NULL COMMENT '试用码(4位大写+数字)',
  `duration_value` INT UNSIGNED NOT NULL COMMENT '时长数值',
  `duration_unit` TINYINT UNSIGNED NOT NULL COMMENT '1=小时 2=天',
  `total_quantity` INT UNSIGNED NOT NULL COMMENT '总可使用次数',
  `used_quantity` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '已使用次数',
  `valid_from` DATETIME DEFAULT NULL COMMENT '生效开始时间',
  `valid_until` DATETIME DEFAULT NULL COMMENT '生效结束时间',
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0禁用 1启用',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_software_code` (`software_id`, `code`),
  KEY `idx_software_enabled` (`software_id`, `is_enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='试用码表';

-- ----------------------------
-- 9. trial_code_usage 试用码使用记录表
-- ----------------------------
DROP TABLE IF EXISTS `trial_code_usage`;
CREATE TABLE `trial_code_usage` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trial_code_id` INT UNSIGNED NOT NULL COMMENT '关联trial_codes.id',
  `user_id` INT UNSIGNED DEFAULT NULL COMMENT '关联users.id',
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `machine_code` VARCHAR(128) NOT NULL COMMENT '使用时的机器码',
  `phone` VARCHAR(20) NOT NULL COMMENT '使用者的手机号',
  `activation_id` INT UNSIGNED DEFAULT NULL COMMENT '关联activations.id',
  `expire_at` DATETIME NOT NULL COMMENT '试用到期时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_trial_code_id` (`trial_code_id`),
  KEY `idx_user_sw` (`user_id`, `software_id`),
  UNIQUE KEY `uk_trial_user_machine` (`trial_code_id`, `user_id`, `machine_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='试用码使用记录表';

-- ----------------------------
-- 10. orders 订单表
-- ----------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(32) NOT NULL COMMENT '订单号 SV+时间戳+4位随机',
  `user_id` INT UNSIGNED NOT NULL COMMENT '关联users.id',
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `machine_code` VARCHAR(128) NOT NULL COMMENT '激活目标机器码',
  `phone` VARCHAR(20) NOT NULL COMMENT '下单手机号',
  `duration_type` TINYINT UNSIGNED NOT NULL COMMENT '购买时长类型',
  `duration_days` INT UNSIGNED NOT NULL COMMENT '购买天数 0=永久',
  `original_amount` DECIMAL(10,2) NOT NULL COMMENT '优惠前原价',
  `coupon_id` INT UNSIGNED DEFAULT NULL COMMENT '关联coupon_codes.id',
  `coupon_code` VARCHAR(6) DEFAULT NULL COMMENT '使用的优惠码',
  `coupon_discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '优惠金额',
  `amount` DECIMAL(10,2) NOT NULL COMMENT '实际支付金额',
  `pay_status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0未支付 1已支付 2已退款 3已关闭',
  `pay_time` DATETIME DEFAULT NULL COMMENT '支付成功时间',
  `transaction_id` VARCHAR(64) DEFAULT NULL COMMENT '微信支付交易号',
  `callback_raw` TEXT DEFAULT NULL COMMENT '微信回调原始数据JSON',
  `activation_id` INT UNSIGNED DEFAULT NULL COMMENT '关联activations.id',
  `expire_at` DATETIME DEFAULT NULL COMMENT '到期时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_no` (`order_no`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_software_id` (`software_id`),
  KEY `idx_pay_status` (`pay_status`),
  KEY `idx_transaction_id` (`transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表';

-- ----------------------------
-- 11. activations 激活记录表
-- ----------------------------
DROP TABLE IF EXISTS `activations`;
CREATE TABLE `activations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL COMMENT '关联users.id',
  `software_id` VARCHAR(12) NOT NULL COMMENT '关联softwares.software_id',
  `machine_code` VARCHAR(128) NOT NULL COMMENT '激活的机器码',
  `order_no` VARCHAR(32) DEFAULT NULL COMMENT '关联订单号',
  `source` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=付费购买 2=试用码',
  `trial_code_usage_id` INT UNSIGNED DEFAULT NULL COMMENT '试用码使用记录ID',
  `duration_type` TINYINT UNSIGNED NOT NULL COMMENT '时长类型',
  `duration_days` INT UNSIGNED NOT NULL COMMENT '授权天数 0=永久',
  `activated_at` DATETIME NOT NULL COMMENT '激活时间',
  `expire_at` DATETIME DEFAULT NULL COMMENT '到期时间 NULL=永久',
  `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0已失效 1生效中 2已转出',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_sw` (`user_id`, `software_id`),
  KEY `idx_sw_machine` (`software_id`, `machine_code`),
  KEY `idx_expire` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='激活记录表';

-- ----------------------------
-- 12. settings 系统设置表
-- ----------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL COMMENT '设置项键名',
  `setting_value` TEXT NOT NULL COMMENT '设置项值',
  `description` VARCHAR(255) DEFAULT NULL COMMENT '设置项说明',
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统设置表';

-- 预置系统设置
INSERT INTO `settings` (`setting_key`, `setting_value`, `description`) VALUES
('wechat_mch_id', '', '微信商户号'),
('wechat_appid', '', '微信应用ID'),
('wechat_api_key', '', '微信APIv3密钥'),
('wechat_cert_path', '', '商户证书路径(apiclient_cert.pem)'),
('wechat_key_path', '', '商户证书密钥路径(apiclient_key.pem)'),
('wechat_notify_url', '', '支付回调地址'),
('default_max_machines', '3', '默认每用户最大绑定机器数'),
('order_expire_minutes', '30', '订单过期时间(分钟)'),
('site_name', '软件授权中心', '站点名称'),
('site_logo', '', '站点Logo URL'),
('contact_info', '', '联系方式');

SET FOREIGN_KEY_CHECKS = 1;
