---
AIGC:
  ContentProducer: '001191110102MAD55U9H0F10002'
  ContentPropagator: '001191110102MAD55U9H0F10002'
  Label: '1'
  ProduceID: '51a24f4e-e800-4c79-8d5c-52229fa905e9'
  PropagateID: '51a24f4e-e800-4c79-8d5c-52229fa905e9'
  ReservedCode1: 'cdbf427e-1220-4fc3-8fc5-82d99a0ccdef'
  ReservedCode2: 'cdbf427e-1220-4fc3-8fc5-82d99a0ccdef'
---

# 共享软件验证后台系统

## 项目概述

这是一个共享软件验证后台系统，用于管理软件授权、激活、订单、支付等功能。系统提供：
- 用户端 API：软件激活、订单创建、支付等
- 管理后台 API：软件管理、优惠码管理、试用码管理、订单管理等
- 客户端 SDK API：激活验证、心跳上报等

**当前状态**: 开发阶段，存在多个待修复问题（详见 `code_review_report.md`）

---

## 更新日志

| 日期 | 版本 | 更新内容 |
|------|------|----------|
| 2026-06-26 | v0.1.0-alpha | 项目初始化：创建 Git 仓库、项目管理文件、完成代码审查 |

---

## 技术栈

| 技术 | 版本 | 说明 |
|------|------|------|
| PHP | >= 8.1 | 主要开发语言 |
| ThinkPHP | 6.1 | Web 框架 |
| ThinkORM | 3.0 | 数据库 ORM |
| firebase/php-jwt | 6.8 | JWT 认证（⚠️ 注意 v6.x API 变更） |
| GuzzleHTTP | 7.7 | HTTP 客户端（微信支付调用） |
| MySQL | 8.0 | 数据库 |
| Redis | 7（可选） | 缓存、频率限制 |
| 微信支付 | V3 | Native 支付 |

---

## 项目文件结构

```
shared-verify/
├── public/index.php          # 入口文件
├── app/
│   ├── controller/api/       # 用户端API（7个控制器）
│   │   ├── Activation.php    # 激活管理
│   │   ├── Coupon.php        # 优惠码
│   │   ├── Order.php         # 订单管理
│   │   ├── Pay.php           # 支付回调
│   │   ├── Software.php      # 软件信息
│   │   ├── Trial.php         # 试用码
│   │   └── User.php          # 用户登录
│   ├── controller/admin/     # 管理后台API（8个控制器）
│   │   ├── Auth.php          # 管理员认证
│   │   ├── Coupon.php        # 优惠码管理
│   │   ├── Order.php         # 订单管理
│   │   ├── Settings.php      # 系统设置
│   │   ├── Software.php      # 软件管理
│   │   ├── Stats.php         # 数据统计
│   │   ├── TrialCode.php     # 试用码管理
│   │   └── User.php          # 用户管理
│   ├── model/                # 数据模型（12个模型）
│   ├── middleware/           # 中间件（5个）
│   │   ├── AdminJwt.php      # 管理员JWT认证
│   │   ├── ApiSign.php       # API签名验证
│   │   ├── Cors.php          # CORS跨域
│   │   ├── RateLimit.php     # 频率限制
│   │   └── UserJwt.php       # 用户JWT认证
│   └── common/               # 公共类
│       ├── BaseController.php
│       ├── ErrorCode.php
│       ├── Helper.php
│       └── Result.php
├── config/                   # 配置文件
│   ├── app.php
│   ├── database.php
│   └── wechat.php
├── database/init.sql         # 数据库初始化
├── route/app.php             # 路由定义
├── frontend/index.html       # 用户端前端
├── admin-frontend/index.html # 管理后台前端
├── .trae/rules/              # AI辅助开发规范
├── _CONTEXT.md               # 项目上下文快速索引
├── code_review_report.md     # 代码审查报告
├── docs/tech/                # 技术文档目录
├── certs/                    # 微信支付证书
├── .env                      # 环境配置（不入版本库）
└── vendor/                   # Composer依赖
```

---

## 快速开始指南

### 1. 克隆项目
```bash
git clone <repository-url>
cd shared-verify
```

### 2. 安装依赖
```bash
composer install
```

### 3. 配置环境
```bash
cp .env.example .env
# 编辑 .env 填入数据库、Redis、JWT密钥等配置
```

### 4. 初始化数据库
```bash
mysql -u root -p
CREATE DATABASE shared_verify;
USE shared_verify;
SOURCE database/init.sql;
```

