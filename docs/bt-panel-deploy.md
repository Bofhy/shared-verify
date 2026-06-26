# 宝塔面板部署指南

**项目名称**: shared-verify 共享软件验证后台系统
**技术栈**: PHP 8.1+ / ThinkPHP 6.1 / MySQL 8.0 / Redis / Nginx

---

## 一、环境要求

| 组件 | 最低版本 | 推荐版本 |
|------|----------|----------|
| 宝塔面板 | 7.x | 8.x+ |
| PHP | 8.1 | 8.2/8.3 |
| MySQL | 5.7 | 8.0 |
| Redis | 5.0 | 7.0+ |
| Nginx | 1.20 | 1.24+ |
| Composer | 2.x | 2.x |

---

## 二、安装宝塔面板

### 2.1 安装宝塔

登录服务器执行以下命令（以 CentOS 7/8 为例）：

```bash
# CentOS
yum install -y wget && wget -O install.sh https://download.bt.cn/install/install_6.0.sh && sh install.sh ed8484bec

# Ubuntu/Debian
wget -O install.sh https://download.bt.cn/install/install-ubuntu_6.0.sh && sudo bash install.sh ed8484bec
```

安装完成后记录面板地址、账号和密码。

### 2.2 安装 LNMP 环境

登录宝塔面板后，在弹出的环境安装窗口中：

1. **Nginx** → 选择 `1.24` → 编译安装
2. **MySQL** → 选择 `MySQL 8.0`（或 5.7）→ 编译安装
3. **PHP** → 选择 `PHP 8.2`（或 8.1）→ 编译安装
4. **Redis** → 选择 `Redis 7.0` → 编译安装

> 勾选「编译安装」，等待全部完成（约 20-40 分钟）。

---

## 三、配置 PHP

### 3.1 安装 PHP 扩展

**宝塔面板 → 软件商店 → PHP 8.2 → 设置 → 安装扩展**

必须安装的扩展：

| 扩展 | 用途 |
|------|------|
| `fileinfo` | 文件上传/检测 |
| `redis` | 缓存与频率限制 |
| `mysqli` | MySQL 连接 |
| `pdo_mysql` | 数据库 PDO 连接 |
| `openssl` | 加密/签名 |
| `mbstring` | 多字节字符串 |
| `curl` | HTTP 请求（微信支付） |
| `bcmath` | 精确数值计算 |

### 3.2 禁用函数处理

**宝塔面板 → PHP 8.2 → 设置 → 禁用函数**

删除以下函数（Composer 和 ThinkPHP 需要）：

```
putenv
proc_open
proc_get_status
symlink
```

### 3.3 安装 Composer

宝塔面板默认已集成 Composer。如果没有：

```bash
# SSH 登录服务器执行
php -r "copy('https://install.phpcomposer.com/installer', 'composer-setup.php');"
php composer-setup.php
php -r "unlink('composer-setup.php');"
mv composer.phar /usr/local/bin/composer
```

配置国内镜像加速：

```bash
composer config -g repo.packagist composer https://mirrors.cloud.tencent.com/composer/
```

---

## 四、创建网站与数据库

### 4.1 创建数据库

**宝塔面板 → 数据库 → 添加数据库**

| 配置项 | 值 |
|--------|-----|
| 数据库名 | `shared_verify` |
| 用户名 | `shared_verify` |
| 密码 | 自动生成（记录下来） |
| 访问权限 | 本地服务器 |
| 字符集 | `utf8mb4` |

### 4.2 导入数据库

```bash
# SSH 登录后执行
mysql -u shared_verify -p shared_verify < /www/wwwroot/shared-verify/database/init.sql
```

或通过宝塔面板：**数据库 → 导入 → 上传 `database/init.sql` → 导入**

### 4.3 创建网站

**宝塔面板 → 网站 → 添加站点**

| 配置项 | 值 |
|--------|-----|
| 域名 | `api.yourdomain.com` |
| 根目录 | `/www/wwwroot/shared-verify/public` |
| PHP版本 | `PHP-8.2` |
| 数据库 | 不创建（已在上一步创建） |

> **重要**：网站根目录必须指向 `public` 子目录，不能指向项目根目录。

---

## 五、部署项目代码

### 5.1 上传代码

**方式一：Git 克隆（推荐）**

```bash
cd /www/wwwroot
git clone https://your-repo-url.git shared-verify
```

**方式二：宝塔面板上传**

将本地项目打包为 `zip`，通过宝塔文件管理上传到 `/www/wwwroot/` 并解压。

### 5.2 设置目录权限

