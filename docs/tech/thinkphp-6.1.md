# ThinkPHP 6.1 使用指南

**版本**: ThinkPHP 6.1.x
**发布时间**: 2021年
**项目使用版本**: 6.1.x（参考 composer.json）
**官方文档**: [doc.thinkphp.cn](https://doc.thinkphp.cn/v6_1/)

---

## 一、框架架构

### 1.1 应用生命周期

```mermaid
flowchart TD
    A[入口文件 public/index.php] --> B[创建 App 实例]
    B --> C[初始化应用]
    C --> D[加载配置和环境]
    D --> E[触发 AppInit 事件]
    E --> F[加载中间件]
    F --> G[触发 HttpRun 事件]
    G --> H[路由解析]
    H --> I[中间件管道处理]
    I --> J[控制器执行]
    J --> K[触发 HttpEnd 事件]
    K --> L[响应输出]
    L --> M[结束应用]
```

### 1.2 目录结构

```
app/
├── controller/       # 控制器
│   ├── api/          # API 接口控制器
│   └── admin/        # 管理后台控制器
├── model/            # 数据模型
├── middleware/       # 中间件
├── service/          # 服务层（需创建）
├── common/           # 公共类
├── event/            # 事件类
├── listener/         # 事件监听器
└── validate/         # 验证器
config/               # 配置文件
route/                # 路由定义
runtime/              # 运行时缓存/日志
public/               # 公开目录（入口文件）
```

---

## 二、核心组件使用

### 2.1 控制器

**基础控制器**：
```php
<?php
declare(strict_types=1);

namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;

class Order extends BaseController
{
    public function create()
    {
        // 获取请求参数（推荐方式）
        $softwareId = $this->request->post('software_id');
        $phone = $this->request->post('phone');
        
        // 参数验证
        if (empty($softwareId) || empty($phone)) {
            return Result::error(ErrorCode::PARAM_MISSING, '缺少必要参数');
        }
        
        // 业务逻辑
        try {
            $order = $this->orderService->create($softwareId, $phone);
            return Result::success($order);
        } catch (\Exception $e) {
            Log::error('订单创建失败: ' . $e->getMessage());
            return Result::error(ErrorCode::SERVER_ERROR, '系统错误');
        }
    }
}
```

**获取请求对象**：
```php
// 方式一：通过 $this->request（推荐）
$phone = $this->request->post('phone');
$id = $this->request->get('id');

// 方式二：通过 request() 助手函数
$phone = request()->post('phone');

// 方式三：通过 input() 助手函数
$phone = input('post.phone');
```

**本项目建议**：统一使用 `$this->request`

---

### 2.2 模型（ThinkORM）

**模型定义**：
```php
<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class User extends Model
{
    // 表名（自动推断为 users）
    protected $name = 'users';
    
    // 主键
    protected $pk = 'id';
    
    // 自动时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';
    
    // 类型转换
    protected $type = [
        'id' => 'integer',
        'phone' => 'string',
        'is_locked' => 'boolean',
    ];
    
    // 软删除
    use \think\model\concern\SoftDelete;
    protected $deleteTime = 'deleted_at';
    protected $defaultSoftDelete = 0;
    
    // 关联关系
    public function machines()
    {
        return $this->hasMany(Machine::class, 'user_id', 'id');
    }
    
    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }
    
    // 查询作用域
    public function scopeActive($query)
    {
        $query->where('is_locked', 0);
    }
}
```

**常用查询**：
```php
// 查询单条
$user = User::where('phone', '13800138000')->find();
$user = User::find(1);

// 查询多条
$users = User::where('is_locked', 0)->select();
$users = User::scopeActive()->select();

// 分页
$users = User::where('is_locked', 0)->paginate(20);

// 关联查询（避免 N+1）
$users = User::with('machines')->select();

// 统计关联数量
$users = User::withCount('orders')->select();
foreach ($users as $user) {
    echo $user->orders_count;
}

// 聚合查询
$count = User::count();
$sum = Order::where('pay_status', 1)->sum('amount');
```

---

### 2.3 中间件

**中间件定义**：
```php
<?php
declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\Request;
use think\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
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
            // PHP-JWT v6.x 正确用法
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            $request->userId = (int) $decoded->uid;
        } catch (\Firebase\JWT\ExpiredException $e) {
            return Result::error(ErrorCode::USER_AUTH_FAILED, '令牌已过期');
        } catch (\Exception $e) {
            return Result::error(ErrorCode::USER_AUTH_FAILED, '令牌无效');
        }
        
        return $next($request);
    }
}
```

**全局中间件配置**（`app/middleware.php`）：
```php
return [
    \app\middleware\Cors::class,
    \app\middleware\RateLimit::class,
];
```

**路由中间件**：
```php
Route::group('api/user', function () {
    Route::get('info', 'api.User/info');
    Route::delete('machines/:id', 'api.User/unbindMachine');
})->middleware(\app\middleware\UserJwt::class);
```

---

### 2.4 验证器

**创建验证器**：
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
        'pricing_id' => 'require|integer|gt:0',
        'coupon_code' => 'alphaDash|max:32',
    ];
    
    protected $message = [
        'software_id.require' => '软件ID不能为空',
        'software_id.alphaDash' => '软件ID格式错误',
        'phone.require' => '手机号不能为空',
        'phone.mobile' => '手机号格式错误',
        'pricing_id.require' => '定价方案不能为空',
    ];
    
    protected $scene = [
        'create' => ['software_id', 'phone', 'pricing_id', 'coupon_code'],
    ];
}
```

**使用验证器**：
```php
// 在控制器中
$validate = new \app\validate\OrderValidate();
if (!$validate->scene('create')->check($this->request->post())) {
    return Result::error(ErrorCode::PARAM_ERROR, $validate->getError());
}

