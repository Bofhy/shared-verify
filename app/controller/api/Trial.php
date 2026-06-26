<?php
declare(strict_types=1);
namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\service\TrialService;
use think\facade\Log;

class Trial extends BaseController
{
    /**
     * 查询试用码信息（公开接口，无需认证）
     * GET /api/trial/check?software_id=xxx&code=xxx
     */
    public function check()
    {
        try {
            $softwareId = $this->request->param('software_id');
            $code       = $this->request->param('code');

            if (empty($softwareId) || empty($code)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $result = TrialService::checkTrialCode($softwareId, $code);

            return Result::success($result);
        } catch (\Exception $e) {
            Log::error('查询试用码失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '查询试用码失败');
        }
    }

    /**
     * 激活试用码（ApiSign签名验证中间件）
     * POST /api/trial/activate
     * 参数: software_id, machine_code, code, phone, timestamp, sign
     */
    public function activate()
    {
        try {
            $softwareId  = $this->request->param('software_id');
            $machineCode = $this->request->param('machine_code');
            $code        = $this->request->param('code');
            $phone       = $this->request->param('phone');

            if (empty($softwareId) || empty($machineCode) || empty($code) || empty($phone)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少必要参数');
            }

            $result = TrialService::activateTrial($softwareId, $machineCode, $code, $phone);

            if ($result['code'] != 0) {
                return Result::error(ErrorCode::PARAM_ERROR, '试用激活失败: ' . ($result['msg'] ?? '未知错误'));
            }

            return Result::success($result['data'], '试用激活成功');
        } catch (\Exception $e) {
            Log::error('试用激活失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SERVER_ERROR, '试用激活失败');
        }
    }
}