```bash
# SSH 执行
cd /www/wwwroot/shared-verify

# 设置所有者为 www 用户
chown -R www:www /www/wwwroot/shared-verify

# 设置目录权限
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;

# 运行时目录需要写权限
chmod -R 755 runtime/
chown -R www:www runtime/
```

### 5.3 安装 Composer 依赖

```bash
cd /www/wwwroot/shared-verify
composer install --no-dev --optimize-autoloader
```

> 如果内存不足，使用：`COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader`

---

## 六、配置环境变量

### 6.1 创建 .env 文件

```bash
cd /www/wwwroot/shared-verify
cp .env.example .env
```

### 6.2 编辑 .env 文件

```bash
vi .env
```

填写实际配置：

```ini
# 数据库配置
DATABASE_TYPE=mysql
DATABASE_HOSTNAME=127.0.0.1
DATABASE_PORT=3306
DATABASE_DATABASE=shared_verify
DATABASE_USERNAME=shared_verify
DATABASE_PASSWORD=你的数据库密码
DATABASE_PREFIX=sv_
DATABASE_CHARSET=utf8mb4

# Redis配置
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=你的Redis密码
REDIS_SELECT=0
REDIS_PREFIX=sv_

# JWT配置（生成随机字符串，至少32位）
JWT_SECRET=使用命令生成: openssl rand -hex 32
JWT_EXPIRE=604800
JWT_ADMIN_EXPIRE=7200

# 管理员JWT密钥（可选，不配置则使用JWT_SECRET）
ADMIN_JWT_SECRET=

# AES加密密钥（32字节随机字符串）
AES_KEY=使用命令生成: openssl rand -hex 32
AES_SECRET_KEY=同上

# 签名密钥
SIGN_KEY=使用命令生成: openssl rand -hex 32

# 微信支付配置
WECHAT_APP_ID=你的微信AppID
WECHAT_MCH_ID=你的商户号
WECHAT_API_KEY=你的APIv3密钥
WECHAT_APIV3_KEY=同上WECHAT_API_KEY
WECHAT_CERT_PATH=/www/wwwroot/shared-verify/cert/wechat_cert.pem
WECHAT_KEY_PATH=/www/wwwroot/shared-verify/cert/wechat_key.pem
WECHAT_NOTIFY_URL=https://api.yourdomain.com/api/pay/wechat/callback

# 应用配置
APP_DEBUG=false
APP_TRACE=false
```

### 6.3 生成密钥

```bash
# 生成 JWT_SECRET
openssl rand -hex 32

# 生成 AES_KEY
openssl rand -hex 32
```

### 6.4 保护 .env 文件

```bash
chmod 600 .env
chown www:www .env
```

---

## 七、Nginx 配置

### 7.1 伪静态规则

**宝塔面板 → 网站 → 设置 → 伪静态**

粘贴以下配置：

```nginx
# ThinkPHP 6.1 伪静态规则
location / {
    if (!-e $request_filename) {
        rewrite ^(.*)$ /index.php?s=/$1 last;
        break;
    }
}

# 禁止访问敏感目录
location ~ ^/(\.env|\.git|runtime|config|database|app) {
    deny all;
}

# 禁止访问 .htaccess 文件
location ~ /\.ht {
    deny all;
}
```

### 7.2 完整 Nginx 配置

**宝塔面板 → 网站 → 设置 → 配置文件**

确保配置包含以下内容（宝塔通常会自动生成，需确认）：

```nginx
server {
    listen 80;
    server_name api.yourdomain.com;
    root /www/wwwroot/shared-verify/public;
    index index.php index.html;

    # 日志
    access_log /www/wwwlogs/shared-verify.log;
    error_log /www/wwwlogs/shared-verify.error.log;

    # 上传大小限制
    client_max_body_size 20m;

    # ThinkPHP 伪静态
    location / {
        if (!-e $request_filename) {
            rewrite ^(.*)$ /index.php?s=/$1 last;
            break;
        }
    }

    # PHP-FPM
    location ~ \.php$ {
        fastcgi_pass unix:/tmp/php-cgi-82.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # 禁止访问敏感文件
    location ~ ^/(\.env|\.git|runtime|config|database|app) {
        deny all;
    }

    # 静态资源缓存
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        access_log off;
    }

    # 禁止访问 .htaccess
    location ~ /\.ht {
        deny all;
    }
}
```

---

## 八、SSL 证书配置

### 8.1 申请免费 SSL

**宝塔面板 → 网站 → 设置 → SSL → Let's Encrypt**

1. 勾选你的域名
2. 点击「申请」
3. 申请成功后开启「强制 HTTPS」

