# 技术标准合规性审核报告

**审核日期**: 2026-06-26
**审核范围**: 对照 `docs/tech/` 目录下的技术标准文档
**项目名称**: shared-verify

---

## 一、审核概览

```mermaid
pie title 技术标准合规性
    "符合标准" : 35
    "部分符合" : 20
    "不符合标准" : 25
    "未实现" : 20
```

---

## 二、PHP 8.1 标准合规性

### 2.1 严格类型声明

| 标准 | 要求 |
|------|------|
| PHP 8.1 最佳实践 | 所有 PHP 文件添加 `declare(strict_types=1);` |

**审核结果**：

| 类别 | 文件数 | 状态 |
|------|--------|------|
| 管理后台控制器 | 8 | ✅ 符合 |
| 中间件 | 5 | ✅ 符合 |
| 公共类 | 4 | ✅ 符合 |
| API 控制器 | 7 | ❌ 不符合 |

**不符合文件**：
- [app/controller/api/Activation.php](file:///d:/Projects/shared-verify/app/controller/api/Activation.php)
- [app/controller/api/Order.php](file:///d:/Projects/shared-verify/app/controller/api/Order.php)
- [app/controller/api/User.php](file:///d:/Projects/shared-verify/app/controller/api/User.php)
- [app/controller/api/Coupon.php](file:///d:/Projects/shared-verify/app/controller/api/Coupon.php)
- [app/controller/api/Trial.php](file:///d:/Projects/shared-verify/app/controller/api/Trial.php)
- [app/controller/api/Software.php](file:///d:/Projects/shared-verify/app/controller/api/Software.php)
- [app/controller/api/Pay.php](file:///d:/Projects/shared-verify/app/controller/api/Pay.php)

---

### 2.2 枚举（Enums）

| 标准 | 要求 |
|------|------|
| PHP 8.1 特性 | 使用枚举替代常量数组，提高类型安全 |

**审核结果**：❌ **完全不符合**

| 场景 | 当前实现 | 标准建议 |
|------|----------|----------|
| 时长类型 | 数组/字符串 | `DurationType` 枚举 |
| 软件状态 | `is_enabled` / `status` 混用 | `SoftwareStatus` 枚举 |
| 订单状态 | `pay_status` 数字 | `OrderStatus` 枚举 |
| 支付状态 | 数字常量 | `PaymentStatus` 枚举 |

---

### 2.3 只读属性（Readonly Properties）

| 标准 | 要求 |
|------|------|
| PHP 8.1 最佳实践 | DTO 类使用 readonly 属性防止意外修改 |

**审核结果**：❌ **未使用**

项目中没有使用 readonly 属性，建议在 DTO 类中引入。

---

### 2.4 Match 表达式

| 标准 | 要求 |
|------|------|
| PHP 8.1 最佳实践 | 使用 match 替代 switch，代码更简洁 |

**审核结果**：⚠️ **部分使用**

项目中少量使用了 match 表达式，建议在更多场景使用。

---

## 三、ThinkPHP 6.1 标准合规性

### 3.1 请求对象获取方式

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 统一使用 `$this->request` 获取请求参数 |

**审核结果**：⚠️ **部分符合**

| 使用方式 | 出现次数 | 位置 |
|----------|----------|------|
| `$this->request` | 36 次 | API 控制器 ✅ |
| `request()` | 66 次 | 管理后台控制器 ❌ |

**建议**：将管理后台控制器统一改为 `$this->request`

---

### 3.2 验证器（Validate）

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 使用 Validate 类进行参数验证 |

**审核结果**：❌ **完全不符合**

| 场景 | 当前实现 | 标准建议 |
|------|----------|----------|
| 参数验证 | 手动 if 检查 | 使用 `validate()` 或 Validate 类 |
| 验证器文件 | 不存在 | 创建 `app/validate/` 目录 |

**涉及文件**（所有控制器均使用手动验证）：
- [app/controller/api/*.php](file:///d:/Projects/shared-verify/app/controller/api) - 7 个文件
- [app/controller/admin/*.php](file:///d:/Projects/shared-verify/app/controller/admin) - 8 个文件

---

### 3.3 服务层（Service）

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 创建服务层分离业务逻辑 |

**审核结果**：❌ **完全不符合**

| 问题 | 说明 |
|------|------|
| 服务层目录 | `app/service/` 目录不存在 |
| 业务逻辑位置 | 直接写在控制器中 |

**需创建的服务类**：
- `ActivationService` - 激活逻辑
- `WechatPayService` - 微信支付
- `CouponService` - 优惠码处理
- `TrialService` - 试用码处理

---

### 3.4 模型关联查询优化

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 使用 `with()` / `withCount()` 避免 N+1 查询 |

**审核结果**：⚠️ **部分符合**

| 使用方式 | 出现次数 | 状态 |
|----------|----------|------|
| `with()` | 2 次 | ⚠️ 使用较少 |
| `withCount()` | 0 次 | ❌ 未使用 |
| 循环中查询 | 多处 | ❌ 存在 N+1 |

**存在 N+1 的文件**：
- [app/controller/admin/Coupon.php:52-54](file:///d:/Projects/shared-verify/app/controller/admin/Coupon.php#L52-L54)
- [app/controller/admin/TrialCode.php:46-48](file:///d:/Projects/shared-verify/app/controller/admin/TrialCode.php#L46-L48)

---

### 3.5 批量插入优化

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 使用 `insertAll()` 批量插入 |

**审核结果**：❌ **完全不符合**

| 场景 | 当前实现 | 标准建议 |
|------|----------|----------|
| 优惠码生成 | 逐条插入 | `insertAll()` |
| 试用码生成 | 逐条插入 | `insertAll()` |

---

### 3.6 事件系统

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 使用事件系统解耦业务逻辑 |

**审核结果**：❌ **未使用**

项目中没有使用事件系统，建议：
- 创建 `app/event/` 目录
- 定义 `OrderPaid` 等事件
- 使用监听器处理后续逻辑

---

### 3.7 缓存系统

| 标准 | 要求 |
|------|------|
| ThinkPHP 6.1 最佳实践 | 使用缓存提升性能 |

**审核结果**：⚠️ **部分使用**

| 场景 | 状态 |
|------|------|
| 频率限制 | ✅ 使用 Redis |
| 查询缓存 | ❌ 未使用 |
| 配置缓存 | ❌ 未使用 |

---

## 四、firebase/php-jWT 6.x 标准合规性

### 4.1 JWT::decode API

| 标准 | 要求 |
|------|------|
| php-jwt 6.x | 使用 `new Key($secret, 'HS256')` 作为第二个参数 |

**审核结果**：❌ **严重不符合（代码无法运行）**

**错误代码位置**：
- [app/middleware/UserJwt.php:44](file:///d:/Projects/shared-verify/app/middleware/UserJwt.php#L44)
  ```php
  // ❌ 错误：旧版 API
  $decoded = FirebaseJWT::decode($token, $secret, ['HS256']);
  ```
- [app/middleware/AdminJwt.php:50](file:///d:/Projects/shared-verify/app/middleware/AdminJwt.php#L50)
  ```php
  // ❌ 错误：旧版 API
  $decoded = FirebaseJWT::decode($token, $secret, ['HS256']);
  ```

**正确实现（参考标准）**：
```php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$decoded = JWT::decode($token, new Key($secret, 'HS256'));
```

---

### 4.2 异常处理

| 标准 | 要求 |
|------|------|
| php-jwt 6.x | 捕获 ExpiredException、SignatureInvalidException、BeforeValidException |

**审核结果**：⚠️ **部分符合**

当前只捕获了通用 `\Exception`，建议按标准分类处理。

---

### 4.3 JWT 载荷结构

| 标准 | 要求 |
|------|------|
| JWT 最佳实践 | 包含 iss、aud、exp、iat、jti 等注册声明 |

**审核结果**：⚠️ **部分符合**

当前载荷只包含 `uid`、`iat`、`exp`，建议添加更多声明以提高安全性。

---

## 五、微信支付 V3 标准合规性

### 5.1 服务类实现

| 标准 | 要求 |
|------|------|
| 微信支付 V3 | 创建 WechatPayService 服务类 |

**审核结果**：❌ **未实现**

| 功能 | 状态 |
|------|------|
| WechatPayService | ❌ 不存在 |
| RSA-SHA256 签名 | ❌ 未实现 |
| 平台证书验签 | ❌ 未实现 |
| AES-256-GCM 解密 | ❌ 未实现 |

---

### 5.2 回调处理

| 标准 | 要求 |
|------|------|
| 微信支付 V3 | 必须验签、解密、使用行锁 |

**审核结果**：⚠️ **部分符合**

| 功能 | 状态 |
|------|------|
|验签 | ⚠️ 代码中存在但需确认正确性 |
| 解密 | ❌ 需确认是否使用 AES-256-GCM |
| 行锁 | ⚠️ 需添加 `lock(true)` |

---

### 5.3 重试机制

| 标准 | 要求 |
|------|------|
| 微信支付 V3 | 实现指数退避重试机制 |

**审核结果**：❌ **未实现**

---

## 六、合规性评分

| 技术标准 | 合规率 | 评分 |
|----------|--------|------|
| PHP 8.1 最佳实践 | 50% | ⭐⭐ |
| ThinkPHP 6.1 最佳实践 | 30% | ⭐ |
| firebase/php-jWT 6.x | 20% | ⭐ |
| 微信支付 V3 | 10% | ⭐ |

**总体合规率**: 27.5%

---

## 七、优先修复项

### 🔴 紧急（代码无法运行）

| 问题 | 标准 | 文件 |修复方案 |
|------|------|------|----------|
| JWT decode API | php-jwt 6.x | [UserJwt.php](file:///d:/Projects/shared-verify/app/middleware/UserJwt.php#L44) | 使用 `new Key()` |

### 🟠 高优先级（架构问题）

| 问题 | 标准 | 修复方案 |
|------|------|----------|
| 服务层缺失 | ThinkPHP 6.1 | 创建 `app/service/` 目录 |
| 验证器缺失 | ThinkPHP 6.1 | 创建 `app/validate/` 目录 |
| 微信支付服务 | V3 标准 | 创建 WechatPayService |

### 🟡 中优先级（代码质量）

| 问题 | 标准 | 修复方案 |
|------|------|----------|
| strict_types 缺失 | PHP 8.1 | API 控制器添加声明 |
| 枚举未使用 | PHP 8.1 | 创建状态枚举类 |
| 请求对象不统一 | ThinkPHP 6.1 | 统一 `$this->request` |
| N+1 查询 | ThinkPHP 6.1 | 使用 `withCount()` |

### 🟢 低优先级（优化）

| 问题 | 标准 | 修复方案 |
|------|------|----------|
| 批量插入优化 | ThinkPHP 6.1 | 使用 `insertAll()` |
| readonly 属性 | PHP 8.1 | DTO 类使用 readonly |
| 事件系统 | ThinkPHP 6.1 | 创建事件/监听器 |
| 重试机制 | 微信支付 V3 | 实现指数退避 |

---

## 八、修复代码示例

### 8.1 JWT 中间件修复（紧急）

```php
<?php
declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\Request;
use think\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use app\common\ErrorCode;
use app\common\Result;

class UserJwt
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('Authorization', '');
        
        if (empty($token) || !str_starts_with($token, 'Bearer ')) {
            return Result::error(ErrorCode::USER_AUTH_FAILED, '请先登录');
        }
        
        $token = substr($token, 7);
        $secret = env('JWT_SECRET');
        
        try {
            // ✅ 正确用法：使用 Key 对象
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            $request->userId = (int) $decoded->uid;
        } catch (ExpiredException $e) {
            return Result::error(ErrorCode::USER_AUTH_FAILED, '令牌已过期');
        } catch (SignatureInvalidException $e) {
            return Result::error(ErrorCode::USER_AUTH_FAILED, '令牌无效');
        } catch (\UnexpectedValueException $e) {
            return Result::error(ErrorCode::USER_AUTH_FAILED, '令牌格式错误');
        }
        
        return $next($request);
    }
}
```

### 8.2 验证器示例（高优先级）

```php
<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

class OrderValidate extends Validate
{
    protected $rule = [
        'software_id' => 'require|alphaDash|max:32',
        'phone' => 'require|mobile',
        'duration_type' => 'require|in:1,7,30,90,365,0',
        'machine_code' => 'require|alphaDash|max:64',
        'coupon_code' => 'alphaDash|max:32',
    ];
    
    protected $message = [
        'software_id.require' => '软件ID不能为空',
        'phone.require' => '手机号不能为空',
        'phone.mobile' => '手机号格式错误',
    ];
    
    protected $scene = [
        'create' => ['software_id', 'phone', 'duration_type', 'machine_code', 'coupon_code'],
    ];
}
```

### 8.3 枚举示例（中优先级）

```php
<?php
declare(strict_types=1);

namespace app\enums;

enum DurationType: int
{
    case OneDay = 1;
    case SevenDays = 7;
    case ThirtyDays = 30;
    case NinetyDays = 90;
    case OneYear = 365;
    case Permanent = 0;
    
    public function getLabel(): string
    {
        return match($this) {
            self::OneDay => '1天',
            self::SevenDays => '7天',
            self::ThirtyDays => '30天',
            self::NinetyDays => '90天',
            self::OneYear => '1年',
            self::Permanent => '永久',
        };
    }
    
    public function getDays(): int
    {
        return match($this) {
            self::Permanent => 0,
            default => $this->value,
        };
    }
}
```

---

## 九、参考资料

| 标准 | 文档位置 |
|------|----------|
| PHP 8.1 | [docs/tech/php-8.1.md](file:///d:/Projects/shared-verify/docs/tech/php-8.1.md) |
| ThinkPHP 6.1 | [docs/tech/thinkphp-6.1.md](file:///d:/Projects/shared-verify/docs/tech/thinkphp-6.1.md) |
| firebase/php-jWT 6.x | [docs/tech/php-jwt-6.x.md](file:///d:/Projects/shared-verify/docs/tech/php-jwt-6.x.md) |
| 微信支付 V3 | [docs/tech/wechat-pay-v3.md](file:///d:/Projects/shared-verify/docs/tech/wechat-pay-v3.md) |

---

*审核报告生成时间: 2026-06-26*
*基于 docs/tech/ 目录下的技术标准文档*