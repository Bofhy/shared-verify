<?php
declare(strict_types=1);

namespace app\common;

use think\App;
use think\exception\ValidateException;
use think\Validate;

// [基础控制器] 提供统一的响应方法与用户身份获取

class BaseController
{
    /**
     * 应用实例
     *
     * @var App
     */
    protected $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    /**
     * 成功响应
     *
     * @param mixed  $data 返回数据
     * @param string $msg  提示信息
     * @return \think\response\Json
     */
    protected function success($data = null, string $msg = 'success')
    {
        return json(Result::success($data, $msg));
    }

    /**
     * 失败响应
     *
     * @param int    $code 错误码
     * @param string $msg  错误信息（为空时自动从ErrorCode获取）
     * @return \think\response\Json
     */
    protected function error(int $code, string $msg = '')
    {
        return json(Result::error($code, $msg));
    }

    /**
     * 从JWT中间件获取当前用户ID
     * 中间件将 userId 注入到 request 对象属性中
     *
     * @return int
     */
    protected function getUserId(): int
    {
        return (int) ($this->app->request->userId ?? 0);
    }

    /**
     * 从JWT中间件获取当前管理员ID
     * 中间件将 adminId 注入到 request 对象属性中
     *
     * @return int
     */
    protected function getAdminId(): int
    {
        return (int) ($this->app->request->adminId ?? 0);
    }

    /**
     * 数据验证
     *
     * @param array  $data    待验证数据
     * @param array  $rules   验证规则
     * @param array  $message 自定义提示
     * @return bool
     * @throws ValidateException
     */
    protected function validate(array $data, array $rules, array $message = []): bool
    {
        $validate = new Validate();
        $validate->rule($rules)->message($message);
        if (!$validate->check($data)) {
            throw new ValidateException($validate->getError());
        }
        return true;
    }
}
