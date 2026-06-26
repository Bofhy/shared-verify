# 技术文档目录

本目录存放项目相关的技术文档，包括：

- PHP 8.1+ 特性和最佳实践
- ThinkPHP 6.1 API 变化和使用指南
- firebase/php-jwt v6.x 使用说明
- 微信支付 V3 API 文档要点
- MySQL 8.0 优化建议

## 文档列表

| 文档 | 说明 | 创建时间 |
|------|------|----------|
| [php-8.1.md](file:///d:/Projects/shared-verify/docs/tech/php-8.1.md) | PHP 8.1 核心特性、枚举、readonly属性、性能优化 | 2026-06-26 |
| [thinkphp-6.1.md](file:///d:/Projects/shared-verify/docs/tech/thinkphp-6.1.md) | ThinkPHP 6.1 使用指南、控制器、模型、中间件、验证器 | 2026-06-26 |
| [php-jwt-6.x.md](file:///d:/Projects/shared-verify/docs/tech/php-jwt-6.x.md) | firebase/php-jwt v6.x API变化、Key对象用法、修复方案 | 2026-06-26 |
| [wechat-pay-v3.md](file:///d:/Projects/shared-verify/docs/tech/wechat-pay-v3.md) | 微信支付V3 API、Native支付、签名验签、回调处理 | 2026-06-26 |
| [tech_standards_audit.md](file:///d:/Projects/shared-verify/docs/tech/tech_standards_audit.md) | **技术标准合规性审核报告**（对照标准审核项目代码） | 2026-06-26 |

## 待创建文档

- MySQL 8.0 优化建议（可选）

---

## 重要提醒

### 🔴 PHP-JWT API 变化（必须修复）

本项目 `AdminJwt.php` 和 `UserJwt.php` 使用了旧版 JWT API，会导致运行时错误。

**错误用法**：
```php
$decoded = JWT::decode($token, $secret, ['HS256']);
```

**正确用法**：
```php
use Firebase\JWT\Key;
$decoded = JWT::decode($token, new Key($secret, 'HS256'));
```

详见 [php-jwt-6.x.md](file:///d:/Projects/shared-verify/docs/tech/php-jwt-6.x.md)。

---

## 参考链接

- [PHP 官方文档](https://www.php.net/docs.php)
- [ThinkPHP 6.1 文档](https://doc.thinkphp.cn/v6_1/)
- [firebase/php-jwt GitHub](https://github.com/firebase/php-jwt)
- [微信支付 V3 文档](https://pay.weixin.qq.com/wiki/doc/apiv3/)

---

*本目录由 AI 辅助创建，文档将与代码同步更新*
*创建时间: 2026-06-26*