### 8.2 微信支付要求

微信支付 V3 API 要求回调地址必须使用 HTTPS。确保：

- SSL 证书有效
- `WECHAT_NOTIFY_URL` 使用 `https://` 开头
- 443 端口已开放

---

## 九、Redis 配置

### 9.1 设置 Redis 密码

**宝塔面板 → 软件 → Redis → 设置 → 修改配置**

```conf
# 设置密码
requirepass your_redis_password

# 最大内存
maxmemory 256mb
maxmemory-policy allkeys-lru
```

### 9.2 验证 Redis 连接

```bash
redis-cli -a your_redis_password
127.0.0.1:6379> ping
PONG
```

---

## 十、前端部署

### 10.1 管理后台前端

```bash
# 进入前端目录
cd /www/wwwroot/shared-verify/admin-frontend

# 安装依赖
npm install

# 修改 API 地址
# 编辑 .env.production，设置 VITE_API_BASE_URL=https://api.yourdomain.com

# 构建
npm run build

# 将 dist 目录内容复制到网站目录
cp -r dist/* /www/wwwroot/admin-frontend/
```

### 10.2 Nginx 配置管理后台

宝塔面板新建站点 `admin.yourdomain.com`，根目录指向 `/www/wwwroot/admin-frontend`。

伪静态规则：

```nginx
location / {
    try_files $uri $uri/ /index.html;
}
```

---

## 十一、定时任务（可选）

**宝塔面板 → 计划任务 → 添加任务**

| 任务类型 | Shell 脚本 |
|----------|-----------|
| 任务名称 | 清理过期订单 |
| 执行周期 | 每5分钟 |
| 脚本内容 | 见下方 |

```bash
#!/bin/bash
# 清理过期未支付订单
cd /www/wwwroot/shared-verify
php think order:clean-expired
```

> 注：需要先创建对应的 ThinkPHP 命令行脚本。

---

## 十二、性能优化

### 12.1 PHP 配置优化

**宝塔面板 → PHP 8.2 → 设置 → 配置文件**

```ini
; 上传大小
upload_max_filesize = 20M
post_max_size = 20M

; 内存限制
memory_limit = 256M

; OPcache
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
opcache.revalidate_freq = 60
opcache.validate_timestamps = 0  ; 生产环境关闭时间戳验证

; 进程管理（PHP-FPM）
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 2
pm.max_spare_servers = 8
```

### 12.2 MySQL 优化

```ini
[mysqld]
# innodb
innodb_buffer_pool_size = 512M
innodb_log_file_size = 128M

# 连接数
max_connections = 100

# 字符集
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci

# 慢查询
slow_query_log = 1
long_query_time = 2
```

### 12.3 ThinkPHP 缓存优化

```bash
# 路由缓存
php think route:cache

# 配置缓存
php think optimize:config

# 数据库字段缓存
php think optimize:schema
```

---

## 十三、安全加固

### 13.1 防火墙配置

**宝塔面板 → 安全**

| 端口 | 用途 | 是否开放 |
|------|------|----------|
| 80 | HTTP | ✅ 开放（重定向到 443） |
| 443 | HTTPS | ✅ 开放 |
| 22 | SSH | ⚠️ 建议修改默认端口 |
| 3306 | MySQL | ❌ 仅允许 127.0.0.1 |
| 6379 | Redis | ❌ 仅允许 127.0.0.1 |

### 13.2 文件权限

```bash
# .env 文件只有 owner 可读写
chmod 600 /www/wwwroot/shared-verify/.env

# 微信支付证书目录
chmod 700 /www/wwwroot/shared-verify/cert/

# runtime 目录
chmod 755 /www/wwwroot/shared-verify/runtime/
```

### 13.3 宝塔面板安全设置

- 修改宝塔面板默认端口
- 绑定宝塔面板访问域名
- 开启宝塔面板 BasicAuth 认证
- 安装「宝塔网站防火墙」插件

---

## 十四、部署验证

### 14.1 检查 PHP

```bash
php -v
# 应输出 PHP 8.1+ 版本

php -m | grep -E "redis|pdo_mysql|openssl|mbstring|curl|bcmath"
# 应输出所有必要扩展
```

### 14.2 检查数据库连接

```bash
mysql -u shared_verify -p -e "USE shared_verify; SHOW TABLES;"
# 应输出所有数据库表
```

### 14.3 检查 Redis 连接

```bash
redis-cli -a your_redis_password ping
# 应输出 PONG
```

### 14.4 测试 API 接口

