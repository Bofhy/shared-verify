# PHP 8.1 特性和最佳实践

**版本**: PHP 8.1.x
**发布时间**: 2021年11月
**项目要求**: >= 8.1（参考 composer.json）
**当前推荐**: PHP 8.2+（PHP 8.1 Active Support 已于 2024年11月结束）

---

## 一、PHP 8.1 核心新特性

### 1.1 枚举（Enumerations）

PHP 8.1 正式引入枚举特性，解决了传统开发中用类常量/数组管理固定值集合时的类型安全问题。

**纯枚举**：
```php
enum Status {
    case Active;
    case Inactive;
    case Banned;
}

$status = Status::Active;
echo $status->name; // Active
```

**带值枚举**（推荐用于本项目）：
```php
enum DurationType: int {
    case OneDay = 1;
    case SevenDays = 7;
    case ThirtyDays = 30;
    case NinetyDays = 90;
    case OneYear = 365;
    case Permanent = 0;
}

// 使用 from/tryFrom 方法
$duration = DurationType::from(30); // 返回 DurationType::ThirtyDays
$duration = DurationType::tryFrom(100); // 返回 null（不存在）

// 自定义方法
enum DurationType: int {
    case OneDay = 1;
    case SevenDays = 7;
    case ThirtyDays = 30;
    
    public function getLabel(): string {
        return match($this) {
            self::OneDay => '1天',
            self::SevenDays => '7天',
            self::ThirtyDays => '30天',
        };
    }
}
```

**本项目应用建议**：
- 将 `Helper::DURATION_TYPES` 改为枚举类
- 将软件状态、订单状态、支付状态等改为枚举

---

### 1.2 只读属性（Readonly Properties）

只读属性只能在构造函数中赋值一次，之后不可修改，适合值对象和 DTO。

```php
class UserData {
    public readonly int $id;
    public readonly string $phone;
    public readonly string $name;
    
    public function __construct(int $id, string $phone, string $name) {
        $this->id = $id;
        $this->phone = $phone;
        $this->name = $name;
    }
}

// PHP 8.2+ 还支持 readonly class
readonly class OrderDTO {
    public int $id;
    public string $orderNo;
    public float $amount;
}
```

**本项目应用建议**：
- DTO 类（如请求参数对象）可使用 readonly 属性
- 防止意外修改实体数据

---

### 1.3 Fiber（纤程）

Fiber 提供了 PHP 的异步编程能力，适合 I/O 密集型操作。

```php
$fiber = new Fiber(function (): void {
    $value = Fiber::suspend('暂停');
    echo "恢复后收到: $value\n";
});

$value = $fiber->start(); // '暂停'
$fiber->resume('继续');  // '恢复后收到: 继续'
```

**本项目应用建议**：
- 微信支付 API 调用可考虑使用 Fiber 实现异步
- 目前项目暂不需要，可保持传统同步方式

---

### 1.4 交集类型（Intersection Types）

要求值同时满足多个类型约束。

```php
function process(Iterator&Countable $collection): void {
    foreach ($collection as $item) {
        // ...
    }
    echo count($collection);
}
```

---

### 1.5 never 返回类型

表示函数不会返回（总是抛异常或 exit）。

```php
function redirect(string $url): never {
    header('Location: ' . $url);
    exit();
}

function throwError(string $msg): never {
    throw new Exception($msg);
}
```

---

### 1.6 一等可调用语法（First-class Callable Syntax）

```php
// PHP 8.1+
$callable = $this->process(...);
$callable = strlen(...);

// 旧方式
$callable = [$this, 'process'];
$callable = Closure::fromCallable('strlen');
```

---

### 1.7 构造器属性提升（Constructor Property Promotion）PHP 8.0+

```php
class User {
    public function __construct(
        public readonly int $id,
        public readonly string $phone,
        public string $name = '',
    ) {}
}
```

---

## 二、性能优化建议

### 2.1 OPcache 配置

```ini
; php.ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
opcache.fast_shutdown=1
```

**性能提升**: 30-50%

---

### 2.2 JIT 编译器

```ini
; php.ini
opcache.jit_buffer_size=100M
opcache.jit=1255
```

**适合场景**: CPU 密集型任务（图像处理、加密计算等）
**不适合场景**: I/O 密集型 Web 应用

---

### 2.3 类型声明优化

使用具体类型而非 `mixed`，有利于 JIT 优化：

```php
// 推荐
function calculate(int $amount, float $rate): float {
    return $amount * $rate;
}

// 不推荐
function calculate($amount, $rate): mixed {
    return $amount * $rate;
}
```

---

## 三、最佳实践

### 3.1 严格类型声明

所有 PHP 文件添加 `declare(strict_types=1);`：

```php
<?php
declare(strict_types=1);

namespace app\controller\api;

// ...
```

---

### 3.2 命名约定

遵循 PSR-12 标准：

```php
// 类名：大驼峰
class OrderController {}

// 方法名：小驼峰
public function createOrder() {}

// 常量：大蛇形
const MAX_RETRY_COUNT = 3;

// 属性：小驼峰或小蛇形（本项目建议统一）
private $orderId;
private $order_id; // 选择一种保持一致
```

---

### 3.3 错误处理

```php
// 使用异常而非返回错误码
try {
    $order = $this->orderService->create($data);
} catch (BusinessException $e) {
    // 业务错误
    return Result::error($e->getCode(), $e->getMessage());
} catch (Exception $e) {
    // 系统错误，隐藏详细信息
    Log::error('订单创建失败: ' . $e->getMessage());
    return Result::error(ErrorCode::SERVER_ERROR, '系统错误');
}
```

---

### 3.4 null 安全操作

```php
// 使用 null 合并运算符
$name = $user->name ?? '未知';

// 使用 null 安全调用（PHP 8.0+）
$orderNo = $order?->order_no;

// 避免直接访问可能为 null 的属性
if ($user !== null) {
    echo $user->phone;
}
```

---

### 3.5 数组操作最佳实践

```php
// PHP 8.1 新增 array_is_list()
if (array_is_list($data)) {
    // 是列表数组 [0, 1, 2, ...]
}

// 使用 match 替代 switch
$status = match($code) {
    200 => 'success',
    400 => 'bad_request',
    500 => 'server_error',
    default => 'unknown',
};

// 字符串检查使用新函数
if (str_contains($text, 'keyword')) {}
if (str_starts_with($text, 'prefix')) {}
if (str_ends_with($text, 'suffix')) {}
```

---

## 四、本项目待改进项

| 问题 | 当前实现 | 推荐改进 |
|------|----------|----------|
| 时长类型 | `Helper::DURATION_TYPES` 数组 | 改为 `DurationType` 枚举 |
| 状态字段 | `status` / `is_enabled` 混用 | 统一使用枚举类 |
| strict_types | API 控制器缺失 | 全部添加 `declare(strict_types=1);` |
| 错误码 | 数字常量 | 改为 `DOMAIN_OPERATION_REASON` 格式 |

---

## 五、参考资料

- [PHP 8.1 官方发布说明](https://www.php.net/releases/8.1/zh.php)
- [PHP 8.1 RFC 文档](https://wiki.php.net/rfc#php_81)
- [PSR-12 编码规范](https://www.php-fig.org/psr/psr-12/)

---

*文档创建: 2026-06-26*
*基于 PHP 8.1 特性整理*