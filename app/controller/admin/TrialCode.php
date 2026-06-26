<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\TrialCode as TrialCodeModel;
use app\model\TrialCodeUsage;
use app\model\Software;
use app\model\User;
use think\facade\Db;
use think\facade\Log;

class TrialCode extends BaseController
{
    /**
     * 试用码列表
     * GET /admin/trial/list
     * 参数: page, limit, software_id
     */
    public function list()
    {
        $page       = (int) $this->request->param('page', 1);
        $limit      = (int) $this->request->param('limit', 20);
        $softwareId = $this->request->param('software_id', '');

        if ($limit > 100) {
            $limit = 100;
        }

        $query = TrialCodeModel::where('is_deleted', 0);

        if (!empty($softwareId)) {
            $query->where('software_id', $softwareId);
        }

        $query->order('id', 'desc');

        $total = $query->count();
        $list  = $query->withCount('usages')->page($page, $limit)->select();

        // 映射 withCount 生成的统计字段（usages_count -> used_count）
        $list->each(function ($item) {
            $item->used_count = $item->usages_count;
        });

        return Result::success([
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'list'  => $list,
        ]);
    }

    /**
     * 批量生成试用码
     * POST /admin/trial/generate
     * 参数: { software_id, duration_value, duration_unit, count, valid_from, valid_until }
     * duration_unit: day/hour
     */
    public function generate()
    {
        $softwareId    = $this->request->param('software_id', '');
        $durationVal   = $this->request->param('duration_value', 0);
        $durationUnit  = $this->request->param('duration_unit', '');
        $count         = $this->request->param('count', 1);
        $validFrom     = $this->request->param('valid_from', '');
        $validUntil    = $this->request->param('valid_until', '');

        if (empty($softwareId)) {
            return Result::error(ErrorCode::PARAM_MISSING, '请选择软件');
        }

        $software = Software::where('software_id', $softwareId)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $validUnits = ['day', 'hour'];
        if (!in_array($durationUnit, $validUnits)) {
            return Result::error(ErrorCode::PARAM_INVALID, '时长单位无效，可选: day/hour');
        }

        $durationVal = (int) $durationVal;
        if ($durationVal < 1) {
            return Result::error(ErrorCode::PARAM_INVALID, '试用时长必须大于0');
        }

        if ($durationUnit === 'day' && $durationVal > 365) {
            return Result::error(ErrorCode::PARAM_INVALID, '试用天数不能超过365天');
        }

        if ($durationUnit === 'hour' && $durationVal > 8760) {
            return Result::error(ErrorCode::PARAM_INVALID, '试用小时数不能超过8760小时');
        }

        $count = (int) $count;
        if ($count < 1 || $count > 500) {
            return Result::error(ErrorCode::PARAM_INVALID, '生成数量范围1-500');
        }

        if (empty($validFrom) || empty($validUntil)) {
            return Result::error(ErrorCode::PARAM_MISSING, '有效期不能为空');
        }

        if (strtotime($validFrom) >= strtotime($validUntil)) {
            return Result::error(ErrorCode::PARAM_INVALID, '结束时间必须大于开始时间');
        }

        Db::startTrans();
        try {
            $generatedCodes = [];
            $existingCodes  = TrialCodeModel::column('code');
            $now            = date('Y-m-d H:i:s');
            $insertData     = [];

            for ($i = 0; $i < $count; $i++) {
                // 生成唯一4位试用码
                $code = Helper::generateTrialCode();
                $attempts = 0;
                while (in_array($code, $existingCodes) && $attempts < 100) {
                    $code = Helper::generateTrialCode();
                    $attempts++;
                }

                if ($attempts >= 100) {
                    Db::rollback();
                    return Result::error(ErrorCode::SYSTEM_ERROR, '生成试用码失败，请减少数量后重试');
                }

                $existingCodes[] = $code;

                $insertData[] = [
                    'software_id'    => $softwareId,
                    'code'           => $code,
                    'duration_value' => $durationVal,
                    'duration_unit'  => $durationUnit,
                    'valid_from'     => $validFrom,
                    'valid_until'    => $validUntil,
                    'is_enabled'     => 1,
                    'is_deleted'     => 0,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];

                $generatedCodes[] = $code;
            }

            // 批量插入
            TrialCodeModel::insertAll($insertData);

            Db::commit();

            return Result::success([
                'count' => count($generatedCodes),
                'codes' => $generatedCodes,
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('生成失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '生成失败');
        }
    }

    /**
     * 试用码详情（含使用记录）
     * GET /admin/trial/detail/:id
     */
    public function detail($id)
    {
        $trialCode = TrialCodeModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$trialCode) {
            return Result::error(ErrorCode::NOT_FOUND, '试用码不存在');
        }

        $page  = (int) $this->request->param('page', 1);
        $limit = (int) $this->request->param('limit', 20);

        // 查询使用记录，关联用户信息
        $usageQuery = TrialCodeUsage::where('trial_code_id', $id)
            ->with(['user' => function ($query) {
                $query->field('id,phone,nickname,created_at');
            }])
            ->order('id', 'desc');

        $usageTotal = $usageQuery->count();
        $usageList  = $usageQuery->page($page, $limit)->select();

        $unitMap = [
            'day'  => '天',
            'hour' => '小时',
        ];

        $trialData = $trialCode->toArray();
        $trialData['duration_name'] = $trialCode->duration_value . $unitMap[$trialCode->duration_unit] ?? $trialCode->duration_unit;
        $trialData['used_count']    = TrialCodeUsage::where('trial_code_id', $id)->count();

        return Result::success([
            'trial_code' => $trialData,
            'usage'      => [
                'total' => $usageTotal,
                'page'  => $page,
                'limit' => $limit,
                'list'  => $usageList,
            ],
        ]);
    }

    /**
     * 切换试用码启用状态
     * PUT /admin/trial/toggle/:id
     */
    public function toggle($id)
    {
        $trialCode = TrialCodeModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$trialCode) {
            return Result::error(ErrorCode::NOT_FOUND, '试用码不存在');
        }

        $trialCode->is_enabled = $trialCode->is_enabled ? 0 : 1;
        $trialCode->save();

        return Result::success([
            'id'         => $trialCode->id,
            'is_enabled' => $trialCode->is_enabled,
        ]);
    }
}