```bash
# 测试软件列表接口
curl https://api.yourdomain.com/api/software/list

# 应返回 JSON 格式数据
```

### 14.5 检查错误日志

```bash
# Nginx 错误日志
tail -f /www/wwwlogs/shared-verify.error.log

# PHP 错误日志
tail -f /www/wwwroot/shared-verify/runtime/log/$(date +%Y%m)/$(date +%d).log
```

---

## 十五、常见问题

### Q1: 访问接口返回 500 错误

**排查步骤**：

1. 检查 `.env` 文件是否存在且配置正确
2. 检查 `runtime` 目录是否有写权限
3. 查看 PHP 错误日志
4. 确认 Composer 依赖已安装（`vendor/` 目录存在）

```bash
# 开启调试模式临时排查
# 编辑 .env，设置 APP_DEBUG=true
```

### Q2: 数据库连接失败

```
SQLSTATE[HY000] [2002] Connection refused
```

**解决方案**：
1. 确认 MySQL 服务已启动
2. 检查 `.env` 中的数据库密码
3. 确认数据库用户有访问权限
4. 检查 MySQL 是否允许本地连接

### Q3: Redis 连接失败

```
Redis connection refused
```

**解决方案**：
1. 确认 Redis 服务已启动
2. 检查 `.env` 中的 Redis 密码
3. 确认 Redis 允许本地连接

### Q4: 微信支付回调失败

**排查步骤**：
1. 确认 SSL 证书有效
2. 确认 `WECHAT_NOTIFY_URL` 使用 HTTPS
3. 确认 Nginx 配置正确，回调 URL 可访问
4. 检查微信支付商户平台中的回调地址配置

### Q5: Composer 安装失败

```
Your requirements could not be resolved
```

**解决方案**：
```bash
# 检查 PHP 版本
php -v

# 使用国内镜像
composer config -g repo.packagist composer https://mirrors.cloud.tencent.com/composer/

# 忽略平台要求安装（不推荐生产环境）
composer install --ignore-platform-reqs --no-dev
```

### Q6: 宝塔面板 PHP 禁用函数导致问题

如果 Composer 或 ThinkPHP 命令执行失败，检查 PHP 禁用函数：

**宝塔面板 → PHP → 设置 → 禁用函数**

确保以下函数未被禁用：
- `putenv`（Composer 需要）
- `proc_open`（Composer 需要）
- `proc_get_status`（Composer 需要）
- `shell_exec`（部分命令需要）

### Q7: 文件上传 413 错误

```
413 Request Entity Too Large
```

**解决方案**：

修改 Nginx 配置：
```nginx
client_max_body_size 20m;
```

修改 PHP 配置：
```ini
upload_max_filesize = 20M
post_max_size = 20M
```

---

## 十六、备份策略

### 16.1 宝塔自动备份

**宝塔面板 → 计划任务**

| 任务 | 频率 | 内容 |
|------|------|------|
| 数据库备份 | 每天 03:00 | 备份到 `/www/backup/database/` |
| 网站备份 | 每周日 03:00 | 备份到 `/www/backup/site/` |

### 16.2 手动备份命令

```bash
# 备份数据库
mysqldump -u shared_verify -p shared_verify | gzip > /www/backup/db_$(date +%Y%m%d).sql.gz

# 备份项目代码（排除 runtime 和 vendor）
tar -czf /www/backup/code_$(date +%Y%m%d).tar.gz --exclude='runtime' --exclude='vendor' --exclude='.git' /www/wwwroot/shared-verify/
```

---

## 附录：目录结构说明

```
/www/wwwroot/shared-verify/
├── app/                    # 应用代码
│   ├── common/             # 公共类（BaseController, ErrorCode, Helper, Result）
│   ├── controller/         # 控制器
│   │   ├── admin/          # 管理后台控制器
│   │   └── api/            # API 控制器
│   ├── enums/              # PHP 8.1 枚举类
│   ├── middleware/         # 中间件
│   ├── model/              # 数据模型
│   ├── service/            # 服务层
│   └── validate/           # 验证器
├── config/                 # 配置文件
├── database/               # 数据库初始化脚本
├── public/                 # Web 根目录（Nginx 指向此目录）
│   └── index.php           # 应用入口
├── route/                  # 路由定义
├── runtime/                # 运行时目录（日志、缓存，需写权限）
├── vendor/                 # Composer 依赖
├── .env                    # 环境变量配置（不提交 Git）
├── .env.example            # 环境变量示例
├── composer.json           # Composer 配置
└── code_review_report.md   # 代码审查报告
```

---

*最后更新: 2026-06-26*