// 或使用 validate() 助手
$result = $this->validate($this->request->post(), \app\validate\OrderValidate::class . '.create');
if (true !== $result) {
    return Result::error(ErrorCode::PARAM_ERROR, $result);
}
```

---

### 2.5 事件系统

**定义事件**：
```php
<?php
declare(strict_types=1);

namespace app\event;

class OrderPaid
{
    public $order;
    
    public function __construct($order)
    {
        $this->order = $order;
    }
}
```

**定义监听器**：
```php
<?php
declare(strict_types=1);

namespace app\listener;

use app\event\OrderPaid;
use app\service\ActivationService;

class OrderPaidListener
{
    public function handle(OrderPaid $event)
    {
        // 订单支付成功后激活软件
        ActivationService::activateForOrder($event->order);
    }
}
```

**触发事件**：
```php
// 方式一
event('OrderPaid', $order);

// 方式二
Event::trigger(new OrderPaid($order));
```

---

### 2.6 缓存系统

**配置**（`config/cache.php`）：
```php
return [
    'default' => env('cache.driver', 'file'),
    
    'stores' => [
        'file' => [
            'type' => 'file',
            'path' => runtime_path('cache'),
        ],
        'redis' => [
            'type' => 'redis',
            'host' => env('redis.host', '127.0.0.1'),
            'port' => env('redis.port', 6379),
            'password' => env('redis.password', ''),
            'select' => env('redis.select', 0),
            'timeout' => 0,
            'persistent' => false,
        ],
    ],
];
```

**使用缓存**：
```php
// 获取
$value = Cache::get('key');

// 设置（默认永久）
Cache::set('key', 'value');

// 设置过期时间
Cache::set('key', 'value', 3600);

// 记忆（不存在则创建）
$value = Cache::remember('key', 3600, function() {
    return Db::table('users')->select();
});

// 删除
Cache::delete('key');

// 清空
Cache::clear();

// Redis 频率限制示例
$key = 'rate_limit:' . $ip;
$count = Cache::inc($key);
if ($count === 1) {
    Cache::expire($key, 60); // 60秒过期
}
if ($count > 100) {
    return Result::error(ErrorCode::RATE_LIMIT_EXCEEDED, '请求过于频繁');
}
```

---

### 2.7 日志系统

**配置**（`config/log.php`）：
```php
return [
    'default' => env('log.driver', 'file'),
    
    'channels' => [
        'file' => [
            'type' => 'file',
            'path' => runtime_path('log'),
            'level' => ['error', 'warning', 'info'],
            'file_size' => 10 * 1024 * 1024, // 10MB
        ],
    ],
];
```

**使用日志**：
```php
// 记录日志
Log::info('用户登录', ['user_id' => $userId]);
Log::error('支付失败', ['order_no' => $orderNo, 'error' => $e->getMessage()]);
Log::warning('优惠券使用异常', ['code' => $code]);

// 临时关闭日志
Log::close();
```

---

## 三、数据库操作

### 3.1 事务处理

```php
Db::startTrans();
try {
    $order = Order::create($data);
    $activation = Activation::create([
        'order_id' => $order->id,
        'user_id' => $userId,
    ]);
    
    Db::commit();
    return $order;
} catch (\Exception $e) {
    Db::rollback();
    throw $e;
}
```

---

### 3.2 批量操作

```php
// 批量插入（高效）
$data = [];
for ($i = 0; $i < 100; $i++) {
    $data[] = ['code' => generateCode(), 'status' => 0];
}
CouponCode::insertAll($data);

// 批量更新
Order::where('pay_status', 0)
    ->where('created_at', '<', strtotime('-1 day'))
    ->update(['status' => 'expired']);
```

---

### 3.3 查询优化

```php
// 使用索引
User::where('phone', $phone)->find(); // phone 有索引

// 避免 N+1
$orders = Order::with(['user', 'software'])->select();

// 使用 withCount
$softwares = Software::withCount(['activations', 'orders'])->select();

// 分块处理大数据
User::chunk(1000, function($users) {
    foreach ($users as $user) {
        // 处理每个用户
    }
});
```

---

## 四、本项目待改进项

| 问题 | 当前实现 | 推荐改进 |
|------|----------|----------|
| 服务层缺失 | 控制器直接调用模型 | 创建 `app/service/` 目录 |
| 验证器缺失 | 手动 if 检查参数 | 使用 Validate 类 |
| N+1 查询 | 循环中查询关联 | 使用 `with()` 或 `withCount()` |
| 批量插入 | 逐条插入 | 使用 `insertAll()` |
| 请求对象不统一 | `request()` 和 `$this->request` 混用 | 统一 `$this->request` |

---

## 五、参考资料

- [ThinkPHP 6.1 官方文档](https://doc.thinkphp.cn/v6_1/)
- [ThinkORM 文档](https://doc.thinkphp.cn/v6_1/database.html)
- [ThinkPHP GitHub](https://github.com/top-think/framework)

---

*文档创建: 2026-06-26*