### 5. 启动开发服务器
```bash
php think run
# 或使用 Nginx + PHP-FPM
```

### 6. 访问应用
- 用户端：http://localhost/frontend/index.html
- 管理后台：http://localhost/admin-frontend/index.html

---

## 部署指南（宝塔面板）

### 1. 安装环境
宝塔面板 → 软件商店 → 安装：
- Nginx 1.20+
- MySQL 8.0
- PHP 8.1+（安装扩展：fileinfo, redis, openssl, pdo_mysql, mbstring, curl）
- Redis 7（可选）

### 2. 创建网站
- 添加站点，绑定域名
- 设置SSL证书（Let's Encrypt免费即可）
- 运行目录设为 `/public`

### 3. 上传代码
将 `shared-verify` 目录内容上传到网站根目录

### 4. 安装PHP依赖
SSH登录服务器，执行：
```bash
cd /www/wwwroot/你的域名
composer install
```

### 5. 导入数据库
- 宝塔 → 数据库 → phpMyAdmin
- 创建数据库 `shared_verify`
- 导入 `database/init.sql`

### 6. 配置环境
```bash
cp .env.example .env
```
编辑 `.env` 填入：
```ini
DB_HOST = 127.0.0.1
DB_NAME = shared_verify
DB_USER = root
DB_PASS = 你的数据库密码

REDIS_HOST = 127.0.0.1

JWT_SECRET = 随机32位字符串
ADMIN_JWT_SECRET = 另一个随机32位字符串
AES_KEY = 随机32位字符串
```

### 7. Nginx伪静态
宝塔 → 网站 → 设置 → 伪静态，填入：
```nginx
location / {
    if (!-e $request_filename) {
        rewrite ^(.*)$ /index.php?s=$1 last;
    }
}
```

### 8. 配置微信支付
登录管理后台（默认账号 admin / admin123），进入「系统设置」：
- 填入微信商户号、AppID、APIv3密钥
- 上传商户证书文件到 `certs/` 目录
- 设置支付回调地址：`https://你的域名/api/pay/wechat/callback`

---

## API概览

### 公开接口
| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /api/software/list | 软件列表 |
| GET | /api/software/{id}/pricing | 软件定价 |
| POST | /api/user/login | 手机号登录 |
| GET | /api/coupon/check | 查询优惠码可用数量 |
| GET | /api/trial/check | 查询试用码可用数量 |

### 用户接口（JWT认证）
| 方法 | 路径 | 说明 |
|------|------|------|
| GET | /api/user/info | 用户信息+设备列表 |
| DELETE | /api/user/machines/{id} | 解绑设备 |
| POST | /api/order/create | 创建订单（可选优惠码） |
| GET | /api/order/{order_no} | 查询订单状态 |
| POST | /api/coupon/validate | 验证优惠码 |
| POST | /api/coupon/release | 释放优惠码锁定 |

### 客户端SDK接口（API签名）
| 方法 | 路径 | 说明 |
|------|------|------|
| POST | /api/activation/activate | 激活请求 |
| POST | /api/activation/verify | 离线验证 |
| POST | /api/activation/heartbeat | 心跳上报 |
| POST | /api/trial/activate | 试用码激活 |

### 管理后台接口（Admin JWT）
| 方法 | 路径 | 说明 |
|------|------|------|
| POST | /api/admin/login | 管理员登录 |
| CRUD | /api/admin/software | 软件管理 |
| CRUD | /api/admin/coupons | 优惠码管理 |
| CRUD | /api/admin/trial-codes | 试用码管理 |
| GET | /api/admin/orders | 订单管理 |
| GET | /api/admin/users | 用户管理 |
| GET/PUT | /api/admin/settings | 系统设置 |
| GET | /api/admin/stats | 数据统计 |

---

## 默认账号
- 管理后台：admin / admin123
- ⚠️ 部署后请立即修改密码

---

## 待修复问题

详见 [code_review_report.md](file:///d:/Projects/shared-verify/code_review_report.md)，主要问题包括：
- 5 个严重问题（代码无法运行）
- 12 个安全问题
- 10+ 一致性问题
- 15 个代码质量问题

---

## 技术文档

技术文档位于 `docs/tech/` 目录，包括：
- PHP 8.1 特性和最佳实践
- ThinkPHP 6.1 API 变化
- firebase/php-jwt v6.x 使用指南

---

> AI生成