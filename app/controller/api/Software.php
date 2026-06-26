<?php
declare(strict_types=1);

namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\model\Software as SoftwareModel;
use app\model\SoftwarePricing;
use think\facade\Log;

class Software extends BaseController
{
    /**
     * 获取所有已启用的软件列表
     * GET /api/software/list
     */
    public function list()
    {
        try {
            $softwares = SoftwareModel::where('is_enabled', 1)
                ->field('id,software_id,name,description')
                ->order('id', 'asc')
                ->select();

            return Result::success($softwares->toArray());
        } catch (\Exception $e) {
            Log::error('获取软件列表失败', ['error' => $e->getMessage()]);
            return Result::error(ErrorCode::SERVER_ERROR, '获取软件列表失败');
        }
    }

    /**
     * 获取指定软件的定价方案
     * GET /api/software/:software_id/pricing
     */
    public function pricing()
    {
        try {
            $softwareId = $this->request->param('software_id');
            if (empty($softwareId)) {
                return Result::error(ErrorCode::PARAM_ERROR, '缺少软件ID参数');
            }

            $software = SoftwareModel::where('software_id', $softwareId)
                ->where('is_enabled', 1)
                ->find();
            if (empty($software)) {
                return Result::error(ErrorCode::NOT_FOUND, '软件不存在或已禁用');
            }

            $pricing = SoftwarePricing::where('software_id', $software->id)
                ->where('is_enabled', 1)
                ->field('id,duration_type,duration_value,price,description')
                ->order('sort_order', 'asc')
                ->select();

            return Result::success($pricing->toArray());
        } catch (\Exception $e) {
            Log::error('获取定价信息失败', ['error' => $e->getMessage()]);
            return Result::error(ErrorCode::SERVER_ERROR, '获取定价信息失败');
        }
    }
}
