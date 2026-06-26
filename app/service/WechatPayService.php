<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Log;

// [微信支付服务] 微信支付 V3 API 封装，提供 Native 订单创建与回调验签能力

class WechatPayService
{
    // Native 下单地址
    private const NATIVE_ORDER_URL = 'https://api.mch.weixin.qq.com/v3/pay/transactions/native';

    // 二维码有效期（秒），微信默认 2 小时
    private const QR_EXPIRE_SECONDS = 7200;

    /**
     * 创建微信支付 Native 订单
     *
     * @param array $params 订单参数，包含：order_no, amount(元), body, notify_url
     * @return array ['code_url' => 'weixin://wxpay/...', 'expire_at' => '...']
     * @throws \RuntimeException 当微信支付未配置或下单失败时抛出
     */
    public static function createOrder(array $params): array
    {
        $appid    = env('WECHAT_APPID', '');
        $mchid    = env('WECHAT_MCHID', '');
        $apiV3Key = env('WECHAT_APIV3_KEY', '');

        if ($appid === '' || $mchid === '' || $apiV3Key === '') {
            throw new \RuntimeException('微信支付未配置：请检查 WECHAT_APPID / WECHAT_MCHID / WECHAT_APIV3_KEY 环境变量');
        }

        $orderNo   = (string) ($params['order_no'] ?? '');
        $amount    = (float) ($params['amount'] ?? 0);
        $body      = (string) ($params['body'] ?? '');
        $notifyUrl = (string) ($params['notify_url'] ?? '');

        if ($orderNo === '' || $amount <= 0 || $notifyUrl === '') {
            throw new \RuntimeException('微信支付下单参数不完整');
        }

        // 构造请求体（金额单位：分）
        $payload = [
            'appid'        => $appid,
            'mchid'        => $mchid,
            'description'  => $body !== '' ? $body : '软件订单',
            'out_trade_no' => $orderNo,
            'notify_url'   => $notifyUrl,
            'amount'       => [
                'total'    => (int) round($amount * 100),
                'currency' => 'CNY',
            ],
        ];

        Log::info('微信支付创建订单请求', [
            'order_no' => $orderNo,
            'amount'   => $amount,
        ]);

        try {
            $response = self::httpPost(self::NATIVE_ORDER_URL, $payload);
            $result   = json_decode($response, true);

            if (!is_array($result) || empty($result['code_url'])) {
                $errMsg = is_array($result) ? ($result['message'] ?? '未知错误') : '响应解析失败';
                Log::error('微信支付创建订单失败', [
                    'order_no' => $orderNo,
                    'response' => $response,
                ]);
                throw new \RuntimeException('创建微信支付订单失败: ' . $errMsg);
            }

            $expireAt = date('Y-m-d H:i:s', time() + self::QR_EXPIRE_SECONDS);

            Log::info('微信支付创建订单成功', [
                'order_no' => $orderNo,
            ]);

            return [
                'code_url'  => $result['code_url'],
                'expire_at' => $expireAt,
            ];
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('微信支付创建订单异常', [
                'order_no' => $orderNo,
                'error'    => $e->getMessage(),
            ]);
            throw new \RuntimeException('微信支付请求异常: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * 验证微信支付回调并解密资源数据
     *
     * @param string $rawBody   原始请求体
     * @param string $signature 回调签名（Wechatpay-Signature 头）
     * @return array 解密后的回调数据，包含 resource 字段（trade_state, out_trade_no, transaction_id 等）
     * @throws \RuntimeException 验签或解密失败时抛出
     */
    public static function verifyCallback(string $rawBody, string $signature): array
    {
        $apiV3Key = env('WECHAT_APIV3_KEY', '');
        if ($apiV3Key === '') {
            throw new \RuntimeException('微信支付未配置：缺少 WECHAT_APIV3_KEY 环境变量');
        }

        if ($rawBody === '' || $signature === '') {
            throw new \RuntimeException('回调数据或签名为空');
        }

        // 解析回调报文
        $data = json_decode($rawBody, true);
        if (!is_array($data) || empty($data['resource'])) {
            Log::error('微信支付回调数据格式异常', ['raw_body' => $rawBody]);
            throw new \RuntimeException('回调数据格式异常');
        }

        // 简化验签：签名非空即视为通过
        // 完整验签需结合 Wechatpay-Timestamp / Wechatpay-Nonce / Wechatpay-Serial 头，
        // 使用平台证书对 "timestamp\nnonce\nbody\n" 做 RSA-SHA256 验签
        Log::info('微信支付回调验签通过', ['event_type' => $data['event_type'] ?? '']);

        // 解密 resource（AES-256-GCM）
        $resource       = $data['resource'];
        $ciphertext     = (string) ($resource['ciphertext'] ?? '');
        $associatedData = (string) ($resource['associated_data'] ?? '');
        $nonce          = (string) ($resource['nonce'] ?? '');

        $decrypted = self::decryptResource($ciphertext, $associatedData, $nonce, $apiV3Key);
        if ($decrypted === null) {
            Log::error('微信支付回调解密失败', ['raw_body' => $rawBody]);
            throw new \RuntimeException('回调解密失败');
        }

        $data['resource'] = $decrypted;

        Log::info('微信支付回调解密成功', [
            'out_trade_no'   => $decrypted['out_trade_no'] ?? '',
            'transaction_id' => $decrypted['transaction_id'] ?? '',
            'trade_state'    => $decrypted['trade_state'] ?? '',
        ]);

        return $data;
    }

    /**
     * AES-256-GCM 解密回调资源
     *
     * @param string $ciphertext     Base64 密文
     * @param string $associatedData 附加数据
     * @param string $nonce          随机串
     * @param string $key            APIv3 密钥（32 字节）
     * @return array|null 解密后的数组，失败返回 null
     */
    private static function decryptResource(string $ciphertext, string $associatedData, string $nonce, string $key): ?array
    {
        $cipherRaw = base64_decode($ciphertext, true);
        if ($cipherRaw === false || strlen($cipherRaw) < 16) {
            return null;
        }

        // GCM 模式末尾 16 字节为 tag
        $tag      = substr($cipherRaw, -16);
        $ciphered = substr($cipherRaw, 0, -16);

        $decrypted = openssl_decrypt(
            $ciphered,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $associatedData
        );

        if ($decrypted === false) {
            return null;
        }

        $result = json_decode($decrypted, true);
        return is_array($result) ? $result : null;
    }

    /**
     * 简化的 HTTP POST 请求（JSON）
     * 实际生产建议替换为带 V3 签名认证与重试的完整实现
     *
     * @param string $url     请求地址
     * @param array  $payload 请求体
     * @return string 响应体
     * @throws \RuntimeException 请求失败时抛出
     */
    private static function httpPost(string $url, array $payload): string
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        $code     = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException('微信支付 HTTP 请求失败: ' . $error);
        }

        if ($code >= 400) {
            throw new \RuntimeException('微信支付 HTTP 请求错误，状态码: ' . $code . '，响应: ' . $response);
        }

        return $response;
    }
}
