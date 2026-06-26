# 微信支付 V3 API 要点

**版本**: 微信支付 API V3
**项目用途**: Native 扫码支付
**官方文档**: [微信支付开发文档](https://pay.weixin.qq.com/wiki/doc/apiv3/wxpay/pay/transaction/chapter3_1.shtml)

---

## 一、V3 与 V2 区别

| 特性 | V2 API | V3 API |
|------|--------|--------|
| 签名方式 | MD5/HMAC-SHA256 | RSA-SHA256 |
| 证书管理 | 证书文件 | API证书 + 平台证书 |
| 返回格式 | XML | JSON |
| 回调验签 | 签名字段验签 | 整个请求体验签 |
| 敏感信息 | 明文或简单加密 | RSA 加密 |

---

## 二、必要准备

### 2.1 商户信息

- **商户号（mchid）**: 微信支付分配
- **AppID**: 公众号/小程序的 AppID
- **APIv3 密钥**: 32位密钥，用于回调解密
- **商户证书**: `apiclient_cert.pem` + `apiclient_key.pem`
- **证书序列号**: 商户证书的序列号

### 2.2 证书存放

```
certs/
├── apiclient_cert.pem      # 商户公钥证书
├── apiclient_key.pem       # 商户私钥
└── wechatpay_cert.pem      # 平台证书（自动下载或手动获取）
```

---

## 三、签名算法

### 3.1 签名生成流程

```php
use think\facade\Log;

class WechatPayService
{
    private $mchid;
    private $serialNo;  // 商户证书序列号
    private $privateKey; // 商户私钥
    
    /**
     * 生成签名
     */
    public function sign(string $method, string $url, string $body = ''): string
    {
        // 1. 构造签名串
        $timestamp = time();
        $nonce = bin2hex(random_bytes(16));
        
        $signStr = "{$method}\n"
            . "{$url}\n"
            . "{$timestamp}\n"
            . "{$nonce}\n"
            . "{$body}\n";
        
        // 2. 使用私钥签名
        openssl_sign($signStr, $signature, $this->privateKey, OPENSSL_ALGO_SHA256);
        
        // 3. Base64 编码
        $sign = base64_encode($signature);
        
        // 4. 构造 Authorization 头
        return "WECHATPAY2-SHA256-RSA2048 "
            . "mchid=\"{$this->mchid}\","
            . "nonce_str=\"{$nonce}\","
            . "timestamp=\"{$timestamp}\","
            . "serial_no=\"{$this->serialNo}\","
            . "signature=\"{$sign}\"";
    }
}
```

---

## 四、Native 支付流程

### 4.1 创建订单（获取支付二维码）

```mermaid
sequenceDiagram
    participant User as 用户
    participant Server as 服务端
    participant Wechat as 微信支付
    
    User->>Server: POST /api/order/create
    Server->>Server: 创建订单记录
    Server->>Wechat: POST /v3/pay/transactions/native
    Wechat-->>Server: code_url（二维码链接）
    Server-->>User: 返回 code_url
    User->>User: 扫码支付
```

### 4.2 API 调用示例

```php
class WechatPayService
{
    private $appid;
    private $mchid;
    private $notifyUrl;
    
    /**
     * 创建 Native 支付订单
     */
    public function createNativeOrder(array $orderData): string
    {
        $url = 'https://api.mch.weixin.qq.com/v3/pay/transactions/native';
        
        $body = [
            'appid' => $this->appid,
            'mchid' => $this->mchid,
            'description' => $orderData['description'], // 商品描述
            'out_trade_no' => $orderData['order_no'],   // 商户订单号
            'notify_url' => $this->notifyUrl,           // 回调地址
            'amount' => [
                'total' => (int)($orderData['amount'] * 100), // 单位：分
                'currency' => 'CNY',
            ],
        ];
        
        $authorization = $this->sign('POST', '/v3/pay/transactions/native', json_encode($body));
        
        $response = $this->request($url, [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => $authorization,
            ],
            'body' => json_encode($body),
        ]);
        
        $result = json_decode($response, true);
        
        if (isset($result['code_url'])) {
            return $result['code_url']; // 二维码链接
        }
        
        throw new \Exception($result['message'] ?? '创建支付订单失败');
    }
}
```

---

## 五、支付回调处理

### 5.1 回调验签

```php
class WechatPayService
{
    private $wechatpayCert; // 平台证书
    
    /**
     * 验证回调签名
     */
    public function verifyCallback(array $headers, string $body): bool
    {
        // 1. 提取签名信息
        $timestamp = $headers['Wechatpay-Timestamp'];
        $nonce = $headers['Wechatpay-Nonce'];
        $signature = $headers['Wechatpay-Signature'];
        $serial = $headers['Wechatpay-Serial'];
        
        // 2. 构造验签串
        $verifyStr = "{$timestamp}\n"
            . "{$nonce}\n"
            . "{$body}\n";
        
        // 3. 使用平台证书验签
        $signature = base64_decode($signature);
        $result = openssl_verify($verifyStr, $signature, $this->wechatpayCert, OPENSSL_ALGO_SHA256);
        
        return $result === 1;
    }
}
```

### 5.2 解密回调数据

```php
/**
 * 解密回调资源
 */
public function decryptResource(string $ciphertext, string $associatedData, string $nonce): array
{
    $key = $this->apiV3Key; // 32位 APIv3 密钥
    
    // AES-256-GCM 解密
    $ciphertext = base64_decode($ciphertext);
    $decrypted = openssl_decrypt(
        $ciphertext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $nonce,
        $tag = substr($ciphertext, -16),
        $associatedData
    );
    
    return json_decode($decrypted, true);
}
```

### 5.3 回调处理示例

```php
class Pay extends BaseController
{
    public function wechatCallback()
    {
        $headers = $this->request->header();
        $body = $this->request->getContent();
        
        // 1. 验签
        if (!$this->wechatPayService->verifyCallback($headers, $body)) {
            Log::error('微信支付回调验签失败');
            return json(['code' => 'FAIL', 'message' => '验签失败']);
        }
        
        // 2. 解密数据
        $data = json_decode($body, true);
        $resource = $this->wechatPayService->decryptResource(
            $data['resource']['ciphertext'],
            $data['resource']['associated_data'],
            $data['resource']['nonce']
        );
        
        // 3. 处理订单
        $orderNo = $resource['out_trade_no'];
        $transactionId = $resource['transaction_id'];
        
        Db::startTrans();
        try {
            $order = Order::where('order_no', $orderNo)
                ->where('pay_status', 0)
                ->lock(true) // 行锁，防止并发
                ->find();
            
            if (!$order) {
                Db::rollback();
                return json(['code' => 'FAIL', 'message' => '订单不存在或已支付']);
            }
            
            $order->pay_status = 1;
            $order->transaction_id = $transactionId;
            $order->pay_time = time();
            $order->save();
            
            // 4. 激活软件
            ActivationService::activateForOrder($order);
            
            Db::commit();
            Log::info('订单支付成功', ['order_no' => $orderNo]);
            return json(['code' => 'SUCCESS', 'message' => '成功']);
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('支付回调处理失败', ['error' => $e->getMessage()]);
            return json(['code' => 'FAIL', 'message' => '处理失败']);
        }
    }
}
```

---

## 六、错误处理与重试

### 6.1 HTTP 请求封装

```php
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class WechatPayService
{
    private $client;
    private $maxRetry = 3;
    
    /**
     * HTTP 请求（带重试）
     */
    private function request(string $url, array $options): string
    {
        $retryCount = 0;
        
        while ($retryCount < $this->maxRetry) {
            try {
                $response = $this->client->request($url, $options);
                return $response->getBody()->getContents();
            } catch (RequestException $e) {
                $retryCount++;
                
                if ($e->getResponse() && $e->getResponse()->getStatusCode() >= 500) {
                    // 服务端错误，指数退避重试
                    $delay = pow(2, $retryCount) * 1000; // 1s, 2s, 4s
                    usleep($delay * 1000);
                    Log::warning('微信支付请求失败，重试', [
                        'url' => $url,
                        'retry' => $retryCount,
                        'error' => $e->getMessage(),
                    ]);
                    continue;
                }
                
                // 客户端错误，不重试
                throw $e;
            }
        }
        
        throw new \Exception('微信支付请求失败，已达最大重试次数');
    }
}
```

---

## 七、本项目待实现

| 功能 | 状态 | 说明 |
|------|------|------|
| WechatPayService | ❌ 未实现 | 需创建服务类 |
| 签名生成 | ❌ 缺失 | 需实现 RSA-SHA256 签名 |
| 回调验签 | ❌ 缺失 | 需使用平台证书验签 |
| 回调解密 | ❌ 缺失 | 需 AES-256-GCM 解密 |
| 重试机制 | ❌ 缺失 | 需实现指数退避 |
| 幂等保护 | ⚠️ 部分 | 需加行锁 |

---

## 八、安全建议

1. **证书安全**：
   - 证书文件不入版本库（已加入 .gitignore）
   - 定期更新平台证书

2. **密钥安全**：
   - APIv3 密钥 32 位随机，不入代码
   - 从环境变量读取：`env('WECHAT_APIV3_KEY')`

3. **回调安全**：
   - 必须验签
   - 必须解密
   - 使用行锁防止并发

4. **日志安全**：
   - 不记录完整密钥
   - 不记录用户敏感信息

---

## 九、参考资料

- [微信支付 V3 开发文档](https://pay.weixin.qq.com/wiki/doc/apiv3/wxpay/pay/transaction/chapter3_1.shtml)
- [微信支付 SDK（PHP）](https://github.com/wechatpay-apiv3/wechatpay-php)
- [API v3 签名指南](https://pay.weixin.qq.com/wiki/doc/apiv3/wechatpay/wechatpay4_1.shtml)

---

*文档创建: 2026-06-26*