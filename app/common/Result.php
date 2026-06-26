<?php
declare(strict_types=1);

namespace app\common;

// [统一JSON响应类] 所有API接口的返回格式统一使用此类

class Result
{
    /**
     * 成功响应
     *
     * @param mixed $data 返回数据
     * @param string $msg 提示信息
     * @return array
     */
    public static function success($data = null, string $msg = 'success'): array
    {
        return [
            'code'    => 0,
            'message' => $msg,
            'data'    => $data,
        ];
    }

    /**
     * 失败响应
     *
     * @param int $code 错误码（见ErrorCode常量）
     * @param string $msg 错误信息
     * @param mixed $data 附加数据（默认null）
     * @return array
     */
    public static function error(int $code, string $msg = '', $data = null): array
    {
        if ($msg === '') {
            $msg = ErrorCode::getMessage($code) ?? '未知错误';
        }

        return [
            'code'    => $code,
            'message' => $msg,
            'data'    => $data,
        ];
    }
}
