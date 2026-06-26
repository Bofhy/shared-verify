<?php
declare(strict_types=1);

namespace app\common;

// [工具函数类] 提供通用生成、加解密、转换等静态方法

class Helper
{
    // 生成软件ID所用的字符集（去除易混淆的I/L/O/0/1）
    private const SW_CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    // 优惠券码字符集
    private const COUPON_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    // 时长类型 => 天数
    private const DURATION_DAYS = [
        1   => 1,
        2   => 7,
        3   => 30,
        4   => 90,
        5   => 365,
        6   => 0,
    ];

    // 时长类型 => 中文标签
    private const DURATION_LABELS = [
        1 => '1天',
        2 => '7天',
        3 => '30天',
        4 => '90天',
        5 => '1年',
        6 => '永久',
    ];

    /**
     * 生成软件ID，格式：SW-XXXXXXXX（8位大写字母+数字）
     *
     * @return string
     */
    public static function generateSoftwareId(): string
    {
        $len   = strlen(self::SW_CHARS);
        $chars = '';
        for ($i = 0; $i < 8; $i++) {
            $chars .= self::SW_CHARS[random_int(0, $len - 1)];
        }
        return 'SW-' . $chars;
    }

    /**
     * 生成API密钥，32位随机十六进制字符串
     *
     * @return string
     */
    public static function generateApiSecret(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * 生成优惠券码，6位大写字母+数字
     *
     * @return string
     */
    public static function generateCouponCode(): string
    {
        $len   = strlen(self::COUPON_CHARS);
        $chars = '';
        for ($i = 0; $i < 6; $i++) {
            $chars .= self::COUPON_CHARS[random_int(0, $len - 1)];
        }
        return $chars;
    }

    /**
     * 生成试用码，4位大写字母+数字
     *
     * @return string
     */
    public static function generateTrialCode(): string
    {
        $len   = strlen(self::COUPON_CHARS);
        $chars = '';
        for ($i = 0; $i < 4; $i++) {
            $chars .= self::COUPON_CHARS[random_int(0, $len - 1)];
        }
        return $chars;
    }

    /**
     * 生成订单号，格式：SV + YmdHis + 4位随机数字
     *
     * @return string
     */
    public static function generateOrderNo(): string
    {
        $random = '';
        for ($i = 0; $i < 4; $i++) {
            $random .= random_int(0, 9);
        }
        return 'SV' . date('YmdHis') . $random;
    }

    /**
     * AES-256-CBC加密
     *
     * @param string $plain 明文
     * @param string $key   密钥（32字节）
     * @return string Base64编码的密文（格式：base64(iv+cipher)）
     */
    public static function encryptSecret(string $plain, string $key): string
    {
        $iv        = random_bytes(openssl_cipher_iv_length('AES-256-CBC'));
        $encrypted = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * AES-256-CBC解密
     *
     * @param string $cipher Base64编码的密文
     * @param string $key    密钥（32字节）
     * @return string|false 明文，失败返回false
     */
    public static function decryptSecret(string $cipher, string $key)
    {
        $data = base64_decode($cipher);
        if ($data === false) {
            return false;
        }
        $ivLength = openssl_cipher_iv_length('AES-256-CBC');
        $iv       = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    }

    /**
     * 根据时长类型获取天数
     *
     * @param int $durationType 时长类型
     * @return int 0表示永久
     */
    public static function getDurationDays(int $durationType): int
    {
        return self::DURATION_DAYS[$durationType] ?? 0;
    }

    /**
     * 根据时长类型获取中文标签
     *
     * @param int $durationType 时长类型
     * @return string
     */
    public static function getDurationLabel(int $durationType): string
    {
        return self::DURATION_LABELS[$durationType] ?? '未知';
    }

    /**
     * 生成激活签名数据
     * 使用 HMAC-SHA256 对关键数据进行签名，供客户端SDK验证
     *
     * @param array $data 签名数据（software_id, machine_code, expire_at, license_key）
     * @return array 包含 sign 和 timestamp 的签名数据
     */
    public static function generateSign(array $data): array
    {
        $timestamp = time();
        ksort($data);
        $rawString = implode('|', $data) . '|' . $timestamp;
        $signKey = env('SIGN_KEY', env('JWT_SECRET', ''));
        $sign = hash_hmac('sha256', $rawString, $signKey);

        return [
            'sign'      => $sign,
            'timestamp' => $timestamp,
        ];
    }

    /**
     * 获取用户端 JWT 密钥
     *
     * @return string
     */
    public static function getJwtSecret(): string
    {
        $secret = env('JWT_SECRET', '');
        if ($secret === '') {
            throw new \RuntimeException('JWT_SECRET 环境变量未配置');
        }
        return $secret;
    }

    /**
     * 生成 JWT Token
     *
     * @param array $payload JWT 载荷
     * @param string|null $secret 密钥，为空时从环境变量读取
     * @return string
     */
    public static function generateJwtToken(array $payload, ?string $secret = null): string
    {
        if ($secret === null) {
            $secret = self::getJwtSecret();
        }
        return \Firebase\JWT\JWT::encode($payload, $secret, 'HS256');
    }

    /**
     * AES 加密（使用环境变量中的密钥）
     * encryptSecret 的便捷封装
     *
     * @param string $plain 明文
     * @param string|null $key 密钥，为空时从环境变量读取
     * @return string Base64编码的密文
     */
    public static function aesEncrypt(string $plain, ?string $key = null): string
    {
        if ($key === null) {
            $key = env('AES_SECRET_KEY', '');
            if ($key === '') {
                throw new \RuntimeException('AES_SECRET_KEY 环境变量未配置');
            }
        }
        return self::encryptSecret($plain, $key);
    }

    /**
     * AES 解密（使用环境变量中的密钥）
     * decryptSecret 的便捷封装
     *
     * @param string $cipher Base64编码的密文
     * @param string|null $key 密钥，为空时从环境变量读取
     * @return string|false
     */
    public static function aesDecrypt(string $cipher, ?string $key = null)
    {
        if ($key === null) {
            $key = env('AES_SECRET_KEY', '');
            if ($key === '') {
                return false;
            }
        }
        return self::decryptSecret($cipher, $key);
    }
}
