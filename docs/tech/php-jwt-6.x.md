# firebase/php-jwt v6.x API 变化

**版本**: firebase/php-jwt 6.x
**项目使用版本**: 6.8（参考 composer.json）
**GitHub**: [firebase/php-jwt](https://github.com/firebase/php-jwt)

---

## ⚠️ 重要：v6.x API 变化

**本项目存在问题**：`AdminJwt.php` 和 `UserJwt.php` 使用了旧版 API，会导致运行时错误。

### 旧版 API（v5.x，已废弃）
```php
// ❌ 错误用法（本项目当前代码）
$decoded = JWT::decode($token, $secret, ['HS256']);
```

### 新版 API（v6.x，正确）
```php
// ✅ 正确用法
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$decoded = JWT::decode($token, new Key($secret, 'HS256'));
```

---

## 一、安装与引入

```bash
composer require firebase/php-jwt
```

```php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
```

---

## 二、JWT::encode() 方法

### 方法签名
```php
public static function encode(
    array $payload,
    string|resource|OpenSSLAsymmetricKey|OpenSSLCertificate $key,
    string $alg = 'HS256',
    string $keyId = null,
    array $head = null
): string
```

### 参数说明

| 参数 | 类型 | 说明 |
|------|------|------|
| `$payload` | array | JWT 载荷数据 |
| `$key` | string/resource | 密钥（对称加密为字符串） |
| `$alg` | string | 算法：HS256/HS384/HS512/RS256 等 |
| `$keyId` | string | 密钥 ID（可选） |
| `$head` | array | 自定义头部（可选） |

### 推荐载荷结构
```php
$payload = [
    'iss' => 'https://example.com',      // 签发者
    'aud' => 'https://api.example.com',  // 接收者
    'sub' => 'user_123',                 // 主题（用户ID）
    'iat' => time(),                     // 签发时间
    'exp' => time() + 3600,              // 过期时间（重要！）
    'nbf' => time(),                     // 生效时间
    'jti' => uniqid(),                   // JWT ID（防重放）
    
    // 自定义数据
    'uid' => 12345,
    'role' => 'admin',
];
```

### 使用示例
```php
use Firebase\JWT\JWT;

$secret = env('JWT_SECRET');
$payload = [
    'uid' => $userId,
    'iat' => time(),
    'exp' => time() + 7200, // 2小时过期
];

$token = JWT::encode($payload, $secret, 'HS256');
```

---

## 三、JWT::decode() 方法（重点）

### 方法签名（v6.x）
```php
public static function decode(
    string $jwt,
    Key|KeySet|OpenSSLAsymmetricKey|OpenSSLCertificate|resource|string|array $keyOrKeyArray,
    stdClass &$headers = null
): stdClass
```

### ⚠️ 变化说明

1. **第二个参数**：必须是 `Key` 对象或密钥数组，**不能直接传字符串**
2. **第三个参数**：不再需要算法数组，算法在 `Key` 对象中指定

### 正确用法
```php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret = env('JWT_SECRET');

try {
    // ✅ 正确：使用 Key 对象
    $decoded = JWT::decode($token, new Key($secret, 'HS256'));
    
    // 获取载荷数据
    $userId = $decoded->uid;
    
} catch (ExpiredException $e) {
    // 令牌已过期
    throw new AuthException('令牌已过期');
} catch (SignatureInvalidException $e) {
    // 签名无效
    throw new AuthException('令牌无效');
} catch (\UnexpectedValueException $e) {
    // 其他错误
    throw new AuthException('令牌解析失败');
}
```

### 获取头部信息
```php
$headers = new \stdClass();
$decoded = JWT::decode($token, new Key($secret, 'HS256'), $headers);

// $headers 包含 JWT 头部信息
echo $headers->alg;  // HS256
echo $headers->typ;  // JWT
```

---

## 四、本项目修复方案

### AdminJwt.php 修复

**当前代码（错误）**：
```php
// ❌ 位置：app/middleware/AdminJwt.php
$decoded = FirebaseJWT::decode($token, $secret, ['HS256']);
```

**修复后代码**：
```php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

try {
    $decoded = JWT::decode($token, new Key($secret, 'HS256'));
    $request->adminId = (int) $decoded->aid;
} catch (ExpiredException $e) {
    return Result::error(ErrorCode::USER_AUTH_FAILED, '管理员令牌已过期');
}
```

### UserJwt.php 修复

**当前代码（错误）**：
```php
// ❌ 位置：app/middleware/UserJwt.php
$decoded = FirebaseJWT::decode($token, $secret, ['HS256']);
```

**修复后代码**：
```php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

try {
    $decoded = JWT::decode($token, new Key($secret, 'HS256'));
    $request->userId = (int) $decoded->uid;
} catch (ExpiredException $e) {
    return Result::error(ErrorCode::USER_AUTH_FAILED, '用户令牌已过期');
}
```

---

## 五、异常处理

```php
use Firebase\JWT\ExpiredException;        // 令牌过期
use Firebase\JWT\SignatureInvalidException; // 签名无效
use Firebase\JWT\BeforeValidException;    // 未到生效时间
use \UnexpectedValueException;            // 格式错误

try {
    $decoded = JWT::decode($token, new Key($secret, 'HS256'));
} catch (ExpiredException $e) {
    // exp 时间已过期
    Log::warning('JWT过期', ['token' => substr($token, 0, 20)]);
    return Result::error(ErrorCode::TOKEN_EXPIRED, '令牌已过期');
} catch (BeforeValidException $e) {
    // nbf 时间未到（时钟偏移）
    Log::warning('JWT未生效', ['nbf' => $decoded->nbf]);
    return Result::error(ErrorCode::TOKEN_NOT_VALID, '令牌未生效');
} catch (SignatureInvalidException $e) {
    // 签名验证失败（密钥错误或令牌篡改）
    Log::error('JWT签名无效');
    return Result::error(ErrorCode::SIGN_INVALID, '令牌无效');
} catch (\UnexpectedValueException $e) {
    // JWT 格式错误
    Log::error('JWT格式错误', ['error' => $e->getMessage()]);
    return Result::error(ErrorCode::TOKEN_INVALID, '令牌格式错误');
}
```

---

## 六、时钟偏移处理

```php
// 设置 leeway（容差时间，秒）
JWT::$leeway = 60; // 允许 60 秒时钟偏差

$decoded = JWT::decode($token, new Key($secret, 'HS256'));
```

---

## 七、多密钥场景

```php
// 使用 kid（Key ID）区分密钥
$payload = ['uid' => 123, 'iat' => time()];
$token = JWT::encode($payload, $key1, 'HS256', 'key-2024');

// 解码时根据 kid 选择密钥
$headers = new \stdClass();
$decoded = JWT::decode($token, new Key($secret, 'HS256'), $headers);
$kid = $headers->kid;

// 根据 kid 选择对应密钥
$key = $keyMap[$kid] ?? $defaultKey;
```

---

## 八、安全建议

1. **密钥强度**：使用 32+ 字符随机密钥
   ```php
   $secret = bin2hex(random_bytes(32)); // 64字符
   ```

2. **过期时间**：建议 15-30 分钟，配合刷新令牌

3. **HTTPS 传输**：JWT 必须通过 HTTPS 传输

4. **不存储敏感信息**：JWT 载荷可被解码，不要存储密码等

5. **密钥轮换**：定期更换密钥，使用 kid 支持多密钥

---

## 九、参考资料

- [firebase/php-jwt GitHub](https://github.com/firebase/php-jwt)
- [JWT.io](https://jwt.io/)
- [RFC 7519 - JSON Web Token](https://tools.ietf.org/html/rfc7519)

---

*文档创建: 2026-06-26*
*重要提醒：本项目需修复 JWT decode API 调用*